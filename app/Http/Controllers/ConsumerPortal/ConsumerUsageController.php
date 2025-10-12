<?php

namespace App\Http\Controllers\ConsumerPortal;

use App\ConsumerPortal\Models\MeterReading;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ConsumerUsageController extends ConsumerBaseController
{
    public function index(Request $request)
    {
        $consumer = $this->me();

        // Sanitize & validate input filters
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $readingsQuery = MeterReading::query()
            ->where('consumer_id', $consumer->id)
            ->orderByDesc('reading_date');

        if (!empty($validated['from'])) {
            $readingsQuery->where('reading_date', '>=', $validated['from']);
        }
        if (!empty($validated['to'])) {
            $readingsQuery->where('reading_date', '<=', $validated['to']);
        }

        $readings = $readingsQuery->paginate(config('pagination.per_page', 10))->withQueryString();

        // Last 6 months window for chart
        $end = Carbon::now()->endOfMonth();
        $start = Carbon::now()->startOfMonth()->subMonths(5);

        // For consumer portal, we already have calculated volume data
        // Just sum the volume by month (this is the actual consumption)
        $consumptionMap = DB::connection('consumer')
            ->table('meter_readings')
            ->where('consumer_id', $consumer->id)
            ->whereBetween('reading_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE_FORMAT(reading_date, "%Y-%m") as ym, SUM(volume) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $labels = [];
        $data = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $ym = $cursor->format('Y-m');
            $labels[] = $ym;
            $data[] = (float) ($consumptionMap[$ym] ?? 0);
            $cursor->addMonth();
        }

        $consumptionSeries = [
            'labels' => $labels,
            'data' => $data,
        ];

        $latestReading = MeterReading::query()
            ->where('consumer_id', $consumer->id)
            ->orderByDesc('reading_date')
            ->first();

        return view('consumer.usage.index', compact('consumer', 'readings', 'consumptionSeries', 'latestReading'));
    }
}
