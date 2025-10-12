<?php

namespace App\Http\Controllers\ConsumerPortal;

use App\ConsumerPortal\Models\Bill;
use App\ConsumerPortal\Models\MeterReading;
use App\Models\Announcement;
use App\ConsumerPortal\Models\PortalNotification;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ConsumerNotificationsController extends ConsumerBaseController
{
    public function index()
    {
        /** @var \App\ConsumerPortal\Models\Consumer $consumer */
        $consumer = $this->me();
        $consumerId = (int) $consumer->getAttribute('id');

        // Detect if consumer portal has portal_notifications table; if yes, we will rely on it and skip duplicating admin announcements inline.
        $hasPortalTable = false;
        try {
            $hasPortalTable = Schema::connection('consumer')->hasTable((new PortalNotification())->getTable());
        } catch (\Throwable $e) {
            $hasPortalTable = false;
        }

        $today = Carbon::today();
        $inSeven = (clone $today)->addDays(7);

        // Overdue bills
        $overdueBills = Bill::query()
            ->where('consumer_id', $consumerId)
            ->where('status', '!=', 'paid')
            ->where('due_date', '<', $today->toDateString())
            ->orderByDesc('due_date')
            ->get(['id', 'billing_month', 'amount', 'amount_paid', 'due_date', 'status']);

        // Upcoming due bills within 7 days
        $upcomingBills = Bill::query()
            ->where('consumer_id', $consumerId)
            ->where('status', '!=', 'paid')
            ->whereBetween('due_date', [$today->toDateString(), $inSeven->toDateString()])
            ->orderBy('due_date')
            ->get(['id', 'billing_month', 'amount', 'amount_paid', 'due_date', 'status']);

        // Consumption spike: current month vs previous month > 150%
        $thisMonth = Carbon::now()->startOfMonth();
        $prevMonth = (clone $thisMonth)->subMonth();

        $currentConsumption = round(MeterReading::query()
            ->where('consumer_id', $consumerId)
            ->whereBetween('reading_date', [$thisMonth->toDateString(), $thisMonth->copy()->endOfMonth()->toDateString()])
            ->sum('volume'));

        $previousConsumption = round(MeterReading::query()
            ->where('consumer_id', $consumerId)
            ->whereBetween('reading_date', [$prevMonth->toDateString(), $prevMonth->copy()->endOfMonth()->toDateString()])
            ->sum('volume'));

        $spike = null;
        if ($previousConsumption > 0 && $currentConsumption / $previousConsumption >= 1.5) {
            $spike = [
                'ratio' => round(($currentConsumption / max($previousConsumption, 0.0001)) * 100, 1),
                'current' => (float) $currentConsumption,
                'previous' => (float) $previousConsumption,
            ];
        }

        // Recent bills created in last 14 days (as "new bill" notifications)
        $recentBills = Bill::query()
            ->where('consumer_id', $consumerId)
            ->where('created_at', '>=', Carbon::now()->subDays(14))
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['id', 'billing_month', 'amount', 'created_at', 'due_date', 'status']);

                // Admin announcements (published and not expired) from default DB
                // Always fetch so we can display them when portal_notifications is empty or unavailable.
                $announcements = Announcement::query()
                    ->published()
                    ->orderByDesc('published_at')
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get(['id', 'title', 'message', 'severity', 'published_at', 'expires_at', 'created_at']);
        
                // Fallback: if none are returned (e.g., future-dated publish_at or clock skew), show latest created
                if ($announcements->isEmpty()) {
                    $announcements = Announcement::query()
                        ->orderByDesc('created_at')
                        ->limit(10)
                        ->get(['id','title','message','severity','published_at','expires_at','created_at']);
                }

        $notifications = [];

        // In-app portal notifications (issued by Admin/Staff)
        $portalNotifs = collect();
        try {
            if ($hasPortalTable) {
                $portalNotifs = PortalNotification::query()
                    ->where('consumer_id', $consumerId)
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get(['id', 'title', 'message', 'created_at', 'read_at']);
            }
        } catch (\Throwable $e) {
            // Table missing or connection error: degrade gracefully without failing the page
            $portalNotifs = collect();
        }

        foreach ($portalNotifs as $pn) {
            $notifications[] = [
                'type' => 'system_notice',
                'title' => (string) ($pn->title ?? 'Notification'),
                'message' => (string) ($pn->message ?? ''),
                'date' => Carbon::parse($pn->created_at)->toIso8601String(),
                'severity' => 'success',
            ];
        }

        foreach ($overdueBills as $b) {
            $notifications[] = [
                'type' => 'billing_overdue',
                'title' => 'Overdue bill',
                'message' => sprintf('Your %s bill of ₱%s is overdue since %s.',
                    Carbon::parse($b->billing_month)->format('F Y'),
                    number_format((float) ($b->amount - $b->amount_paid), 2),
                    Carbon::parse($b->due_date)->toFormattedDateString()
                ),
                'date' => Carbon::parse($b->due_date)->toIso8601String(),
                'severity' => 'error',
            ];
        }

        foreach ($upcomingBills as $b) {
            $notifications[] = [
                'type' => 'billing_due_soon',
                'title' => 'Bill due soon',
                'message' => sprintf('Your %s bill of ₱%s is due on %s.',
                    Carbon::parse($b->billing_month)->format('F Y'),
                    number_format((float) ($b->amount - $b->amount_paid), 2),
                    Carbon::parse($b->due_date)->toFormattedDateString()
                ),
                'date' => Carbon::parse($b->due_date)->toIso8601String(),
                'severity' => 'warning',
            ];
        }

        if ($spike) {
            $notifications[] = [
                'type' => 'usage_spike',
                'title' => 'Usage spike detected',
                'message' => sprintf('Your current month consumption (%.0f m³) is %.1f%% of last month (%.0f m³).',
                    $spike['current'],
                    $spike['ratio'],
                    $spike['previous']
                ),
                'date' => Carbon::now()->toIso8601String(),
                'severity' => 'warning',
            ];
        }

        foreach ($recentBills as $b) {
            $notifications[] = [
                'type' => 'new_bill',
                'title' => 'New bill available',
                'message' => sprintf('Your %s bill for ₱%s has been generated. Due %s.',
                    Carbon::parse($b->billing_month)->format('F Y'),
                    number_format((float) $b->amount, 2),
                    $b->due_date ? Carbon::parse($b->due_date)->toFormattedDateString() : 'TBA'
                ),
                'date' => Carbon::parse($b->created_at)->toIso8601String(),
                'severity' => 'info',
            ];
        }

        // Admin announcements -> add to feed (include id for client-side de-dup)
        foreach ($announcements as $a) {
            $date = $a->published_at ?: $a->created_at;
            $notifications[] = [
                'type' => 'admin_announcement',
                'id' => (int) $a->id,
                'title' => (string) ($a->title ?? 'Announcement'),
                'message' => (string) ($a->message ?? ''),
                'date' => $date ? Carbon::parse($date)->toIso8601String() : Carbon::now()->toIso8601String(),
                'severity' => in_array($a->severity, ['info','warning','error','success'], true) ? $a->severity : 'info',
            ];
        }

        // Sort notifications by date desc (string dates are ISO-like)
        usort($notifications, function ($a, $b) {
            return strcmp($b['date'], $a['date']);
        });

        return view('consumer.notifications.index', [
            'consumer' => $consumer,
            'notifications' => $notifications,
            'currentConsumption' => $currentConsumption,
            'previousConsumption' => $previousConsumption,
            'usePortalNotifs' => $hasPortalTable,
        ]);
    }

    /**
     * Lightweight JSON feed for newly published admin announcements after a given timestamp.
     * Query param: since (ISO8601 or any Carbon-parsable datetime). Defaults to 1 year ago.
     * Returns: { data: [ {id,title,message,severity,date:ISO8601} ] }
     */
    public function feed(Request $request)
    {
        $sinceRaw = $request->query('since');
        try {
            $since = $sinceRaw ? Carbon::parse($sinceRaw) : Carbon::now()->subYear();
        } catch (\Throwable $e) {
            $since = Carbon::now()->subYear();
        }
        // Clamp future 'since' to now()-1s to avoid excluding all results due to timezone/clock skew
        if ($since->gt(Carbon::now())) {
            $since = Carbon::now()->subSecond();
        }

        // Numeric id-based cursor (more robust than timestamps)
        $sinceId = (int) $request->query('since_id', 0);
        if ($sinceId < 0) {
            $sinceId = 0;
        }

        // Debug instrumentation for diagnosis (no-op on failure)
        try {
            \Illuminate\Support\Facades\Log::info('[ConsumerNotificationsFeed] request', [
                'since' => $since->toIso8601String(),
                'since_id' => $sinceId,
                'consumer_id' => optional(auth('consumer')->user())->id,
            ]);
        } catch (\Throwable $e) {}

        // Include records if they were created/published/updated after "since" OR have id > since_id
        $announcements = Announcement::query()
            ->published()
            ->where(function ($q) use ($since, $sinceId) {
                if ($sinceId > 0) {
                    $q->where('id', '>', $sinceId);
                    $q->orWhere(function ($qDate) use ($since) {
                        $qDate->where('updated_at', '>', $since)
                             ->orWhere('created_at', '>', $since)
                             ->orWhere(function ($q2) use ($since) {
                                 $q2->whereNotNull('published_at')->where('published_at', '>', $since);
                             });
                    });
                } else {
                    $q->where(function ($qDate) use ($since) {
                        $qDate->where('updated_at', '>', $since)
                             ->orWhere('created_at', '>', $since)
                             ->orWhere(function ($q2) use ($since) {
                                 $q2->whereNotNull('published_at')->where('published_at', '>', $since);
                             });
                    });
                }
            })
            ->orderBy('id') // ascending so client can prepend in correct order
            ->limit(50)
            ->get(['id','title','message','severity','published_at','created_at','updated_at']);

        // Inspect latest timestamps in DB to help diagnose empty feeds
        $latestInDb = Announcement::query()
            ->published()
            ->orderByDesc('updated_at')
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->first(['id','updated_at','published_at','created_at']);

        $data = $announcements->map(function ($a) {
            $publishedAt = $a->published_at ? Carbon::parse($a->published_at) : null;
            $updatedAt   = $a->updated_at ? Carbon::parse($a->updated_at) : null;
            $createdAt   = $a->created_at ? Carbon::parse($a->created_at) : null;

            $date = $publishedAt;
            if (!$date || ($updatedAt && $updatedAt->gt($date))) {
                $date = $updatedAt;
            }
            if (!$date || ($createdAt && $createdAt->gt($date))) {
                $date = $createdAt;
            }

            return [
                'id' => (int) $a->id,
                'type' => 'admin_announcement',
                'title' => (string) ($a->title ?? 'Announcement'),
                'message' => (string) ($a->message ?? ''),
                'severity' => (string) ($a->severity ?? 'info'),
                'date' => $date ? $date->toIso8601String() : Carbon::now()->toIso8601String(),
            ];
        })->values();

        // Fallback seed: if empty and since_id cursor not established, send latest one to bump sinceId on client
        if ($data->isEmpty() && $sinceId === 0) {
            $seed = Announcement::query()
                ->published()
                ->orderByDesc('id')
                ->limit(1)
                ->get(['id','title','message','severity','published_at','created_at','updated_at']);

            $data = $seed->map(function ($a) {
                $publishedAt = $a->published_at ? Carbon::parse($a->published_at) : null;
                $updatedAt   = $a->updated_at ? Carbon::parse($a->updated_at) : null;
                $createdAt   = $a->created_at ? Carbon::parse($a->created_at) : null;
                $date = $publishedAt ?: ($updatedAt ?: $createdAt ?: Carbon::now());

                return [
                    'id' => (int) $a->id,
                    'type' => 'admin_announcement',
                    'title' => (string) ($a->title ?? 'Announcement'),
                    'message' => (string) ($a->message ?? ''),
                    'severity' => (string) ($a->severity ?? 'info'),
                    'date' => $date->toIso8601String(),
                ];
            })->values();

            try {
                \Illuminate\Support\Facades\Log::info('[ConsumerNotificationsFeed] fallback_seed', [
                    'since' => $since->toIso8601String(),
                    'since_id' => $sinceId,
                    'seed_id' => optional($seed->first())->id,
                ]);
            } catch (\Throwable $e) {}
        }

        try {
            \Illuminate\Support\Facades\Log::info('[ConsumerNotificationsFeed] response', [
                'count' => $data->count(),
                'latest' => optional($data->last())['date'] ?? null,
                'since' => $since->toIso8601String(),
                'since_id' => $sinceId,
                'db_latest' => [
                    'updated_at' => optional($latestInDb?->updated_at)->toIso8601String(),
                    'published_at' => optional($latestInDb?->published_at)->toIso8601String(),
                    'created_at' => optional($latestInDb?->created_at)->toIso8601String(),
                ],
            ]);
        } catch (\Throwable $e) {}

        return response()
            ->json(['data' => $data], 200)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}