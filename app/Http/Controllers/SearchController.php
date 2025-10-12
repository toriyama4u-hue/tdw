<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Consumer;
use App\Models\WaterMeter;
use Carbon\Carbon;
use App\Services\BillingEligibility;

class SearchController extends Controller
{
    /**
     * GET /suggest
     * Query params:
     *  - q: string to search
     *  - scope (optional): consumers|bills|meters|any (default any)
     *
     * Returns: { suggestions: string[] }
     */
    public function suggest(Request $request)
    {
        

        $q = trim((string) $request->query('q', ''));
        $scope = strtolower((string) $request->query('scope', 'any'));
        if ($q === '' || mb_strlen($q) < 1) {
            return response()->json(['suggestions' => []]);
        }

        $limit = max(3, min(15, (int) $request->query('limit', 10)));

        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $qNorm = strtoupper(str_replace([' ', '-'], '', $q));

        $out = [];
        $push = function (string $s) use (&$out) {
            $s = trim(preg_replace('/\s+/u', ' ', $s));
            if ($s !== '' && !in_array($s, $out, true)) {
                $out[] = $s;
            }
        };

        // Consumers: name, email, phone, account_number, current_tag_number
        if ($scope === 'any' || $scope === 'consumers' || $scope === 'bills') {
            $consumers = Consumer::query()
                ->select(['id', 'name', 'email', 'phone', 'account_number', 'current_tag_number'])
                ->where(function ($w) use ($like, $qNorm) {
                    $w->where('name', 'like', $like)
                      ->orWhere('email', 'like', $like)
                      ->orWhere('phone', 'like', $like)
                      ->orWhere('account_number', 'like', $like)
                      ->orWhere('current_tag_number', 'like', $like)
                      ->orWhereRaw("REPLACE(REPLACE(UPPER(current_tag_number), '-', ''), ' ', '') LIKE ?", ["%{$qNorm}%"]);
                })
                ->orderBy('name')
                ->limit($limit)
                ->get();

            foreach ($consumers as $c) {
                $name = (string) ($c->name ?? '');
                $phone = (string) ($c->phone ?? '');
                $acct = (string) ($c->account_number ?? '');
                $tag  = (string) ($c->current_tag_number ?? '');

                if ($name !== '') {
                    $push($name);
                }
                if ($phone !== '') {
                    $push($phone);
                    if ($name !== '') {
                        $push($name . ' — ' . $phone);
                    }
                }
                if ($acct !== '') {
                    $push($acct);
                    if ($name !== '') {
                        $push($name . ' — ' . $acct);
                    }
                }
                if ($tag !== '') {
                    $push($tag);
                    if ($name !== '') {
                        $push($name . ' — ' . $tag);
                    }
                }
            }
        }

        // Water meters: tag_number, serial_number (with consumer)
        if ($scope === 'any' || $scope === 'meters' || $scope === 'bills') {
            $meters = WaterMeter::query()
                ->with(['consumer:id,name'])
                ->select(['id', 'consumer_id', 'serial_number', 'tag_number'])
                ->where(function ($w) use ($like, $qNorm) {
                    $w->where('serial_number', 'like', $like)
                      ->orWhere('tag_number', 'like', $like)
                      ->orWhereRaw("REPLACE(REPLACE(UPPER(tag_number), '-', ''), ' ', '') LIKE ?", ["%{$qNorm}%"]);
                })
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            foreach ($meters as $m) {
                $tag = (string) ($m->tag_number ?? '');
                $sn  = (string) ($m->serial_number ?? '');
                $nm  = (string) ($m->consumer->name ?? '');

                if ($tag !== '') {
                    $push($tag);
                    if ($nm !== '') {
                        $push($tag . ' — ' . $nm);
                    }
                }
                if ($sn !== '') {
                    $push($sn);
                    if ($nm !== '') {
                        $push($sn . ' — ' . $nm);
                    }
                }
            }
        }

        // Re-rank suggestions for bills scope: eligible consumers first
        if ($scope === 'bills') {
            try {
                $service = app(BillingEligibility::class);
                $month = Carbon::now()->startOfMonth();

                // Re-fetch top matching consumers (same constraints as above) to compute eligibility
                $consumersRank = Consumer::query()
                    ->select(['id', 'name', 'email', 'phone', 'account_number', 'current_tag_number'])
                    ->where(function ($w) use ($like, $qNorm) {
                        $w->where('name', 'like', $like)
                          ->orWhere('email', 'like', $like)
                          ->orWhere('phone', 'like', $like)
                          ->orWhere('account_number', 'like', $like)
                          ->orWhere('current_tag_number', 'like', $like)
                          ->orWhereRaw("REPLACE(REPLACE(UPPER(current_tag_number), '-', ''), ' ', '') LIKE ?", ["%{$qNorm}%"]);
                    })
                    ->orderBy('name')
                    ->limit($limit)
                    ->get();

                $eligibleS = [];
                $ineligibleS = [];
                foreach ($consumersRank as $c) {
                    $elig = $service->evaluate($c, $month);
                    $name = (string) ($c->name ?? '');
                    $phone = (string) ($c->phone ?? '');
                    $acct = (string) ($c->account_number ?? '');
                    $tag  = (string) ($c->current_tag_number ?? '');

                    $add = function (&$set, string $s) {
                        $s = trim(preg_replace('/\s+/u', ' ', $s));
                        if ($s !== '') { $set[$s] = true; }
                    };

                    $target =& $ineligibleS;
                    if (($elig['eligible'] ?? false)) {
                        $target =& $eligibleS;
                    }

                    if ($name !== '') { $add($target, $name); }
                    if ($phone !== '') {
                        $add($target, $phone);
                        if ($name !== '') { $add($target, $name . ' — ' . $phone); }
                    }
                    if ($acct !== '') {
                        $add($target, $acct);
                        if ($name !== '') { $add($target, $name . ' — ' . $acct); }
                    }
                    if ($tag !== '') {
                        $add($target, $tag);
                        if ($name !== '') { $add($target, $name . ' — ' . $tag); }
                    }
                    unset($target);
                }

                // Preserve original order while ranking eligible first
                $seen = [];
                $ordered = [];
                $pushFinal = function (string $s) use (&$seen, &$ordered) {
                    if (!isset($seen[$s])) { $seen[$s] = true; $ordered[] = $s; }
                };

                // First: eligible consumer suggestions
                foreach ($out as $s) {
                    if (isset($eligibleS[$s])) { $pushFinal($s); }
                }
                // Second: remaining consumer suggestions
                foreach ($out as $s) {
                    if (!isset($eligibleS[$s]) && isset($ineligibleS[$s])) { $pushFinal($s); }
                }
                // Finally: others (meters etc.)
                foreach ($out as $s) {
                    if (!isset($eligibleS[$s]) && !isset($ineligibleS[$s])) { $pushFinal($s); }
                }

                $out = $ordered;
            } catch (\Throwable $e) {
                // keep original order on failure
            }
        }

        // Keep only the first $limit unique suggestions
        if (count($out) > $limit) {
            $out = array_slice($out, 0, $limit);
        }

        return response()->json([
            'suggestions' => $out,
        ]);
    }
}