@extends('layouts.admin')

@section('content')
@push('scripts')
<script>
    // Check for payment success message
    document.addEventListener('DOMContentLoaded', function() {
        const paymentSuccess = sessionStorage.getItem('paymentSuccess');
        const paymentMessage = sessionStorage.getItem('paymentMessage');
        if (paymentSuccess === 'true') {
            sessionStorage.removeItem('paymentSuccess');
            sessionStorage.removeItem('paymentMessage');
            
            // Show success message
            const messageDiv = document.createElement('div');
            messageDiv.style.cssText = 'position:fixed;top:1rem;right:1rem;padding:1rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:0.375rem;color:#15803d;max-width:24rem;z-index:50;';
            messageDiv.textContent = paymentMessage;
            document.body.appendChild(messageDiv);
            setTimeout(() => messageDiv.remove(), 5000);
        }
    });
</script>
@endpush
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Bills Archive</h1>
        <div style="display:flex;gap:8px;align-items:center;">
            @can('manage-consumers')
            <a href="{{ route('bills.select_consumer') }}" class="btn btn-primary btn-sm">Issue Bill</a>
            @endcan
            <a href="{{ route('records.index') }}" style="color:#6b7280;text-decoration:none;">← Back to Records</a>
        </div>
    </div>

    @if(isset($debugInfo))
    <div style="background:#f0f9ff;border:1px solid #0ea5e9;border-radius:8px;padding:12px;margin-bottom:16px;">
        <h3 style="margin:0 0 8px 0;font-size:14px;font-weight:600;color:#0c4a6e;">Billing Debug Information</h3>
        <div style="font-size:12px;color:#0c4a6e;">
            <strong>Total Bills:</strong> {{ $debugInfo['total_bills'] }} |
            <strong>Calculation Method:</strong> Pure usage-based (no minimum charge override) |
            <strong>Rates:</strong> Residential: ₱{{ number_format(config('billing.rates.residential', 0), 2) }}/m³,
            Commercial: ₱{{ number_format(config('billing.rates.commercial', 0), 2) }}/m³ |
            <strong>Tax:</strong> {{ number_format(config('billing.franchise_tax', 0) * 100, 1) }}%
        </div>
    </div>
    @endif

    <form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Consumer name or billing month (YYYY-MM)..." class="input">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Status</label>
                <select name="status" class="select">
                    <option value="">All Status</option>
                    <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="unpaid" {{ request('status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="partial" {{ request('status') == 'partial' ? 'selected' : '' }}>Partial</option>
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="{{ route('records.bills') }}" class="btn btn-ghost">Clear</a>
            <a href="{{ route('records.bills', array_merge(request()->query(), ['export' => '1'])) }}" class="btn btn-success">Export CSV</a>
        </div>
    </form>

    <div class="card">
        <table class="table bl-table">
            <thead>
                <tr>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">ID</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Consumer</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Tag Number</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Billing Month</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Amount</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Amount Paid</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Due Date</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Created</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bills as $bill)
                    @php
                        $consumerType = strtolower($bill->consumer->type ?? 'residential');
                        $billingCfg = config('billing') ?? [];

                        $rate = (float) (data_get($billingCfg, "rates.$consumerType") ?? data_get($billingCfg, 'rates.residential') ?? 0);
                        $minC = (float) (data_get($billingCfg, "min_charge.$consumerType") ?? data_get($billingCfg, 'min_charge.residential') ?? 0);
                        $frRate = (float) (data_get($billingCfg, 'franchise_tax') ?? 0.02);
                        $penaltyPct = (float) (data_get($billingCfg, "penalties.$consumerType") ?? 0);

                        // Stored breakdown (may be null for older rows)
                        $prevR = is_null($bill->previous_reading) ? null : (float) $bill->previous_reading;
                        $presR = is_null($bill->present_reading) ? null : (float) $bill->present_reading;
                        $usageStored = is_null($bill->usage_m3) ? null : (float) $bill->usage_m3;

                        // Others as stored (or 0)
                        $others  = (float) ($bill->others ?? 0);

                        // Arrears fallback for older rows: if not stored, sum prior unpaid/partial balances
                        if (isset($bill->arrears)) {
                            $arrears = (float) $bill->arrears;
                        } else {
                            $priorBills = \App\Models\Bill::where('consumer_id', $bill->consumer_id)
                                ->whereDate('billing_month', '<', optional($bill->billing_month)->toDateString())
                                ->whereIn('status', ['unpaid','partial'])
                                ->get(['total_due','amount','amount_paid']);
                            $arrears = (float) $priorBills->sum(function ($b) {
                                $base = (float) (($b->total_due ?? $b->amount) ?? 0);
                                $paid = (float) ($b->amount_paid ?? 0);
                                return max($base - $paid, 0);
                            });
                        }
                        $totalStored = isset($bill->total_due) ? (float) $bill->total_due : (isset($bill->amount) ? (float) $bill->amount : null);
                        $frTaxStored = isset($bill->franchise_tax) ? (float) $bill->franchise_tax : null;

                        // Usage if we have readings; otherwise null
                        $usage = !is_null($usageStored)
                            ? $usageStored
                            : ((!is_null($presR) && !is_null($prevR)) ? max(0, $presR - $prevR) : null);

                        // Calculate bill based on actual usage (NO minimum charge override)
                        // 1) If usage known -> usage * rate (even if 0, result is 0)
                        // 2) Else if total stored known -> backsolve base from totals and franchise rate
                        // 3) Else fallback to 0 (no minimum charge)
                        if (!is_null($usage)) {
                            $billBase = round($usage * $rate, 2); // Always usage * rate, no minimum override
                        } elseif (!is_null($totalStored)) {
                            if (!is_null($frTaxStored)) {
                                $billBase = max(0, round($totalStored - $arrears - $others - $frTaxStored, 2));
                            } else {
                                $billBase = max(0, round(($totalStored - $arrears - $others) / (1 + $frRate), 2));
                            }
                        } else {
                            $billBase = 0; // No minimum charge fallback
                        }

                        // Franchise tax: prefer stored, else compute off derived base
                        $frTax = !is_null($frTaxStored) ? (float) $frTaxStored : round($billBase * $frRate, 2);

                        // Total due (before penalty): prefer stored; else compute
                        $displayTotal = !is_null($totalStored) ? (float) $totalStored : round($billBase + $frTax + $arrears + $others, 2);

                        // After due: prefer stored column; else compute using current penalty config
                        $afterDueStored = isset($bill->amount_after_due_date) ? (float) $bill->amount_after_due_date : null;
                        $afterDueDisplay = !is_null($afterDueStored)
                            ? $afterDueStored
                            : ($displayTotal > 0 && $penaltyPct > 0 ? round($displayTotal * (1 + $penaltyPct), 2) : $displayTotal);

                        // Derivations for modal fallback values (when some columns are missing on older rows)
                        // 1) Usage: if not stored and base > min charge, derive from base/rate; else 0
                        $usageDerived = !is_null($usage)
                            ? (float) $usage
                            : (($rate > 0 && $billBase > ($minC + 0.005)) ? round($billBase / $rate, 3) : 0.0);

                        // 2) Previous reading: if not stored, pull latest validated meter reading as a reasonable prior
                        $prevFromMr = null;
                        if (is_null($prevR) && $bill->water_meter_id) {
                            $prevFromMr = (float) (\App\Models\MeterReading::where('water_meter_id', $bill->water_meter_id)
                                ->where('status', 'validated')
                                ->orderByDesc('reading_date')->orderByDesc('id')
                                ->value('reading_value') ?? 0);
                        }
                        $prevForPayload = !is_null($prevR) ? (float) $prevR : $prevFromMr;

                        // 3) Present reading: if not stored, derive = previous + usage (when previous is available)
                        $presentForPayload = !is_null($presR)
                            ? (float) $presR
                            : (!is_null($prevForPayload) ? round($prevForPayload + (float) $usageDerived, 3) : null);
                    @endphp
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $bill->id }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $bill->consumer?->name ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $bill->waterMeter?->tag_number ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $bill->billing_month?->format('M Y') ?? '—' }}</td>
                        <td class="num" style="padding:12px;font-size:14px;color:#374151;">₱{{ number_format($displayTotal, 2) }}</td>
                        <td class="num" style="padding:12px;font-size:14px;color:#374151;">₱{{ number_format($bill->amount_paid ?? 0, 2) }}</td>
                        <td style="padding:12px;">
                            @php $st = strtolower($bill->status ?? 'unpaid'); @endphp
                            <span class="badge {{ $st === 'paid' ? 'badge-success' : ($st === 'partial' ? 'badge-warning' : 'badge-warning') }}">{{ ucfirst($st) }}</span>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            @php
                                $dueDate = $bill->due_date ? \Illuminate\Support\Carbon::parse($bill->due_date) : null;
                                $today = \Illuminate\Support\Carbon::today();
                                $isUnpaidish = in_array(strtolower($bill->status ?? ''), ['unpaid','partial'], true);
                                $isDueOrOverdue = $isUnpaidish && $dueDate && $dueDate->lte($today);
                                $isDueToday = $isDueOrOverdue && $dueDate && $dueDate->isSameDay($today);
                            @endphp
                            <div class="{{ $isDueOrOverdue ? 'due-date--warn' : '' }}">
                                {{ $bill->due_date ? $dueDate->toFormattedDateString() : '—' }}
                                @if($isDueOrOverdue)
                                    <span class="chip {{ $isDueToday ? 'chip--today' : 'chip--overdue' }}">{{ $isDueToday ? 'Due Today' : 'Overdue' }}</span>
                                @endif
                            </div>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            <div>{{ $bill->created_at?->format('M d,') ?? '—' }}</div>
                            <div class="sub">{{ $bill->created_at?->format('Y') ?? '' }}</div>
                        </td>
                        <td style="padding:12px;">
                            <button type="button" class="btn btn-sm btn-ghost" onclick="openBillDetails('{{ $bill->id }}')">Details</button>
                            @php
                                $seq = 'SEQ-'.str_pad((string)($bill->id ?? ''), 6, '0', STR_PAD_LEFT);
                                $bm = optional($bill->billing_month)->format('F Y');
                                $issuedStr = optional($bill->created_at)->format('M d, Y');
                                $dueStr = optional($bill->due_date)->format('M d, Y');
                                $readerStr = optional($bill->meter_reader_date)->format('M d, Y');
                                $payload = [
                                    'id' => (int)($bill->id ?? 0),
                                    'sequence' => $seq,
                                    'consumer_name' => (string)($bill->consumer->name ?? ''),
                                    'consumer_address' => (string)($bill->consumer->address ?? ''),
                                    'consumer_type' => $consumerType,
                                    'account_number' => (string)($bill->consumer->account_number ?? ''),
                                    'tag_number' => (string)(optional($bill->waterMeter)->tag_number ?? ''),
                                    'meter_number' => (string)(optional($bill->waterMeter)->serial_number ?? ''),
                                    'billing_month' => $bm,
                                    'issued_date' => $issuedStr,
                                    'due_date' => $dueStr,
                                    'status' => ucfirst($bill->status ?? 'Unknown'),
                                    'previous_reading' => is_null($bill->previous_reading) ? ($prevForPayload ?? null) : (float) $bill->previous_reading,
                                    'present_reading'  => is_null($bill->present_reading)  ? ($presentForPayload ?? null) : (float) $bill->present_reading,
                                    'usage_m3'         => (float) $usageDerived,
                                    'rate_per_m3' => (float)$rate,
                                    'bill_amount' => (float)$billBase, // base before franchise tax (derived)
                                    'franchise_tax' => (float)$frTax,
                                    'franchise_percent' => (float)$frRate,
                                    'arrears' => (float)$arrears,
                                    'others' => (float)$others,
                                    'total_due' => (float)$displayTotal, // before penalty
                                    'penalty_percent' => (float)$penaltyPct,
                                    'after_due' => (float)$afterDueDisplay,
                                    'meter_reader_date' => $readerStr,
                                ];
                            @endphp
                            <script type="application/json" id="bill-json-{{ $bill->id }}">
                                {!! json_encode($payload) !!}
                            </script>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="padding:24px;text-align:center;color:#6b7280;">No bills found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;">
        {{ $bills->appends(request()->query())->links() }}
    </div>

    {{-- Billing Details Modal --}}
    <x-modal name="bill-details" :show="false" maxWidth="2xl">
        <div id="billNotice" class="bn-wrapper bn-panel">
            <div class="bn-head">
                <div>
                    <div class="bn-title">Billing Notice</div>
                    <div id="bn-billing-month" class="bn-sub"></div>
                </div>
                <div class="bn-actions">
                    <button type="button" class="bn-close" aria-label="Close" title="Close" onclick="closeBillDetails()">×</button>
                    <button type="button" class="btn btn-sm" onclick="printBillNotice()">Print / Save PDF</button>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="closeBillDetails()">Close</button>
                </div>
            </div>


            <div class="card">
                <div class="card-body bn-grid-2 bn-kv">
                    <div><span class="k">Consumer</span><span id="bn-consumer" class="v"></span></div>
                    <div><span class="k">Account No.</span><span id="bn-account" class="v"></span></div>
                    <div><span class="k">Address</span><span id="bn-address" class="v"></span></div>
                    <div><span class="k">Tag No.</span><span id="bn-tag" class="v"></span></div>
                    <div><span class="k">Meter No.</span><span id="bn-meter" class="v"></span></div>
                    <div><span class="k">Sequence</span><span id="bn-seq" class="v"></span></div>
                </div>
            </div>

            <div class="card">
                <div class="card-body bn-grid-3 bn-kv">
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
                    <div><span class="k">Amount After Due Date</span><span class="v">₱<span id="bn-after"></span></span></div>
                </div>
            </div>

            <div class="card">
                <div class="card-body bn-grid-2 bn-kv">
                    <div><span class="k">Meter Reader Date</span><span id="bn-reader-date" class="v"></span></div>
                    <div><span class="k">Issued Date</span><span id="bn-issued" class="v"></span></div>
                    <div><span class="k">Due Date</span><span id="bn-due" class="v"></span></div>
                    <div><span class="k">Status</span><span id="bn-status" class="bn-badge bn-badge--warning"></span></div>
                </div>
            </div>
        </div>
    </x-modal>

    <style id="bnStyles">
