@extends('layouts.Consumer')

@section('title', 'My Usage')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-gray-900">My Usage</h1>
    <p class="text-sm text-gray-600">Track your water consumption over time</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="card">
        <div class="text-sm text-gray-500">Latest Reading</div>
        @if ($latestReading)
            <div class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format((float) $latestReading->volume, 0, '.', '') }} m³</div>
            <div class="mt-1 text-xs text-gray-500">{{ $latestReading->reading_date?->toFormattedDateString() }}</div>
        @else
            <div class="mt-2 text-2xl font-semibold text-gray-900">—</div>
            <div class="mt-1 text-xs text-gray-500">No readings yet</div>
        @endif
    </div>
    <div class="card md:col-span-2">
        <div class="text-sm text-gray-500">Monthly Consumption (last 6 months)</div>
        <div class="mt-2">
            <canvas id="usageChart" height="110"></canvas>
        </div>
    </div>
</div>

<form method="GET" class="card mb-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <label for="from" class="block text-sm font-medium text-gray-700">From</label>
            <input type="date" id="from" name="from" value="{{ request('from') }}" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <label for="to" class="block text-sm font-medium text-gray-700">To</label>
            <input type="date" id="to" name="to" value="{{ request('to') }}" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div class="flex items-end">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('consumer.usage.index') }}" class="ml-2 btn-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card p-0 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">Reading Date</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-700">Meter Reading</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-700">Consumption</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($readings as $r)
                    @php
                        // Calculate consumption for this reading
                        $currentReading = (float) $r->reading_value;
                        $digits = (int) config('meters.odometer_digits', 5);
                        $modulus = pow(10, $digits);

                        // Find previous reading to calculate consumption
                        $previousReading = \App\ConsumerPortal\Models\MeterReading::query()
                            ->where('consumer_id', $r->consumer_id)
                            ->where('reading_date', '<', $r->reading_date)
                            ->orderByDesc('reading_date')
                            ->orderByDesc('id')
                            ->first();

                        $previousValue = $previousReading ? (float) $previousReading->reading_value : 0;

                        if ($currentReading < $previousValue) {
                            // Rollover occurred
                            $consumption = ($modulus - $previousValue) + $currentReading;
                        } else {
                            // Normal calculation
                            $consumption = $currentReading - $previousValue;
                        }

                        // For first reading, consumption is 0
                        $consumption = $previousReading ? max(0, $consumption) : 0;
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-gray-900">{{ \Illuminate\Support\Carbon::parse($r->reading_date)->toFormattedDateString() }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($currentReading, 0, '.', '') }} m³</td>
                        <td class="px-4 py-3 text-right font-medium {{ $consumption > 0 ? 'text-blue-600' : 'text-gray-500' }}">
                            {{ number_format($consumption, 0, '.', '') }} m³
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded px-2 py-0.5 text-xs
                                {{ $r->status === 'validated' ? 'bg-green-50 text-green-700' : ($r->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-gray-50 text-gray-700') }}">
                                {{ ucfirst($r->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-center text-gray-500" colspan="4">No readings found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-4 py-3 border-t border-gray-100">
        {{ $readings->links() }}
    </div>
</div>

<script type="application/json" id="usage-chart-data">
{!! json_encode([
    'labels' => $consumptionSeries['labels'] ?? [],
    'data' => $consumptionSeries['data'] ?? [],
], JSON_UNESCAPED_SLASHES) !!}
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" integrity="sha256-sx6lQyqG7yqz3hG5Z8M0z2y2J2r0m6pGZ7Pq6k4i36Q=" crossorigin="anonymous"></script>
<script>
(function () {
    const el = document.getElementById('usage-chart-data');
    if (!el) return;
    const payload = JSON.parse(el.textContent || '{}');

    const grid = { color: 'rgba(0,0,0,0.06)' };
    const ticks = { color: '#6b7280', font: { size: 11 } };

    const ctx = document.getElementById('usageChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: payload.labels || [],
            datasets: [{
                label: 'm³',
                data: payload.data || [],
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.15)',
                tension: 0.3,
                fill: true,
                pointRadius: 3,
                pointHoverRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: { legend: { display: false } },
            scales: {
                x: { grid, ticks },
                y: { grid, ticks, beginAtZero: true }
            }
        }
    });
})();
</script>
@endsection
