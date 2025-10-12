@extends('layouts.Consumer')

@section('title', 'Dashboard')

@section('content')
<!-- Header -->
<div class="mb-8">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm">
        <div class="p-6 md:p-8">
            @php
                $u = auth('consumer')->user();
                $photo = $u ? (string) ($u->getAttribute('profile_photo_url') ?? '') : '';
                $display = $u ? (string) ($u->getAttribute('display_name') ?? $u->getAttribute('name') ?? ($consumer->name ?? 'Account')) : ($consumer->name ?? 'Account');
                $initial = strtoupper(mb_substr($display, 0, 1));
            @endphp
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div class="flex items-center gap-4">
                    @if($photo !== '')
                        <a href="{{ route('consumer.profile.edit') }}" class="shrink-0 focus-ring">
                            <img src="{{ $photo }}" alt="Avatar" class="h-12 w-12 md:h-14 md:w-14 rounded-full object-cover ring-2 ring-white/40">
                        </a>
                    @else
                        <a href="{{ route('consumer.profile.edit') }}" class="shrink-0 focus-ring">
                            <span class="h-12 w-12 md:h-14 md:w-14 rounded-full bg-white/20 text-white inline-flex items-center justify-center text-lg md:text-xl font-semibold">{{ $initial }}</span>
                        </a>
                    @endif
                    <div>
                        <h1 class="text-2xl font-semibold">Welcome, {{ $display }}</h1>
                        <p class="mt-1 text-sm text-indigo-100">Here’s a quick overview of your account.</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="rounded-lg bg-white/10 backdrop-blur p-3">
                        <div class="text-xs uppercase tracking-wide text-indigo-200">This Month's Usage</div>
                        <div class="mt-1 text-lg font-semibold" id="chip-month-consumption">{{ number_format((float) $currentMonthConsumption, 0, '.', '') }} m³</div>
                    </div>
                    <div class="rounded-lg bg-white/10 backdrop-blur p-3">
                        <div class="text-xs uppercase tracking-wide text-indigo-200">Latest Reading</div>
                        <div class="mt-1 text-lg font-semibold" id="chip-latest-reading">{{ number_format((float) ($latestReading->volume ?? 0), 0, '.', '') }} m³</div>
                    </div>
                    <div class="rounded-lg bg-white/10 backdrop-blur p-3">
                        <div class="text-xs uppercase tracking-wide text-indigo-200">Current Bill</div>
                        <div class="mt-1 text-lg font-semibold" id="current-bill-amount">₱{{ number_format((float) ($currentBill?->amount ?? 0), 2) }}</div>
                    </div>
                    <div class="rounded-lg bg-white/10 backdrop-blur p-3">
                        <div class="text-xs uppercase tracking-wide text-indigo-200">Outstanding</div>
                        <div class="mt-1 text-lg font-semibold" id="outstanding-amount">₱{{ number_format((float) $outstanding, 2) }}</div>
                    </div>
                </div>
            </div>
            <div class="mt-4 flex items-center gap-2">
                <a href="{{ route('consumer.bills.index') }}" class="inline-flex items-center rounded-md bg-white/90 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-white focus-ring">
                    View Bills
                </a>
                <a href="{{ route('consumer.usage.index') }}" class="inline-flex items-center rounded-md border border-white/50 px-3 py-2 text-sm font-semibold text-white/90 hover:bg-white/10 focus-ring">
                    View Usage
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Identifiers -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 flex items-start gap-3">
        <div class="h-10 w-10 rounded-lg bg-indigo-50 text-indigo-700 inline-flex items-center justify-center">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h10M4 18h8"/></svg>
        </div>
        <div>
            <div class="text-sm font-medium text-gray-500">Account Number</div>
            <div class="mt-1 text-xl font-semibold text-gray-900">
                {{ $consumer->account_number ?? '—' }}
            </div>
            <div class="mt-1 text-xs text-gray-500">Provided by the Water District</div>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 flex items-start gap-3">
        <div class="h-10 w-10 rounded-lg bg-blue-50 text-blue-700 inline-flex items-center justify-center">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3c4 5 6 7 6 10a6 6 0 1 1-12 0c0-3 2-5 6-10z"/></svg>
        </div>
        <div>
            <div class="text-sm font-medium text-gray-500">Meter Tag Number</div>
            <div class="mt-1 text-xl font-semibold text-gray-900">
                {{ $consumer->current_tag_number ?? '—' }}
            </div>
            <div class="mt-1 text-xs text-gray-500">Used for readings and billing</div>
        </div>
    </div>
