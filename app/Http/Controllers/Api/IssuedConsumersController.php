<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consumer;
use App\Models\MeterReaderAssignment;
use App\Models\MeterReading;
use App\Models\WaterMeter;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IssuedConsumersController extends Controller
{
    /**
     * GET /api/consumers/issued
     *
     * Params:
     * - q: search term (by name, account_number, tag)
     * - tag: exact tag match (normalized)
     * - page: page number (default 1)
     * - per_page: items per page (default 50, max 100)
     * - assigned: when user is meter_reader, restrict to assigned meters (default true for meter_reader)
     *
     * Returns consumers that have both an issued account_number and current_tag_number, with:
     * - consumer: id, name, account_number, current_tag_number, address, barangay_id
     * - meter: id, serial_number, tag_number, status (active/latest)
     * - current_usage: latest validated MeterReading.volume (for selected meter)
     * - previous_usage: previous validated MeterReading.volume
     * - history: last 6 validated readings { reading_date (Y-m-d), reading_value, volume }
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $q        = trim((string) $request->query('q', ''));
        $tagParam = trim((string) $request->query('tag', ''));
        $assignedParam = $request->query('assigned', null);

        $perPage  = (int) $request->query('per_page', 50);
        $perPage  = $perPage < 1 ? 50 : $perPage;
        $perPage  = $perPage > 100 ? 100 : $perPage;

        // Base query: issued consumers (have account_number and current_tag_number)
        $query = Consumer::query()
            ->select('consumers.*')
            ->whereNotNull('consumers.account_number')
            ->whereNotNull('consumers.current_tag_number')
            ->leftJoin('water_meters', 'water_meters.consumer_id', '=', 'consumers.id')
            ->distinct();

        // Search by name/account/tag
        if ($q !== '') {
            $qNorm = $this->normalizeTag($q);
            $query->where(function ($w) use ($q, $qNorm) {
                $w->where('consumers.name', 'like', "%{$q}%")
                  ->orWhere('consumers.account_number', 'like', "%{$q}%")
                  ->orWhereRaw("REPLACE(REPLACE(UPPER(consumers.current_tag_number), '-', ''), ' ', '') LIKE ?", ["%{$qNorm}%"])
                  ->orWhereRaw("REPLACE(REPLACE(UPPER(water_meters.tag_number), '-', ''), ' ', '') LIKE ?", ["%{$qNorm}%"]);
            });
        }

        // Exact tag filter
        if ($tagParam !== '') {
            $tagNorm = $this->normalizeTag($tagParam);
            $query->where(function ($w) use ($tagNorm) {
                $w->whereRaw("REPLACE(REPLACE(UPPER(consumers.current_tag_number), '-', ''), ' ', '') = ?", [$tagNorm])
                  ->orWhereRaw("REPLACE(REPLACE(UPPER(water_meters.tag_number), '-', ''), ' ', '') = ?", [$tagNorm]);
            });
        }

        // Assignment scoping
        $restrictAssigned = false;
        if (method_exists($user, 'isMeterReader') && $user->isMeterReader()) {
            // Default to assigned-only for meter_readers unless explicitly disabled
            $restrictAssigned = $assignedParam === null ? true : filter_var($assignedParam, FILTER_VALIDATE_BOOLEAN);
        } else {
            // Admin/staff: only restrict when assigned=1 explicitly requested
            $restrictAssigned = filter_var($assignedParam, FILTER_VALIDATE_BOOLEAN);
        }

        if ($restrictAssigned) {
            $readerId = $user->id ?? 0;
            $query->whereExists(function ($sub) use ($readerId) {
                $sub->select(DB::raw(1))
                    ->from('meter_reader_assignments as mra')
                    ->join('water_meters as wm', 'wm.id', '=', 'mra.water_meter_id')
                    ->whereColumn('wm.consumer_id', 'consumers.id')
                    ->where('mra.reader_id', $readerId)
                    ->where('mra.active', true)
                    ->whereNull('mra.end_at');
            });
        }

        // Order by name ASC for stable listing
        /** @var LengthAwarePaginator $paginator */
        $paginator = $query
            ->orderBy('consumers.name')
            ->paginate($perPage)
            ->appends($request->query());

        $consumers = collect($paginator->items());

        // Build response items with selected meter + usage history
        $items = $consumers->map(function (Consumer $consumer) use ($user, $restrictAssigned) {
            // Select a meter:
            // - If meter_reader with restrictAssigned: prefer an assigned meter
            // - Else: use active meter if exists, else latest by installed_at/id
            $meter = $this->selectMeterForConsumer($consumer, $user, $restrictAssigned);

            // Fetch last 6 validated readings for the selected meter
            $history = [];
            $currentUsage = null;
            $previousUsage = null;

            if ($meter) {
                $readings = MeterReading::query()
                    ->where('water_meter_id', $meter->id)
                    ->where('status', 'validated')
                    ->orderByDesc('reading_date')
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get();

                $history = $readings->map(function (MeterReading $r) {
                    return [
                        'reading_date'  => $this->formatDate($r->reading_date),
                        'reading_value' => $r->reading_value !== null ? (float) $r->reading_value : null,
                        'volume'        => $r->volume !== null ? (float) $r->volume : null,
                    ];
                })->values()->all();

                if ($readings->count() >= 1) {
                    $currentUsage = $readings[0]->volume !== null ? (float) $readings[0]->volume : null;
                }
                if ($readings->count() >= 2) {
                    $previousUsage = $readings[1]->volume !== null ? (float) $readings[1]->volume : null;
                }
            }

            return [
                'consumer' => [
                    'id'                 => $consumer->id,
                    'name'               => $consumer->name,
                    'account_number'     => $consumer->account_number,
                    'current_tag_number' => $consumer->current_tag_number,
                    'address'            => $consumer->address,
                    'barangay_id'        => $consumer->barangay_id,
                ],
                'meter' => $meter ? [
                    'id'           => $meter->id,
                    'serial_number'=> $meter->serial_number,
                    'tag_number'   => $meter->tag_number,
                    'status'       => $meter->status,
                ] : null,
                'current_usage'  => $currentUsage,
                'previous_usage' => $previousUsage,
                'history'        => $history,
            ];
        })->values();

        return response()->json([
            'ok'   => true,
            'data' => [
                'items'      => $items,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page'     => $paginator->perPage(),
                    'total'        => $paginator->total(),
                    'last_page'    => $paginator->lastPage(),
                ],
            ],
        ]);
    }

    protected function selectMeterForConsumer(Consumer $consumer, $user, bool $restrictAssigned): ?WaterMeter
    {
        // Try assigned meter for this reader when scoping is enabled
        if ($restrictAssigned && $user && method_exists($user, 'id')) {
            $assigned = WaterMeter::query()
                ->where('consumer_id', $consumer->id)
                ->whereExists(function ($sub) use ($user) {
                    $sub->select(DB::raw(1))
                        ->from('meter_reader_assignments as mra')
                        ->whereColumn('mra.water_meter_id', 'water_meters.id')
                        ->where('mra.reader_id', $user->id)
                        ->where('mra.active', true)
                        ->whereNull('mra.end_at');
                })
                ->orderByDesc('installed_at')
                ->orderByDesc('id')
                ->first();

            if ($assigned) {
                return $assigned;
            }
        }

        // Prefer active meter, fallback to latest
        $active = WaterMeter::query()
            ->where('consumer_id', $consumer->id)
            ->where('status', 'active')
            ->orderByDesc('installed_at')
            ->orderByDesc('id')
            ->first();

        if ($active) {
            return $active;
        }

        return WaterMeter::query()
            ->where('consumer_id', $consumer->id)
            ->orderByDesc('installed_at')
            ->orderByDesc('id')
            ->first();
    }

    protected function formatDate($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if ($value) {
            return Carbon::parse((string) $value)->toDateString();
        }
        return null;
    }

    protected function normalizeTag(string $s): string
    {
        return strtoupper(str_replace([' ', '-'], '', $s));
    }
}