/* Billing Notice styles (screen + print) */
.bn-wrapper { font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial; color:#111827; }
.bn-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
.bn-title { font-size:20px; font-weight:700; }
.bn-sub { font-size:13px; color:#6b7280; margin-top:2px; }

/* Modal polish */
.bn-panel { border:1px solid #e5e7eb; border-radius:16px; background:#fff; padding:16px; box-shadow: 0 10px 24px rgba(17,24,39,.08), 0 2px 4px rgba(17,24,39,.06); }
.bn-actions { display:flex; align-items:center; gap:8px; }
.bn-actions .btn { background:#f3f4f6; color:#111827; border:1px solid #e5e7eb; border-radius:8px; padding:6px 10px; font-size:13px; }
.bn-actions .btn:hover { background:#eef2ff; }
.bn-close { width:32px; height:32px; border-radius:999px; border:1px solid #e5e7eb; background:#fff; color:#6b7280; display:inline-flex; align-items:center; justify-content:center; line-height:1; cursor:pointer; box-shadow: 0 1px 2px rgba(0,0,0,.06); font-size:18px; }
.bn-close:hover { background:#f3f4f6; color:#111827; }

/* Card + grids */
.card{ border:1px solid #e5e7eb; border-radius:12px; background:#fff; }
.card + .card { margin-top:12px; }
.card-body{ padding:12px; }
.bn-grid-2{ display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:10px; }
.bn-grid-3{ display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px; }

/* Key-values */
.bn-kv .k{ color:#6b7280; display:block; font-size:13px; }
.bn-kv .v{ color:#111827; font-weight:600; }

/* Totals emphasis */
#bn-total { font-weight:700; }
#bn-after { font-weight:800; color:#b91c1c; }

/* Status chips (modal) */
.bn-badge{ font-size:12px; padding:3px 10px; border-radius:999px; display:inline-block; border:1px solid transparent; }
.bn-badge--success{ background:#ecfdf5; color:#065f46; border-color:#a7f3d0; }
.bn-badge--warning{ background:#fff7ed; color:#92400e; border-color:#fed7aa; }
.bn-badge--danger{ background:#fee2e2; color:#991b1b; border-color:#fecaca; }

/* Bills table presentation */
.bl-table th, .bl-table td { vertical-align: middle; }
.bl-table .num { text-align: left; white-space: nowrap; }
.bl-table .sub { color:#6b7280; font-size:12px; line-height:1.2; white-space:nowrap; }
.bl-table tbody tr:hover { background:#f9fafb; }

/* Due date highlights (Bills page) */
.due-date--warn { color:#991b1b; font-weight:700; }
.chip { font-size:11px; padding:1px 6px; border-radius:999px; border:1px solid transparent; margin-left:6px; }
.chip--today { background:#fef3c7; color:#92400e; border-color:#fde68a; }
.chip--overdue { background:#fee2e2; color:#991b1b; border-color:#fecaca; }

@media print {
  body { background:#fff; margin:0; }
  .bn-actions { display:none !important; }
  .modal, .backdrop { display:none !important; }
  .bn-wrapper { padding:0; }
  .card{ page-break-inside: avoid; }
  @page { margin: 14mm; }
}
</style>
<script id="billingConfData" type="application/json">@json(config('billing'))</script>
    <script>
        function openBillDetails(id){
            try{
                const el = document.getElementById('bill-json-' + id);
                if(!el){ return; }
                const data = JSON.parse(el.textContent || '{}');

                const fmt2  = (n) => Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const fmt3  = (n) => Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
                const fmtInt = (n) => String(Math.floor(Number(n || 0)));
                const pct   = (n) => (Number(n||0)*100).toLocaleString('en-PH', { minimumFractionDigits: 1, maximumFractionDigits: 2 });

                document.getElementById('bn-billing-month').textContent = data.billing_month || '';
                document.getElementById('bn-consumer').textContent = data.consumer_name || '—';
                document.getElementById('bn-account').textContent = data.account_number || '—';
                document.getElementById('bn-address').textContent = data.consumer_address || '—';
                document.getElementById('bn-tag').textContent = data.tag_number || '—';
                document.getElementById('bn-meter').textContent = data.meter_number || '—';
                document.getElementById('bn-seq').textContent = data.sequence || '—';

                // Initial placeholders to avoid blanks while computing (always visible)
                document.getElementById('bn-prev').textContent        = fmtInt(0) + ' m³';
                document.getElementById('bn-present').textContent     = fmtInt(0) + ' m³';
                document.getElementById('bn-usage').textContent       = fmtInt(0) + ' m³';
                document.getElementById('bn-rate').textContent        = fmt2(0);
                document.getElementById('bn-bill-amount').textContent = fmt2(0);
                document.getElementById('bn-franchise').textContent   = fmt2(0);
                document.getElementById('bn-arrears').textContent     = fmt2(Number(data.arrears || 0));
                document.getElementById('bn-others').textContent      = fmt2(Number(data.others || 0));
                document.getElementById('bn-total').textContent       = fmt2(Number(data.total_due || 0));
                document.getElementById('bn-penalty-pct').textContent = (Number(data.penalty_percent || 0) * 100).toFixed(2).replace(/\.00$/,'');
                document.getElementById('bn-after').textContent       = fmt2(Number(data.after_due || 0));

                // Readings and billing config (derive when missing)
                var cfg = {};
                try {
                    var cfgEl = document.getElementById('billingConfData');
                    if (cfgEl) { cfg = JSON.parse(cfgEl.textContent || '{}'); }
                } catch(e){}
                var cType = String((data.consumer_type || 'residential')).toLowerCase();
                var rateCfg = (cfg.rates && (cfg.rates[cType] != null ? cfg.rates[cType] : cfg.rates.residential)) || null;
                var minCCfg = (cfg.min_charge && (cfg.min_charge[cType] != null ? cfg.min_charge[cType] : cfg.min_charge.residential)) || null;

                // Readings (whole numbers)
                var prev = (data.previous_reading !== null && data.previous_reading !== undefined) ? Math.floor(Number(data.previous_reading)) : null;
                var pres = (data.present_reading  !== null && data.present_reading  !== undefined) ? Math.floor(Number(data.present_reading))  : null;
                var usegFromData = (data.usage_m3 !== null && data.usage_m3 !== undefined) ? Math.max(0, Math.floor(Number(data.usage_m3))) : null;

                // Rate/min charge from config or provided
                var rate = Number((rateCfg != null) ? rateCfg : (data.rate_per_m3 || 0));
                var minC = Number((minCCfg != null) ? minCCfg : 0);

                // Usage computation:
                // - If both readings exist: usage = max(0, present - previous)
                // - Else if usage provided: use it
                // - Else (first baseline or unknown): usage = 0
                var useg = 0;
                if (pres !== null && prev !== null) {
                    useg = Math.max(0, Math.floor(Number(pres) - Number(prev)));
                } else if (usegFromData !== null) {
                    useg = Math.max(0, Math.floor(Number(usegFromData)));
                } else {
                    useg = 0; // baseline
                }

                // Bill Amount (base) = usage * rate (pure consumption-based, no minimum override)
                var base = (useg >= 0 && rate > 0) ? +(useg * rate).toFixed(2) : 0;

                // Franchise tax strictly 2% (or provided franchise_percent) of base
                var frPct = Number((data.franchise_percent != null) ? data.franchise_percent : 0.02);
                var frVal = +(base * frPct).toFixed(2);

                // Arrears and Others as provided (no back-calculation)
                var arr = Number(data.arrears);
                if (!isFinite(arr)) arr = 0;
                var oth = Number(data.others || 0);

                // Total Due (before penalty) = base + fr + arrears + others
                var total = +(base + frVal + arr + oth).toFixed(2);

                // Penalty after due = total * penalty_percent
                var penPct = Number(data.penalty_percent || 0);
                var after = +(total * (1 + penPct)).toFixed(2);

                // Render
                document.getElementById('bn-prev').textContent    = fmtInt(isFinite(Number(prev)) ? Math.floor(Number(prev)) : 0) + ' m³';
                document.getElementById('bn-present').textContent = fmtInt(isFinite(Number(pres)) ? Math.floor(Number(pres)) : 0) + ' m³';
                document.getElementById('bn-usage').textContent   = fmtInt(isFinite(Number(useg)) ? Math.floor(Number(useg)) : 0) + ' m³';
                document.getElementById('bn-rate').textContent = fmt2(rate);
                document.getElementById('bn-bill-amount').textContent = fmt2(base);

                document.getElementById('bn-franchise').textContent = fmt2(frVal);
                document.getElementById('bn-arrears').textContent   = fmt2(arr);
                document.getElementById('bn-others').textContent    = fmt2(oth);
                document.getElementById('bn-total').textContent     = fmt2(total);
                document.getElementById('bn-penalty-pct').textContent = (penPct * 100).toFixed(2).replace(/\.00$/,'');
                document.getElementById('bn-after').textContent     = fmt2(after);

                document.getElementById('bn-reader-date').textContent = data.meter_reader_date || '—';
                document.getElementById('bn-issued').textContent = data.issued_date || '—';
                document.getElementById('bn-due').textContent = data.due_date || '—';
                (function(){
                    var el = document.getElementById('bn-status');
                    if (el){
                        var s = String((data.status || 'Unpaid')).toLowerCase();
                        el.textContent = data.status || '—';
                        el.className = 'bn-badge ' + (s === 'paid' ? 'bn-badge--success' : (s === 'partial' ? 'bn-badge--warning' : 'bn-badge--warning'));
                    }
                })();

                (function(){
                    var dbg = document.getElementById('bn-adm-debug');
                    if (dbg){
                        try { dbg.style.display = 'block'; dbg.textContent = JSON.stringify(debugInfo, null, 2); } catch(e){}
                    }
                })();

                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'bill-details' }));
            }catch(e){}
        }
        function closeBillDetails(){
            window.dispatchEvent(new CustomEvent('close-modal', { detail: 'bill-details' }));
        }
        function printBillNotice(){
            try{
                const src = document.getElementById('billNotice');
                if(!src) return;
                const styleEl = document.getElementById('bnStyles');
                const css = styleEl ? (styleEl.textContent || styleEl.innerText || '') : '';
                const html = `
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
                const w = window.open('', '_blank', 'noopener,noreferrer');
                if(!w) return;
                w.document.open();
                w.document.write(html);
                w.document.close();
                w.focus();
                // Give the browser a moment to render before printing
                setTimeout(() => { try { w.print(); } catch(e) {} }, 100);
            }catch(e){}
        }
    </script>
@endsection
