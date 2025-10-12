<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Consumer;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\User;
use App\Models\WaterMeter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\ConsumerPortal\Models\PortalNotification;
use App\ConsumerPortal\Models\Consumer as PortalConsumer;

class DashboardController extends Controller
{
    /**
     * Dashboard landing page aggregations.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory
     */
    public function index(Request $request)
    {
        $role = $this->getRole($request);

        $metrics = $this->getKeyMetrics();
        $latest = $this->getLatestUploadedReadingsMetrics();
        $metrics['latest_uploaded_readings_count'] = $latest['count'];
        $metrics['latest_uploaded_readings_date'] = $latest['date'];

        [$billing, $outstandingTotal] = $this->getBillingOverview();
        $users = $this->getUsersByRole();
        $chart = $this->getChartData();
        $recent = $this->getRecentActivity();
        $alerts = $this->getAlerts($outstandingTotal);
        $modules = $this->getModulesForRole($role);

        // Create consumer-portal notifications for due/overdue bills (idempotent per day)
        $this->notifyPortalDueOverdueOncePerDay();

        return view('dashboard', [
            'role' => $role,
            'modules' => $modules,
            'metrics' => $metrics,
            'billing' => $billing,
            'users' => $users,
            'chart' => $chart,
            'recent' => $recent,
            'alerts' => $alerts,
        ]);
    }

    /**
     * Resolve current user role or default to admin.
     *
     * @param Request $request
     * @return string
     */
    private function getRole(Request $request): string
    {
        return optional($request->user())->role ?? 'admin';
    }

    /**
     * Key metrics across consumers, meters, and readings.
     *
     * @return array{total_consumers_active_with_meters:int,total_water_meters_active:int,total_meter_readings_validated:int}
     */
    private function getKeyMetrics(): array
    {
        return Cache::remember('dash.key_metrics', 60, function () {
            return [
                'total_consumers_active_with_meters' => Consumer::where('status', 'active')
                    ->whereHas('waterMeters', fn ($q) => $q->where('status', 'active'))
                    ->count(),
                'total_water_meters_active' => WaterMeter::where('status', 'active')->count(),
                'total_meter_readings_validated' => MeterReading::where('status', 'validated')->count(),
            ];
        });
    }

    /**
     * Latest uploaded readings batch metrics.
     *
     * @return array{count:int,date:Carbon|string|null}
     */
    private function getLatestUploadedReadingsMetrics(): array
    {
        return Cache::remember('dash.latest_uploaded', 60, function () {
            $latestReadingDate = MeterReading::max('reading_date');

            return [
                'count' => $latestReadingDate
                    ? MeterReading::whereDate('reading_date', $latestReadingDate)->count()
                    : 0,
                'date' => $latestReadingDate,
            ];
        });
    }

    /**
     * Billing overview and computed outstanding balance.
     *
     * @return array{0: array<string,mixed>, 1: float}
     */
    private function getBillingOverview(): array
    {
        return Cache::remember('dash.billing_overview', 60, function () {
            $billsPaidCount = Bill::where('status', 'paid')->count();
            $billsUnpaidCount = Bill::whereIn('status', ['unpaid', 'partial'])->count();

            $billedTotal = (float) Bill::sum('amount');
            // prefer completed payments to compute paid total
            $paidTotal = (float) Payment::where('status', 'completed')->sum('amount');
            // Fallback if payments empty, use bills.amount_paid
            if ($paidTotal === 0.0) {
                $paidTotal = (float) Bill::sum('amount_paid');
            }
            $outstandingTotal = max($billedTotal - $paidTotal, 0);

            $billing = [
                'paid' => ['count' => $billsPaidCount, 'amount' => $paidTotal],
                'unpaid' => ['count' => $billsUnpaidCount, 'amount' => $outstandingTotal],
                'billed_total' => $billedTotal,
            ];

            return [$billing, $outstandingTotal];
        });
    }

    /**
     * User accounts breakdown by role.
     *
     * @return array{admins:int,staff:int,meter_readers:int,consumers:int,total:int}
     */
    private function getUsersByRole(): array
    {
        return Cache::remember('dash.users_by_role', 60, function () {
            $byRole = User::select('role', DB::raw('COUNT(*) as c'))
                ->groupBy('role')->pluck('c', 'role')->all();

            return [
                'admins' => (int) ($byRole['admin'] ?? 0),
                'staff' => (int) ($byRole['staff'] ?? 0),
                'meter_readers' => (int) ($byRole['meter_reader'] ?? 0),
                'consumers' => (int) ($byRole['consumer'] ?? 0),
                'total' => (int) array_sum($byRole),
            ];
        });
    }

