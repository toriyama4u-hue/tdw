<?php

namespace App\Http\Controllers\ConsumerPortal;

use App\ConsumerPortal\Models\Bill;
use App\ConsumerPortal\Models\MeterReading;
use App\ConsumerPortal\Models\WaterMeter as PortalWaterMeter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Consumer as AdminConsumer;
use App\Models\MeterReading as AdminMeterReading;
use App\Models\Bill as AdminBill;
use App\Models\WaterMeter as AdminWaterMeter;

class ConsumerDashboardController extends ConsumerBaseController
{
    public function index()
    {
        $consumer = $this->me();
        $this->ensurePortalDataSynced($consumer);

        $latestReading = $consumer->meterReadings()
            ->orderByDesc('reading_date')
            ->first();

        $currentBill = $consumer->bills()
            ->orderByDesc('billing_month')
            ->first();

        // Outstanding balance (sum of amount - amount_paid)
        $outstanding = Bill::query()
            ->where('consumer_id', $consumer->id)
            ->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as outstanding')
            ->value('outstanding') ?? 0;

        // Arrears: unpaid/partial amounts
        $arrears = Bill::query()
            ->where('consumer_id', $consumer->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as arrears')
            ->value('arrears') ?? 0;

        // Last 6 months window
        $end = Carbon::now()->endOfMonth();
        $start = Carbon::now()->startOfMonth()->subMonths(5);

        // Consumption by month (sum of volume)
        $consumptionMap = DB::connection('consumer')
            ->table('meter_readings')
            ->where('consumer_id', $consumer->id)
            ->whereBetween('reading_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE_FORMAT(reading_date, "%Y-%m") as ym, SUM(volume) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        // Billing amount by month (sum of amount)
        $billingMap = DB::connection('consumer')
            ->table('bills')
            ->where('consumer_id', $consumer->id)
            ->whereBetween('billing_month', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE_FORMAT(billing_month, "%Y-%m") as ym, SUM(amount) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        // Normalize series to cover each month in the window
        $labels = [];
        $consumption = [];
        $billing = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $ym = $cursor->format('Y-m');
            $labels[] = $ym;
            $consumption[] = (float) ($consumptionMap[$ym] ?? 0);
            $billing[] = (float) ($billingMap[$ym] ?? 0);
            $cursor->addMonth();
        }

        $consumptionSeries = [
            'labels' => $labels,
            'data' => $consumption,
        ];

        $billingSeries = [
            'labels' => $labels,
            'data' => $billing,
        ];

        // Current month consumption (sum of all validated readings for current month)
        $currentMonthConsumption = round(MeterReading::query()
            ->where('consumer_id', $consumer->id)
            ->where('status', 'validated')
            ->whereBetween('reading_date', [Carbon::now()->startOfMonth()->toDateString(), Carbon::now()->endOfMonth()->toDateString()])
            ->sum('volume'), 0);

        // Recent activity for dashboard (more presentable UI)
        $recentBills = $consumer->bills()
            ->orderByDesc('billing_month')
            ->limit(5)
            ->get(['billing_month', 'amount', 'amount_paid', 'status', 'due_date']);

        $recentReadings = $consumer->meterReadings()
            ->orderByDesc('reading_date')
            ->limit(5)
            ->get(['reading_date', 'volume', 'status']);

        return view('consumer.dashboard', compact(
            'consumer',
            'latestReading',
            'currentBill',
            'outstanding',
            'arrears',
            'consumptionSeries',
            'billingSeries',
            'currentMonthConsumption',
            'recentBills',
            'recentReadings'
        ));
    }

    public function feed()
    {
        $consumer = $this->me();
        $this->ensurePortalDataSynced($consumer);

        $latestReading = $consumer->meterReadings()
            ->orderByDesc('reading_date')
            ->first();

        $currentBill = $consumer->bills()
            ->where('billing_month', '>=', Carbon::now()->startOfMonth()->toDateString())
            ->where('billing_month', '<=', Carbon::now()->endOfMonth()->toDateString())
            ->first();

        if (!$currentBill) {
            $currentBill = $consumer->bills()
                ->orderByDesc('billing_month')
                ->first();
        }

        $outstanding = Bill::query()
            ->where('consumer_id', $consumer->id)
            ->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as outstanding')
            ->value('outstanding') ?? 0;

        // Calculate arrears (unpaid amounts from previous bills)
        $arrears = Bill::query()
            ->where('consumer_id', $consumer->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as arrears')
            ->value('arrears') ?? 0;

        $end = Carbon::now()->endOfMonth();
        $start = Carbon::now()->startOfMonth()->subMonths(5);

        $consumptionMap = DB::connection('consumer')
            ->table('meter_readings')
            ->where('consumer_id', $consumer->id)
            ->whereBetween('reading_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE_FORMAT(reading_date, "%Y-%m") as ym, SUM(volume) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $billingMap = DB::connection('consumer')
            ->table('bills')
            ->where('consumer_id', $consumer->id)
            ->whereBetween('billing_month', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE_FORMAT(billing_month, "%Y-%m") as ym, SUM(amount) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $labels = [];
        $consumption = [];
        $billing = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $ym = $cursor->format('Y-m');
            $labels[] = $ym;
            $consumption[] = (float) ($consumptionMap[$ym] ?? 0);
            $billing[] = (float) ($billingMap[$ym] ?? 0);
            $cursor->addMonth();
        }

        // Current month consumption (sum of all validated readings for current month)
        $currentMonthConsumption = round(MeterReading::query()
            ->where('consumer_id', $consumer->id)
            ->where('status', 'validated')
            ->whereBetween('reading_date', [Carbon::now()->startOfMonth()->toDateString(), Carbon::now()->endOfMonth()->toDateString()])
            ->sum('volume'), 0);

        $recentBills = $consumer->bills()
            ->orderByDesc('billing_month')
            ->limit(5)
            ->get(['billing_month', 'amount', 'amount_paid', 'status', 'due_date']);

        $recentReadings = $consumer->meterReadings()
            ->orderByDesc('reading_date')
            ->limit(5)
            ->get(['reading_date', 'volume', 'status']);

        return response()->json([
            'latestReading' => $latestReading ? [
                'reading_date' => $latestReading->reading_date ? Carbon::parse($latestReading->reading_date)->toDateString() : null,
                'volume' => (float) ($latestReading->volume ?? 0),
                'status' => (string) ($latestReading->status ?? ''),
            ] : null,
            'currentBill' => $currentBill ? [
                'billing_month' => $currentBill->billing_month ? Carbon::parse($currentBill->billing_month)->toDateString() : null,
                'amount' => (float) ($currentBill->amount ?? 0),
                'amount_paid' => (float) ($currentBill->amount_paid ?? 0),
                'status' => (string) ($currentBill->status ?? ''),
                'due_date' => $currentBill->due_date ? Carbon::parse($currentBill->due_date)->toDateString() : null,
            ] : null,
            'outstanding' => (float) $outstanding,
            'arrears' => (float) $arrears,
            'currentMonthConsumption' => (float) $currentMonthConsumption,
            'consumptionSeries' => [
                'labels' => $labels,
                'data' => $consumption,
            ],
            'billingSeries' => [
                'labels' => $labels,
                'data' => $billing,
            ],
            'recentBills' => $recentBills->map(function ($b) {
                return [
                    'billing_month' => $b->billing_month ? Carbon::parse($b->billing_month)->toDateString() : null,
                    'amount' => (float) ($b->amount ?? 0),
                    'amount_paid' => (float) ($b->amount_paid ?? 0),
                    'status' => (string) ($b->status ?? ''),
                    'due_date' => $b->due_date ? Carbon::parse($b->due_date)->toDateString() : null,
                ];
            }),
            'recentReadings' => $recentReadings->map(function ($r) {
                return [
                    'reading_date' => $r->reading_date ? Carbon::parse($r->reading_date)->toDateString() : null,
                    'volume' => (float) ($r->volume ?? 0),
                    'status' => (string) ($r->status ?? ''),
                ];
            }),
        ]);
    }

}