</div>
<!-- Quick Actions -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <a href="{{ route('consumer.bills.index') }}" class="group rounded-xl border border-gray-200 bg-white p-5 hover:shadow-sm focus-ring">
        <div class="flex items-center gap-3">
            <div class="rounded-md bg-indigo-50 p-2 text-indigo-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 10h16M4 14h16M4 18h10"></path></svg>
            </div>
            <div class="flex-1">
                <div class="text-sm font-medium text-gray-900">My Bills</div>
                <div class="text-xs text-gray-500 group-hover:text-gray-600">See current and past statements</div>
            </div>
            <svg class="h-4 w-4 text-gray-400 group-hover:text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
        </div>
    </a>
    <a href="{{ route('consumer.usage.index') }}" class="group rounded-xl border border-gray-200 bg-white p-5 hover:shadow-sm focus-ring">
        <div class="flex items-center gap-3">
            <div class="rounded-md bg-emerald-50 p-2 text-emerald-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 16l4-4 4 4 8-8"></path></svg>
            </div>
            <div class="flex-1">
                <div class="text-sm font-medium text-gray-900">My Usage</div>
                <div class="text-xs text-gray-500 group-hover:text-gray-600">Track monthly consumption</div>
            </div>
            <svg class="h-4 w-4 text-gray-400 group-hover:text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
        </div>
    </a>
    <a href="{{ route('consumer.notifications.index') }}" class="group rounded-xl border border-gray-200 bg-white p-5 hover:shadow-sm focus-ring">
        <div class="flex items-center gap-3">
            <div class="rounded-md bg-amber-50 p-2 text-amber-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9m-6 13a2 2 0 002-2H10a2 2 0 002 2z"></path></svg>
            </div>
            <div class="flex-1">
                <div class="text-sm font-medium text-gray-900">Notifications</div>
                <div class="text-xs text-gray-500 group-hover:text-gray-600">Reminders and updates</div>
            </div>
            <svg class="h-4 w-4 text-gray-400 group-hover:text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
        </div>
    </a>
</div>