    /**
     * Chart series for the last 12 months.
     *
     * @return array{
     *   labels:\Illuminate\Support\Collection,
     *   consumption:\Illuminate\Support\Collection,
     *   billed:\Illuminate\Support\Collection,
     *   paid:\Illuminate\Support\Collection,
     *   userSeries:array<string,\Illuminate\Support\Collection>
     * }
     */
    private function getChartData(): array
    {
        $start = Carbon::now()->subMonths(11)->startOfMonth()->toDateString();

        return Cache::remember('dash.chart.'.$start, 120, function () use ($start) {
            // Chart data ranges (last 12 months)
            $months = collect(range(0, 11))->map(function ($i) {
                return Carbon::now()->subMonths(11 - $i)->startOfMonth();
            });
            $labels = $months->map(fn ($d) => $d->format('Y-m'))->values();

            // Consumption trends (validated) per month
            $consumptionRaw = MeterReading::select(
                    DB::raw("DATE_FORMAT(reading_date, '%Y-%m') as ym"),
                    DB::raw('SUM(volume) as total')
                )
                ->where('status', 'validated')
                ->whereDate('reading_date', '>=', $start)
                ->groupBy('ym')
                ->pluck('total', 'ym');
            $consumptionSeries = $labels->map(fn ($m) => (float) ($consumptionRaw[$m] ?? 0));

            // Billing and payments by month
            $billedRaw = Bill::select(
                    DB::raw("DATE_FORMAT(billing_month, '%Y-%m') as ym"),
                    DB::raw('SUM(amount) as total')
                )
                ->whereDate('billing_month', '>=', $start)
                ->groupBy('ym')
                ->pluck('total', 'ym');
            $billedSeries = $labels->map(fn ($m) => (float) ($billedRaw[$m] ?? 0));

            $paidRaw = Payment::select(
                    DB::raw("DATE_FORMAT(COALESCE(paid_at, created_at), '%Y-%m') as ym"),
                    DB::raw('SUM(amount) as total')
                )
                ->where(function ($q) {
                    $q->where('status', 'completed')->orWhereNull('status');
                })
                ->where(DB::raw("COALESCE(paid_at, created_at)"), '>=', $start)
                ->groupBy('ym')
                ->pluck('total', 'ym');
            $paidSeries = $labels->map(fn ($m) => (float) ($paidRaw[$m] ?? 0));

            // "User activity" approximation: new users created per month by role
            $roles = ['admin', 'staff', 'meter_reader', 'consumer'];
            $userSeries = [];
            foreach ($roles as $r) {
                $raw = User::where('role', $r)
                    ->whereDate('created_at', '>=', $start)
                    ->select(DB::raw("DATE_FORMAT(created_at, '%Y-%m') as ym"), DB::raw('COUNT(*) as c'))
                    ->groupBy('ym')
                    ->pluck('c', 'ym');
                $userSeries[$r] = $labels->map(fn ($m) => (int) ($raw[$m] ?? 0));
            }

            return [
                'labels' => $labels,
                'consumption' => $consumptionSeries,
                'billed' => $billedSeries,
                'paid' => $paidSeries,
                'userSeries' => $userSeries,
            ];
        });
    }

    /**
     * Latest activity snapshots.
     *
     * @return array{
     *   readings:\Illuminate\Database\Eloquent\Collection,
     *   bills:\Illuminate\Database\Eloquent\Collection,
     *   payments:\Illuminate\Database\Eloquent\Collection
     * }
     */
    private function getRecentActivity(): array
    {
        // Dashboard “Latest Meter Readings” pagination (per-page = 5)
        $page = max(1, (int) request()->query('ra_page', 1));
        $perPage = 5;
        $offset = ($page - 1) * $perPage;

        $cacheKey = 'dash.recent_activity.p' . $page;

        return Cache::remember($cacheKey, 30, function () use ($perPage, $offset, $page) {
            // Base query for readings
            $readingsBase = MeterReading::with(['consumer:id,name'])
                ->orderByDesc('reading_date')
                ->orderByDesc('id');

            $readingsTotal = (int) (clone $readingsBase)->count();

            $readings = (clone $readingsBase)
                ->skip($offset)->take($perPage)
                ->get(['id', 'consumer_id', 'reading_date', 'status', 'volume']);

            $hasPrev = $page > 1;
            $hasNext = ($offset + $readings->count()) < $readingsTotal;

            return [
                'readings' => $readings,
                'readings_page' => $page,
                'readings_has_prev' => $hasPrev,
                'readings_has_next' => $hasNext,

                'bills' => Bill::with(['consumer:id,name'])
                    ->orderByDesc('created_at')->take(5)
                    ->get(['id', 'consumer_id', 'amount', 'billing_month', 'due_date', 'status', 'created_at']),

                'payments' => Payment::with(['bill.consumer:id,name'])
                    ->orderByDesc(DB::raw('COALESCE(paid_at, created_at)'))->take(5)
                    ->get(['id', 'bill_id', 'amount', 'status', 'method', 'paid_at', 'created_at']),
            ];
        });
    }

