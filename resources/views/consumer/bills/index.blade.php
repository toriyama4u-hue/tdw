@extends('layouts.Consumer')

@section('title', 'My Bills')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-gray-900">My Bills</h1>
    <p class="text-sm text-gray-600">View your billing history and current balances</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="card">
        <div class="text-sm text-gray-500">Outstanding Balance</div>
        <div class="mt-2 text-2xl font-semibold text-gray-900">₱{{ number_format((float) $outstanding, 2) }}</div>
        <div class="mt-1 text-xs text-gray-500">All unpaid and partial bills</div>
    </div>
    <div class="card">
        <div class="text-sm text-gray-500">Unpaid/Partial Bills</div>
        <div class="mt-2 text-2xl font-semibold text-gray-900">{{ $unpaidCount }}</div>
        <div class="mt-1 text-xs text-gray-500">Count of open bills</div>
    </div>
    <div class="card">
        <div class="text-sm text-gray-500">Account</div>
        <div class="mt-2 text-sm text-gray-700">{{ $consumer->name }}</div>
        <div class="mt-1 text-xs text-gray-500">{{ $consumer->email ?? '—' }}</div>
    </div>
</div>

<form method="GET" class="card mb-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                <option value="">Any</option>
                @foreach (['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid'] as $val => $label)
                    <option value="{{ $val }}" @selected(request('status')===$val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="month" class="block text-sm font-medium text-gray-700">Month</label>
            <input type="month" id="month" name="month" value="{{ request('month') }}" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div class="flex items-end">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('consumer.bills.index') }}" class="ml-2 btn-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card p-0 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">Billing Month</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-700">Amount</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-700">Paid</th>
                    <th class="px-4 py-3 text-right font-semibold text-gray-700">Balance</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">Due Date</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">Status</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($bills as $bill)
                    @php
                        // balance computed below after deriving bill amount per fixed rates
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-gray-900">{{ \Illuminate\Support\Carbon::parse($bill->billing_month)->format('F Y') }}</td>
                        @php
                            // Config
                            $cfgRow   = config('billing') ?? [];
                            $ctypeRow = strtolower($consumer->type ?? 'residential');
    
                            $rateRow  = (float) ($cfgRow['rates'][$ctypeRow] ?? ($cfgRow['rates']['residential'] ?? 0));
                            $minCRow  = (float) ($cfgRow['min_charge'][$ctypeRow] ?? ($cfgRow['min_charge']['residential'] ?? 0));
                            $frRow    = (float) ($cfgRow['franchise_tax'] ?? 0.02);
                            $penRow   = (float) ($cfgRow['penalties'][$ctypeRow] ?? ($cfgRow['penalties']['residential'] ?? 0));
    
                            // Prefer portal-stored totals; amount column holds Total Due (before penalty) in portal
                            $amountStored = (float) ($bill->total_due ?? $bill->amount ?? 0);
    
                            // Add-ons
    $arrearsRow = isset($bill->arrears)
        ? (float) $bill->arrears
        : (float) \App\ConsumerPortal\Models\Bill::query()
            ->where('consumer_id', $consumer->id)
            ->whereDate('billing_month', '<', \Illuminate\Support\Carbon::parse($bill->billing_month)->toDateString())
            ->whereIn('status', ['unpaid','partial'])
            ->get(['total_due','amount','amount_paid'])
            ->sum(function ($b) {
                $base = (float) (($b->total_due ?? $b->amount) ?? 0);
                $paid = (float) ($b->amount_paid ?? 0);
                return max($base - $paid, 0);
            });
                            $othersRow  = (float) ($bill->others ?? 0);
    
                            // Calculate bill with minimum charge logic
                            // For existing bills, derive the usage from stored amounts
                            $usageStored = $bill->usage_m3 ?? null;
                            if (!is_null($usageStored)) {
                                // Calculate with minimum charge: max(usage * rate, minimum charge)
                                $calculated = round($usageStored * $rateRow, 2);
                                $billAmountRow = max($calculated, $minCRow);
                            } else {
                                // Derive from stored total (back-calculate)
                                $billAmountRow = max(0, round(($amountStored - $arrearsRow - $othersRow) / (1 + $frRow), 2));
                            }
                            $frAmtRow = round($billAmountRow * $frRow, 2);

                            // Usage calculation (no minimum charge logic)
                            $usageRow = ($rateRow > 0 && $billAmountRow > 0) ? round($billAmountRow / $rateRow, 3) : 0.000;
    
                            // After due (prefer stored if present on portal)
                            $afterDueRow = isset($bill->amount_after_due_date)
                                ? (float) $bill->amount_after_due_date
                                : ($penRow > 0 ? round($amountStored * (1 + $penRow), 2) : $amountStored);
    
                            // Row display values
                            $amtRow  = $amountStored; // show portal-stored Total Due (before penalty)
                            $balance = max($amountStored - (float)($bill->amount_paid ?? 0), 0);
                        @endphp
                        <td class="px-4 py-3 text-right">₱{{ number_format($amtRow, 2) }}</td>
                        <td class="px-4 py-3 text-right">₱{{ number_format((float) $bill->amount_paid, 2) }}</td>
                        <td class="px-4 py-3 text-right font-medium {{ $balance > 0 ? 'text-red-600' : 'text-gray-700' }}">₱{{ number_format((float) $balance, 2) }}</td>
                        <td class="px-4 py-3">
                            @php
                                $today = \Illuminate\Support\Carbon::today();
                                $due = $bill->due_date ? \Illuminate\Support\Carbon::parse($bill->due_date) : null;
                                $isOpen = in_array(strtolower($bill->status ?? ''), ['unpaid','partial']);
                                $isDueToday = $isOpen && $due && $due->isSameDay($today);
                                $isOverdue = $isOpen && $due && $due->lt($today);
                            @endphp
                            @if($bill->due_date)
                                <span class="{{ $isOverdue ? 'text-red-700 font-semibold' : ($isDueToday ? 'text-amber-700 font-semibold' : 'text-gray-700') }}">
                                    {{ $due->toFormattedDateString() }}
                                </span>
                                @if($isDueToday)
                                    <span class="ml-2 inline-flex items-center rounded bg-amber-50 text-amber-700 px-2 py-0.5 text-xs font-medium">Due Today</span>
                                @elseif($isOverdue)
                                    <span class="ml-2 inline-flex items-center rounded bg-red-50 text-red-700 px-2 py-0.5 text-xs font-semibold">Overdue</span>
                                @endif
                            @else
                                <span class="text-gray-500">TBA</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded px-2 py-0.5 text-xs
                                {{ $bill->status === 'paid' ? 'bg-green-50 text-green-700' : ($bill->status === 'partial' ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') }}">
                                {{ ucfirst($bill->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <button type="button" class="btn-secondary" onclick="openBillDetails('{{ $bill->id }}')">Details</button>
                            @php
                                // Recompute per strict steps for payload as well (self-contained)
                                $consumerType = strtolower($consumer->type ?? 'residential');
                                $cfg = config('billing') ?? [];
                                $pen = (float) ($cfg['penalties'][$consumerType] ?? ($cfg['penalties']['residential'] ?? 0));
                                $rate = (float) ($cfg['rates'][$consumerType] ?? ($cfg['rates']['residential'] ?? 0));
                                $fr = (float) ($cfg['franchise_tax'] ?? 0.02);
                                $minC = (float) ($cfg['min_charge'][$consumerType] ?? ($cfg['min_charge']['residential'] ?? 0));

                                $prevX = (float) ($bill->previous_reading ?? 0);
                                $presX = (float) ($bill->present_reading ?? 0);
                                $usageCalc = (float) ($bill->usage_m3 ?? max(0, $presX - $prevX));

                                // Calculate with minimum charge: max(usage * rate, minimum charge)
                                $calculatedBill = round($usageCalc * $rate, 2);
                                $billAmountCalc  = max($calculatedBill, $minC);
                                $frAmtCalc       = round($billAmountCalc * $fr, 2);
                                $arrearsCalc     = (float) ($bill->arrears ?? 0);
                                $othersCalc      = (float) ($bill->others ?? 0);
                                $amountTotalCalc = round($billAmountCalc + $frAmtCalc + $arrearsCalc + $othersCalc, 2);
                                $afterDueCalc    = $pen > 0 ? round($amountTotalCalc * (1 + $pen), 2) : $amountTotalCalc;
                            @endphp
                            @php
                                $seq = 'SEQ-'.str_pad((string)($bill->id ?? ''), 6, '0', STR_PAD_LEFT);
                                $bm = \Illuminate\Support\Carbon::parse($bill->billing_month)->format('F Y');
                                $issuedStr = optional($bill->created_at)->format('M d, Y');
                                $dueObj = $bill->due_date ? \Illuminate\Support\Carbon::parse($bill->due_date) : null;
                                $dueStr = $dueObj ? $dueObj->toFormattedDateString() : 'TBA';
                                $today = \Illuminate\Support\Carbon::today();
                                $isOpen = in_array(strtolower($bill->status ?? ''), ['unpaid','partial']);
                                $_isDueToday = $isOpen && $dueObj && $dueObj->isSameDay($today);
                                $_isOverdue = $isOpen && $dueObj && $dueObj->lt($today);

                                $payload = [
                                    'id' => (int)($bill->id ?? 0),
                                    'sequence' => $seq,
                                    'consumer_name' => (string)($consumer->name ?? ''),
                                    'consumer_address' => (string)($consumer->address ?? ''),
                                    'consumer_type' => $consumerType,
                                    'account_number' => (string)($consumer->account_number ?? ''),
                                    'tag_number' => (string)($consumer->current_tag_number ?? ''),
                                    'meter_number' => '', // not available on consumer list row
                                    'billing_month' => $bm,
                                    'issued_date' => $issuedStr,
                                    'due_date' => $dueStr,
                                    'due_date_iso' => $dueObj ? $dueObj->toDateString() : null,
                                    'is_due_today' => (bool) $_isDueToday,
                                    'is_overdue' => (bool) $_isOverdue,
                                    'status' => ucfirst($bill->status ?? 'Unknown'),
                                    // Prefer stored readings when present; otherwise null (we still derive usage)
                                    'previous_reading' => isset($bill->previous_reading) ? (float)$bill->previous_reading : null,
                                    'present_reading'  => isset($bill->present_reading)  ? (float)$bill->present_reading  : null,
                                    'usage_m3'         => (float)$usageRow,
                                    'rate_per_m3' => (float)$rateRow,
                                    'bill_amount' => (float)$billAmountRow,      // base bill derived from portal total
                                    'franchise_tax' => (float)$frAmtRow,         // 2% of base bill
                                    'franchise_percent' => (float)$frRow,        // e.g. 0.02 (2%)
                                    'arrears' => (float)$arrearsRow,
                                    'others' => (float)$othersRow,
                                    'total_due' => (float)$amountStored,         // before penalty (portal)
                                    'penalty_percent' => (float)$penRow,
                                    'after_due' => (float)$afterDueRow,
                                    'meter_reader_date' => '',
                                ];
                            @endphp
                            <script type="application/json" id="bill-json-{{ $bill->id }}">
                                {!! json_encode($payload) !!}
                            </script>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-6 text-center text-gray-500" colspan="7">No bills found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-4 py-3 border-t border-gray-100">
        {{ $bills->links() }}
    </div>
</div>

<style id="bnStyles">
/* Billing Notice styles (screen + print) */
.bn-wrapper { font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial; color:#111827; padding:14px; background:transparent; border-radius:0; overflow:visible; }
.bn-head { display:flex; justify-content:space-between; align-items:center; margin-top:8px; margin-bottom:12px; }
.bn-title { font-size:22px; font-weight:700; }
.bn-sub { font-size:14px; color:#6b7280; margin-top:2px; }
.bn-actions .btn-secondary { background:#f3f4f6; color:#111827; border:1px solid #e5e7eb; border-radius:8px; padding:6px 10px; font-size:13px; }
.bn-actions .btn-secondary:hover { background:#eef2ff; }

.card{ border:1px solid #e5e7eb; border-radius:16px; background:#fff; }
.card + .card { margin-top:12px; }
.card-body{ padding:16px; }

.section-title{ font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#6b7280; margin-bottom:10px; border-bottom:1px solid #f3f4f6; padding-bottom:6px; }

.bn-grid-2{ display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:12px; }
.bn-grid-3{ display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:8px 12px; }

.bn-kv > div{ min-height:44px; }
.bn-kv .k{ color:#6b7280; display:block; font-size:12px; margin-bottom:2px; }
.bn-kv .v{ color:#111827; font-weight:600; font-size:14px; font-variant-numeric: tabular-nums; }

.bn-breakdown > div{ padding:8px 10px; border-bottom:1px dashed #e5e7eb; }
.bn-breakdown .v{ text-align:right; font-size:14px; }
.bn-breakdown .span-2{ grid-column: span 2; }

#bn-total { font-weight:700; }
#bn-after { font-weight:800; color:#b91c1c; }

/* Chips for due status (screen + print) */
.chip{display:inline-flex;align-items:center;border-radius:9999px;padding:2px 6px;font-size:12px;line-height:1;border:1px solid transparent}
.chip--today{background:#fffbeb;color:#92400e;border-color:#fcd34d}
.chip--overdue{background:#fef2f2;color:#991b1b;border-color:#fca5a5}
/* Emphasis on values */
.v.warn{ color:#991b1b; font-weight:700; }
.v.attn{ color:#92400e; font-weight:700; }

@media print {
  body { background:#fff; margin:0; }
  .bn-actions { display:none !important; }
  .modal, .backdrop { display:none !important; }
  .bn-wrapper { padding:0; }
  .card{ page-break-inside: avoid; }
  .section-title{ color:#111827; border-color:#e5e7eb; }
  @page { margin: 14mm; }
}
</style>

{{-- Billing Details Modal (Consumer) --}}
<x-modal name="bill-details" :show="false" maxWidth="2xl">
    <div id="billNotice" class="bn-wrapper">
        <div class="bn-head">
            <div>
                <div class="bn-title">Billing Notice</div>
                <div id="bn-billing-month" class="bn-sub"></div>
            </div>
            <div class="bn-actions">
                <button type="button" class="btn-secondary" onclick="printBillNotice()">Print / Save PDF</button>
                <button type="button" class="btn-secondary" onclick="closeBillDetails()">Close</button>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="section-title">Account Summary</div>
                <div class="bn-grid-2 bn-kv">
                    <div><span class="k">Consumer</span><span id="bn-consumer" class="v"></span></div>
                    <div><span class="k">Account No.</span><span id="bn-account" class="v"></span></div>
                    <div><span class="k">Address</span><span id="bn-address" class="v"></span></div>
                    <div><span class="k">Tag No.</span><span id="bn-tag" class="v"></span></div>
                    <div><span class="k">Meter No.</span><span id="bn-meter" class="v"></span></div>
                    <div><span class="k">Sequence</span><span id="bn-seq" class="v"></span></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="section-title">Bill Breakdown</div>
                <div class="bn-grid-3 bn-kv bn-breakdown">
                    <div><span class="k">Previous Reading (m³)</span><span id="bn-prev" class="v"></span></div>
                    <div><span class="k">Present Reading (m³)</span><span id="bn-present" class="v"></span></div>
                    <div><span class="k">Usage (m³)</span><span id="bn-usage" class="v"></span></div>

                    <div><span class="k">Rate per m³</span><span class="v">₱<span id="bn-rate"></span></span></div>
                    <div><span class="k">Bill Amount</span><span class="v">₱<span id="bn-bill-amount"></span></span></div>
                    <div><span class="k">Franchise Tax (2%)</span><span class="v">₱<span id="bn-franchise"></span></span></div>

                    <div><span class="k">Arrears</span><span class="v">₱<span id="bn-arrears"></span></span></div>
                    <div><span class="k">Others</span><span class="v">₱<span id="bn-others"></span></span></div>
                    <div><span class="k">Total Due (before penalty)</span><span class="v">₱<span id="bn-total"></span></span></div>

                    <div><span class="k">Penalty %</span><span class="v"><span id="bn-penalty-pct"></span>%</span></div>
                    <div class="span-2"><span class="k">Amount After Due Date</span><span class="v">₱<span id="bn-after"></span></span></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="section-title">Dates & Status</div>
                <div class="bn-grid-2 bn-kv">
                    <div><span class="k">Meter Reader Date</span><span id="bn-reader-date" class="v"></span></div>
                    <div><span class="k">Issued Date</span><span id="bn-issued" class="v"></span></div>
                    <div><span class="k">Due Date</span><span id="bn-due" class="v"></span></div>
                    <div><span class="k">Status</span><span id="bn-status" class="v"></span></div>
                </div>
            </div>
        </div>
    </div>
</x-modal>

<script>
    function openBillDetails(id){
        try{
            var el = document.getElementById('bill-json-' + id);
            if(!el) return;
            var data = JSON.parse(el.textContent || '{}');

            var fmt2 = (n) => Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            var fmt3 = (n) => Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
            // For meter readings and usage (whole-number meters), show no decimals
            var fmtInt = (n) => String(Math.floor(Number(n || 0)));

            document.getElementById('bn-billing-month').textContent = data.billing_month || '';
            document.getElementById('bn-consumer').textContent = data.consumer_name || '—';
            document.getElementById('bn-account').textContent = data.account_number || '—';
            document.getElementById('bn-address').textContent = data.consumer_address || '—';
            document.getElementById('bn-tag').textContent = data.tag_number || '—';
            document.getElementById('bn-meter').textContent = data.meter_number || '—';
            document.getElementById('bn-seq').textContent = data.sequence || '—';

            // Readings (always numeric; fallback to 0.000 if missing)
            var prev = (data.previous_reading !== null && data.previous_reading !== undefined) ? Number(data.previous_reading) : NaN;
            var pres = (data.present_reading !== null && data.present_reading !== undefined) ? Number(data.present_reading) : NaN;
            var useg = (data.usage_m3 !== null && data.usage_m3 !== undefined) ? Number(data.usage_m3) : NaN;
            document.getElementById('bn-prev').textContent    = (prev !== null && prev !== undefined && isFinite(Number(prev))) ? (fmtInt(prev) + ' m³') : '—';
            document.getElementById('bn-present').textContent = (pres !== null && pres !== undefined && isFinite(Number(pres))) ? (fmtInt(pres) + ' m³') : '—';
            document.getElementById('bn-usage').textContent   = (useg !== null && useg !== undefined && isFinite(Number(useg))) ? (fmtInt(useg) + ' m³') : '—';
            document.getElementById('bn-rate').textContent = fmt2(data.rate_per_m3);
            document.getElementById('bn-bill-amount').textContent = fmt2(Number(data.bill_amount || 0));

            // Recompute breakdown to match Issue Bill page
            var base  = Number(data.bill_amount || 0);
            var frPct = Number((data.franchise_percent != null) ? data.franchise_percent : 0.02);
            var frVal = +(base * frPct).toFixed(2);
            var arr = Number(data.arrears || 0);
            var oth = Number(data.others || 0);
            var total = +(base + frVal + arr + oth).toFixed(2);
            var penPct = Number(data.penalty_percent || 0);
            var after = +(total * (1 + penPct)).toFixed(2);

            document.getElementById('bn-franchise').textContent = fmt2(frVal);
            document.getElementById('bn-arrears').textContent = fmt2(arr);
            document.getElementById('bn-others').textContent = fmt2(oth);
            document.getElementById('bn-total').textContent = fmt2(total);
            document.getElementById('bn-penalty-pct').textContent = (penPct * 100).toFixed(2).replace(/\.00$/,'');
            document.getElementById('bn-after').textContent = fmt2(after);

            document.getElementById('bn-reader-date').textContent = data.meter_reader_date || '—';
            document.getElementById('bn-issued').textContent = data.issued_date || '—';

            var dueEl = document.getElementById('bn-due');
            if (dueEl) {
                while (dueEl.firstChild) dueEl.removeChild(dueEl.firstChild);
                var dueText = document.createTextNode(data.due_date || '—');
                dueEl.classList.remove('warn','attn');
                dueEl.appendChild(dueText);

                if (data.is_overdue) {
                    dueEl.classList.add('warn');
                    var chip = document.createElement('span');
                    chip.className = 'chip chip--overdue';
                    chip.textContent = 'Overdue';
                    chip.style.marginLeft = '8px';
                    dueEl.appendChild(chip);
                } else if (data.is_due_today) {
                    dueEl.classList.add('attn');
                    var chip = document.createElement('span');
                    chip.className = 'chip chip--today';
                    chip.textContent = 'Due Today';
                    chip.style.marginLeft = '8px';
                    dueEl.appendChild(chip);
                }
            }

            var statusEl = document.getElementById('bn-status');
            if (statusEl) {
                statusEl.textContent = data.status || '—';
                statusEl.classList.remove('warn','attn');
                if (data.is_overdue) {
                    statusEl.classList.add('warn');
                } else if (data.is_due_today) {
                    statusEl.classList.add('attn');
                }
            }

            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'bill-details' }));
        }catch(e){}
    }
    function closeBillDetails(){
        window.dispatchEvent(new CustomEvent('close-modal', { detail: 'bill-details' }));
    }
    function printBillNotice(){
        try{
            var src = document.getElementById('billNotice');
            if(!src) return;
            var styleEl = document.getElementById('bnStyles');
            var css = styleEl ? (styleEl.textContent || styleEl.innerText || '') : '';
            var html = `
                <html>
                    <head>
                        <meta charset="utf-8">
                        <title>Billing Notice</title>
                        <style>
                            ${css}
                            body { background:#fff; }
                            .bn-actions { display:none !important; }
                            @page { margin: 14mm; }
                        </style>
                    </head>
                    <body>${src.outerHTML}</body>
                </html>
            `;
            var w = window.open('', '_blank', 'noopener,noreferrer');
            if(!w) return;
            w.document.open(); w.document.write(html); w.document.close(); w.focus();
            setTimeout(() => { try { w.print(); } catch(e) {} }, 100);
        }catch(e){}
    }
</script>
@endsection