<!-- KPIs -->
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <div class="text-sm font-medium text-gray-500">This Month Consumption</div>
            <div class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">m³</div>
        </div>
        <div class="mt-3 text-3xl font-semibold text-gray-900" id="current-month-consumption">
            {{ number_format((float) $currentMonthConsumption, 0, '.', '') }} m³
        </div>
        <div class="mt-1 text-xs text-gray-500">Sum of readings this month</div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="text-sm font-medium text-gray-500">Latest Reading</div>
        @if ($latestReading)
            <div class="mt-3 text-3xl font-semibold text-gray-900" id="latest-reading-volume">{{ number_format((float) ($latestReading->volume ?? 0), 0, '.', '') }}</div>
            <div class="mt-1 text-xs text-gray-500" id="latest-reading-date">{{ $latestReading?->reading_date ? \Illuminate\Support\Carbon::parse($latestReading->reading_date)->format('M d, Y') : '' }}</div>
        @else
            <div class="mt-3 text-3xl font-semibold text-gray-900" id="latest-reading-volume">—</div>
            <div class="mt-1 text-xs text-gray-500" id="latest-reading-date">No readings yet</div>
        @endif
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="text-sm font-medium text-gray-500">Current Bill</div>
        @php
            $billAmount = $currentBill?->amount ?? 0;
            $amountPaid = $currentBill?->amount_paid ?? 0;
            $balance = max($billAmount - $amountPaid, 0);
            $status = $currentBill?->status ?? '—';
        @endphp
        <div class="mt-3 text-3xl font-semibold text-gray-900" id="current-bill-kpi-amount">₱{{ number_format((float) $billAmount, 2) }}</div>
        <div class="mt-1 text-xs text-gray-500">
            @if ($currentBill)
                Due {{ $currentBill?->due_date ? \Illuminate\Support\Carbon::parse($currentBill->due_date)->toFormattedDateString() : 'TBA' }}
            @else
                No bill yet
            @endif
        </div>
        @if ($currentBill)
            <div class="mt-2">
                <span class="inline-flex items-center rounded px-2 py-0.5 text-xs
                    {{ $status === 'paid' ? 'bg-green-50 text-green-700' : ($status === 'partial' ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') }}">
                    {{ ucfirst($status) }}
                </span>
                @if($balance > 0)
                    <span class="ml-2 text-xs text-gray-600">Balance: ₱{{ number_format((float) $balance, 2) }}</span>
                @endif
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="text-sm font-medium text-gray-500">Outstanding Balance</div>
        <div class="mt-3 text-3xl font-semibold text-gray-900" id="outstanding-kpi-amount">₱{{ number_format((float) $outstanding, 2) }}</div>
        <div class="mt-1 text-xs text-gray-500">All unpaid and partial bills</div>
    </div>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-900">Monthly Consumption (m³)</h2>
        </div>
        <div class="mt-4">
            <canvas id="consumptionChart" height="180"></canvas>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-900">Monthly Billing (₱)</h2>
        </div>
        <div class="mt-4">
            <canvas id="billingChart" height="180"></canvas>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-900">Recent Bills</h2>
            <a href="{{ route('consumer.bills.index') }}" class="text-sm font-medium text-indigo-700 hover:underline">View all</a>
        </div>
        <ul class="mt-4 divide-y divide-gray-100">
            @forelse (($recentBills ?? []) as $b)
                @php
                    $amount = (float) data_get($b, 'amount', 0);
                    $amountPaid = (float) data_get($b, 'amount_paid', 0);
                    $balance = max($amount - $amountPaid, 0);
                    $bm = data_get($b, 'billing_month');
                    $dd = data_get($b, 'due_date');
                    $status = (string) data_get($b, 'status', '—');
                @endphp
                <li class="py-3 flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium text-gray-900">{{ $bm ? \Illuminate\Support\Carbon::parse($bm)->format('F Y') : '—' }}</div>
                        <div class="mt-0.5 text-xs text-gray-500">Due {{ $dd ? \Illuminate\Support\Carbon::parse($dd)->toFormattedDateString() : 'TBA' }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-semibold text-gray-900">₱{{ number_format($amount, 2) }}</div>
                        <div class="mt-1">
                            <span class="inline-flex items-center rounded px-2 py-0.5 text-xs
                                {{ $status === 'paid' ? 'bg-green-50 text-green-700' : ($status === 'partial' ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') }}">{{ ucfirst($status) }}</span>
                            @if($balance > 0)
                                <span class="ml-2 text-xs text-gray-600">₱{{ number_format((float) $balance, 2) }}</span>
                            @endif
                        </div>
                    </div>
                </li>
            @empty
                <li class="py-6 text-sm text-gray-500">No recent bills</li>
            @endforelse
        </ul>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-900">Recent Readings</h2>
            <a href="{{ route('consumer.usage.index') }}" class="text-sm font-medium text-indigo-700 hover:underline">View all</a>
        </div>
        <ul class="mt-4 divide-y divide-gray-100">
            @forelse (($recentReadings ?? []) as $r)
                @php
                    $rd = data_get($r, 'reading_date');
                    $rv = (float) data_get($r, 'volume', 0);
                    $rs = (string) data_get($r, 'status', '—');
                @endphp
                <li class="py-3 flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium text-gray-900">{{ $rd ? \Illuminate\Support\Carbon::parse($rd)->toFormattedDateString() : '—' }}</div>
                        <div class="mt-0.5 text-xs text-gray-500">Status: {{ ucfirst($rs) }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-semibold text-gray-900">{{ number_format($rv, 0) }} m³</div>
                        <span class="inline-flex items-center rounded px-2 py-0.5 text-xs
                            {{ $rs === 'validated' ? 'bg-green-50 text-green-700' : ($rs === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-gray-50 text-gray-700') }}">{{ ucfirst($rs) }}</span>
                    </div>
                </li>
            @empty
                <li class="py-6 text-sm text-gray-500">No recent readings</li>
            @endforelse
        </ul>
    </div>
</div>

{{-- Safe JSON injection for charts --}}
<script type="application/json" id="chart-data">
{!! json_encode([
    'consumption' => [
        'labels' => $consumptionSeries['labels'] ?? [],
        'data' => $consumptionSeries['data'] ?? [],
    ],
    'billing' => [
        'labels' => $billingSeries['labels'] ?? [],
        'data' => $billingSeries['data'] ?? [],
    ],
], JSON_UNESCAPED_SLASHES) !!}
</script>

{{-- Real-time polling script --}}
<script>
(function () {
    function fmtPeso(n) {
        try { return '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); } catch (e) { return '₱0.00'; }
    }
    function fmtVol(n) {
        try { return String(Math.floor(Number(n || 0))); } catch (e) { return '0'; }
    }
    function setText(id, text) {
        var el = document.getElementById(id);
        if (el) el.textContent = text;
    }
    function renderList(titleUnit, series) {
        var labels = (series && series.labels) || [];
        var values = (series && series.data) || [];
        var html = '<div class="text-xs text-gray-500 mb-2">Fallback view</div>';
        html += '<div class="grid grid-cols-2 gap-2 text-sm">';
        for (var i = 0; i < labels.length; i++) {
            var v = values[i] || 0;
            var val = titleUnit === "₱" ? fmtPeso(v) : fmtVol(v);
            html += '<div class="text-gray-500">' + labels[i] + '</div>';
            html += '<div class="text-right font-medium">' + val + '</div>';
        }
        html += '</div>';
        return html;
    }

    function updateDashboard() {
        fetch('/consumer/dashboard/feed', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status)); })
            .then(function (data) {
                var bill = data.currentBill || null;
                var outstanding = Number(data.outstanding || 0);

                // Header cards
                setText('outstanding-amount', fmtPeso(outstanding));
                // KPIs
                setText('outstanding-kpi-amount', fmtPeso(outstanding));

                if (bill) {
                    setText('current-bill-amount', fmtPeso(bill.amount));
                    setText('current-bill-kpi-amount', fmtPeso(bill.amount));
                } else {
                    setText('current-bill-amount', fmtPeso(0));
                    setText('current-bill-kpi-amount', fmtPeso(0));
                }

                setText('current-month-consumption', fmtVol(data.currentMonthConsumption) + ' m³');
                setText('chip-month-consumption', fmtVol(data.currentMonthConsumption) + ' m³');

                // Update charts in real-time if instances exist
                if (window._consumptionChart && data.consumptionSeries) {
                    window._consumptionChart.data.labels = data.consumptionSeries.labels || [];
                    window._consumptionChart.data.datasets[0].data = data.consumptionSeries.data || [];
                    window._consumptionChart.update();
                }
                if (window._billingChart && data.billingSeries) {
                    window._billingChart.data.labels = data.billingSeries.labels || [];
                    window._billingChart.data.datasets[0].data = data.billingSeries.data || [];
                    window._billingChart.update();
                }

                // Fallback simple list rendering when Chart.js is unavailable
                if (!window._consumptionChart && data.consumptionSeries) {
                    try {
                        var cHost = document.getElementById('consumptionChart');
                        if (cHost && cHost.parentElement) {
                            cHost.parentElement.innerHTML = renderList('m³', data.consumptionSeries);
                        }
                    } catch (e) {}
                }
                if (!window._billingChart && data.billingSeries) {
                    try {
                        var bHost = document.getElementById('billingChart');
                        if (bHost && bHost.parentElement) {
                            bHost.parentElement.innerHTML = renderList('₱', data.billingSeries);
                        }
                    } catch (e) {}
                }

                var lr = data.latestReading || null;
                if (lr) {
                    setText('latest-reading-volume', fmtVol(lr.volume));
                    var dateText = lr.reading_date
                        ? new Date(lr.reading_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
                        : '';
                    setText('latest-reading-date', dateText);
                    setText('chip-latest-reading', fmtVol(lr.volume) + ' m³');
                } else {
                    setText('latest-reading-volume', '—');
                    setText('latest-reading-date', 'No readings yet');
                    setText('chip-latest-reading', '—');
                }
            })
            .catch(function (err) {
                // Intentionally silent to avoid breaking UI if feed is temporarily unavailable
                // console.warn('Dashboard feed error', err);
            });
    }

    window.updateDashboard = updateDashboard;

    // Initial fetch and polling
    updateDashboard();
    setInterval(updateDashboard, 5000);
})();
</script>

{{-- Chart.js via CDN --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"  crossorigin="anonymous"></script>
<script>
(function () {
    const el = document.getElementById('chart-data');
    if (!el) return;
    const payload = JSON.parse(el.textContent || '{}');

    const grid = { color: 'rgba(0,0,0,0.06)' };
    const ticks = { color: '#6b7280', font: { size: 11 } };

    // Consumption line
    const cctx = document.getElementById('consumptionChart').getContext('2d');
    window._consumptionChart = new Chart(cctx, {
        type: 'line',
        data: {
            labels: payload.consumption.labels,
            datasets: [{
                label: 'm³',
                data: payload.consumption.data,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.15)',
                tension: 0.35,
                fill: true,
                pointRadius: 3,
                pointHoverRadius: 4,
            }]
        },
        options: {
            responsive: true,
            interaction: { intersect: false, mode: 'index' },
            plugins: { legend: { display: false } },
            scales: {
                x: { grid, ticks },
                y: { grid, ticks, beginAtZero: true }
            }
        }
    });

    // Billing bar
    const bctx = document.getElementById('billingChart').getContext('2d');
    window._billingChart = new Chart(bctx, {
        type: 'bar',
        data: {
            labels: payload.billing.labels,
            datasets: [{
                label: '₱',
                data: payload.billing.data,
                backgroundColor: 'rgba(16, 185, 129, 0.65)',
                borderColor: 'rgba(5, 150, 105, 1)',
                borderWidth: 1,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid, ticks },
                y: { grid, ticks, beginAtZero: true }
            }
        }
    });
})();
// Trigger a refresh after charts are created
if (window.updateDashboard) { try { window.updateDashboard(); } catch (e) {} }
</script>
@endsection