    /**
     * Derive alerts based on system state.
     *
     * @param float $outstandingTotal
     * @return array{pending_meter_readings:int,overdue_bills:int,system_warnings:array<int,string>}
     */
    private function getAlerts(float $outstandingTotal): array
    {
        return [
            'pending_meter_readings' => MeterReading::where('status', 'pending')->count(),
            'overdue_bills' => Bill::whereIn('status', ['unpaid', 'partial'])
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', Carbon::today())->count(),
            'system_warnings' => $outstandingTotal > 0 ? ['Outstanding balance exists.'] : [],
        ];
    }

    /**
     * Create consumer-portal notifications for bills that are due today or overdue.
     * Runs at most once per day (idempotent via cache) to avoid spamming.
     */
    private function notifyPortalDueOverdueOncePerDay(): void
    {
        try {
            $today = Carbon::today();
            $cacheKey = 'dash.notify_due_overdue.' . $today->toDateString();

            // Only run once per day
            if (Cache::has($cacheKey)) {
                return;
            }

            // Find bills that are due today or overdue, and still unpaid/partial
            $bills = Bill::with(['consumer:id,name,email,phone'])
                ->whereIn('status', ['unpaid', 'partial'])
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', $today)
                ->orderBy('consumer_id')
                ->orderByDesc('due_date')
                ->limit(2000)
                ->get(['id', 'consumer_id', 'billing_month', 'due_date', 'amount', 'status']);

            foreach ($bills as $bill) {
                $adminConsumer = $bill->consumer;
                if (!$adminConsumer) {
                    continue;
                }

                $portalConsumer = $this->findPortalConsumerByAdminConsumer($adminConsumer);
                if (!$portalConsumer) {
                    continue;
                }

                $isDueToday = $bill->due_date && Carbon::parse($bill->due_date)->isSameDay($today);
                $title = $isDueToday ? 'Bill due today' : 'Bill overdue';
                $bm = $bill->billing_month ? Carbon::parse($bill->billing_month)->format('F Y') : 'this period';
                $dueStr = $bill->due_date ? Carbon::parse($bill->due_date)->toFormattedDateString() : 'TBA';

                $message = sprintf(
                    'Your bill for %s amounting to ₱%s is %s. Due date: %s.',
                    $bm,
                    number_format((float) $bill->amount, 2),
                    $isDueToday ? 'due today' : 'overdue',
                    $dueStr
                );

                try {
                    PortalNotification::query()->create([
                        'consumer_id' => (int) $portalConsumer->id,
                        'title' => $title,
                        'message' => $message,
                    ]);
                } catch (\Throwable $e) {
                    // Swallow portal write errors to avoid breaking the dashboard
                }
            }

            // Remember until end of day
            Cache::put($cacheKey, 1, $today->copy()->endOfDay()->addMinutes(10));
        } catch (\Throwable $e) {
            // Avoid surfacing errors on dashboard
        }
    }

    /**
     * Best-effort mapping from admin consumer to portal consumer.
     */
    private function findPortalConsumerByAdminConsumer(Consumer $adminConsumer): ?PortalConsumer
    {
        try {
            if (!empty($adminConsumer->email)) {
                $match = PortalConsumer::query()->where('email', $adminConsumer->email)->first();
                if ($match) {
                    return $match;
                }
            }
            return PortalConsumer::query()
                ->where('name', $adminConsumer->name)
                ->where('phone', $adminConsumer->phone)
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Role-aware modules visible in UI.
     *
     * @param string $role
     * @return array<int,string>
     */
    private function getModulesForRole(string $role): array
    {
        return match ($role) {
            'admin' => ['consumers','water_meters','meter_readings','billing','users','reports'],
            'staff' => ['consumers','water_meters','meter_readings','billing','reports'],
            'meter_reader' => ['meter_readings','consumers','reports'],
            'consumer' => ['billing','reports'],
            default => ['consumers','water_meters','meter_readings','billing','users','reports'],
        };
    }
}
