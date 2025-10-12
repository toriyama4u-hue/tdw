@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:700;color:#111827;">Issue Bill</h1>
            <div style="margin-top:4px;font-size:13px;color:#6b7280;">Create a bill for <strong style="color:#111827;">{{ $consumer->name }}</strong></div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <a href="{{ route('bills.select_consumer') }}" style="color:#6b7280;text-decoration:none;">← Select another consumer</a>
            <a href="{{ route('records.bills') }}" style="color:#6b7280;text-decoration:none;">← Back to Bills</a>
        </div>
    </div>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;margin-bottom:16px;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e5e7eb;background:#f9fafb;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:44px;height:44px;border-radius:999px;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;">
                    {{ strtoupper(substr($consumer->name, 0, 1)) }}
                </div>
                <div>
                    <div style="font-weight:700;color:#111827;font-size:16px;">{{ $consumer->name }}</div>
                    <div style="font-size:12px;color:#6b7280;">Account: {{ $consumer->account_number ?? '—' }} · Current Tag: {{ $consumer->current_tag_number ?? '—' }}</div>
                </div>
            </div>
            <span class="status-badge {{ ($consumer->status ?? 'inactive') === 'active' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($consumer->status ?? 'inactive') }}</span>
        </div>
        <form method="POST" action="{{ route('bills.store') }}" style="padding:18px 20px;">
            @csrf
            <input type="hidden" name="consumer_id" value="{{ $consumer->id }}" />

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                <div>
                    <label class="form-label">Water Meter (Tag Number)</label>
                    <select id="water_meter_id" name="water_meter_id" class="select {{ $errors->has('water_meter_id') ? 'invalid' : '' }}" required>
                        @foreach ($meters as $m)
                            <option value="{{ $m->id }}" @selected(old('water_meter_id', $defaultMeterId) == $m->id)>
                                {{ $m->tag_number }} — SN: {{ $m->serial_number }}
                            </option>
                        @endforeach
                    </select>
                    @error('water_meter_id') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label">Billing Month</label>
                    <input type="month" id="billing_month" name="billing_month" value="{{ old('billing_month', $defaultBillingMonth) }}" class="input {{ $errors->has('billing_month') ? 'invalid' : '' }}" required />
                    <div class="help">Stored as the first day of the selected month.</div>
                    @error('billing_month') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label">Present Reading (preview only)</label>
                    <input type="text" inputmode="numeric" pattern="[0-9]*" id="present_reading" name="present_reading" value="{{ old('present_reading') }}" class="input {{ $errors->has('present_reading') ? 'invalid' : '' }}" placeholder="0" />
                    @error('present_reading') <div class="error">{{ $message }}</div> @enderror
                    <div class="help" style="margin-top:4px;">
                        For issuance, the system will use the latest Approved meter reading within the selected month. If none exists, issuing will be blocked.
                        <a href="{{ route('readings.manual.create', ['consumer' => $consumer->id]) }}" style="color:#4f46e5;text-decoration:none;">Add Reading</a>
                    </div>
                </div>

                <div>
                    <label class="form-label">Due Date</label>
                    <input type="date" id="due_date" name="due_date" value="{{ old('due_date', $defaultDueDate) }}" class="input {{ $errors->has('due_date') ? 'invalid' : '' }}" />
                    <div class="help">Default is end-of-month + 15 days. You may change it.</div>
                    @error('due_date') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label">Arrears</label>
                    <input type="number" step="0.01" min="0" id="arrears" name="arrears" value="{{ old('arrears', isset($defaultArrears) ? number_format((float)$defaultArrears, 2, '.', '') : '0.00') }}" class="input {{ $errors->has('arrears') ? 'invalid' : '' }}" />
                    @error('arrears') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label">Others</label>
                    <input type="number" step="0.01" min="0" id="others" name="others" value="{{ old('others', '0.00') }}" class="input {{ $errors->has('others') ? 'invalid' : '' }}" />
                    @error('others') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label">Meter Reader Date</label>
                    <input type="date" id="meter_reader_date" name="meter_reader_date" value="{{ old('meter_reader_date') }}" class="input {{ $errors->has('meter_reader_date') ? 'invalid' : '' }}" />
                    @error('meter_reader_date') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="card" style="margin-top:16px;">
                <div class="card-header">Billing</div>
                <div class="card-body">
                    <div class="grid grid-2" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Previous Reading</div>
                            <div id="prevReadingDisplay" class="help" style="font-size:14px;color:#111827;">0 m³</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Present Reading</div>
                            <div id="presentReadingDisplay" class="help" style="font-size:14px;color:#111827;">0 m³</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Usage (m³)</div>
                            <div id="usageDisplay" class="help" style="font-size:14px;color:#111827;">0 m³</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Rate (₱/m³)</div>
                            <div id="rateDisplay" class="help" style="font-size:14px;color:#111827;">0.00</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Bill Amount</div>
                            <div id="billAmountDisplay" class="help" style="font-size:14px;color:#111827;">₱0.00</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Franchise Tax (2%)</div>
                            <div id="franchiseTaxDisplay" class="help" style="font-size:14px;color:#111827;">₱0.00</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Arrears</div>
                            <div id="arrearsDisplay" class="help" style="font-size:14px;color:#111827;">₱0.00</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Others</div>
                            <div id="othersDisplay" class="help" style="font-size:14px;color:#111827;">₱0.00</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Total Due</div>
                            <div id="totalDueDisplay" class="help" style="font-size:16px;color:#111827;font-weight:700;">₱0.00</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Amount After Due Date</div>
                            <div id="afterDueDisplay" class="help" style="font-size:16px;color:#111827;font-weight:700;">₱0.00</div>
                        </div>
                    </div>
                    <div class="help" style="margin-top:8px;">Consumer Type: <strong style="color:#111827;">{{ ucfirst($consumer->type ?? 'residential') }}</strong></div>
                </div>
            </div>

            <div style="display:flex;gap:8px;margin-top:16px;">
                <button type="submit" class="btn btn-primary">Issue Bill</button>
                <a href="{{ route('records.bills') }}" class="btn">Cancel</a>
            </div>
        </form>
<!-- Bill Notice (Admin) -->
<x-modal name="bill-notice-admin" :show="false" maxWidth="2xl">
    <div id="bnAdmin" class="bn-wrapper">
        <div class="bn-head">
            <div>
                <div class="bn-title">Billing Notice</div>
                <div id="bnAdm-billing-month" class="bn-sub"></div>
            </div>
            <div class="bn-actions">
                <button type="button" class="btn" onclick="printAdminBillNotice()">Print / Save PDF</button>
                <button type="button" class="btn btn-secondary" onclick="window.dispatchEvent(new CustomEvent('close-modal',{detail:'bill-notice-admin'}))">Close</button>
            </div>
        </div>

        <div class="card">
            <div class="card-body bn-grid-2 bn-kv">
                <div><span class="k">Consumer</span><span id="bnAdm-consumer" class="v"></span></div>
                <div><span class="k">Account No.</span><span id="bnAdm-account" class="v"></span></div>
                <div><span class="k">Address</span><span id="bnAdm-address" class="v"></span></div>
                <div><span class="k">Tag No.</span><span id="bnAdm-tag" class="v"></span></div>
                <div><span class="k">Meter No.</span><span id="bnAdm-meter" class="v"></span></div>
                <div><span class="k">Sequence</span><span id="bnAdm-seq" class="v">TBA</span></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body bn-grid-3 bn-kv bn-breakdown">
                <div><span class="k">Previous Reading (m³)</span><span id="bnAdm-prev" class="v"></span></div>
                <div><span class="k">Present Reading (m³)</span><span id="bnAdm-present" class="v"></span></div>
                <div><span class="k">Usage (m³)</span><span id="bnAdm-usage" class="v"></span></div>

                <div><span class="k">Rate per m³</span><span class="v">₱<span id="bnAdm-rate"></span></span></div>
                <div><span class="k">Bill Amount</span><span class="v">₱<span id="bnAdm-bill"></span></span></div>
                <div><span class="k">Franchise Tax (2%)</span><span class="v">₱<span id="bnAdm-fr"></span></span></div>

                <div><span class="k">Arrears</span><span class="v">₱<span id="bnAdm-arr"></span></span></div>
                <div><span class="k">Others</span><span class="v">₱<span id="bnAdm-oth"></span></span></div>
                <div><span class="k">Total Due (before penalty)</span><span class="v">₱<span id="bnAdm-total"></span></span></div>

                <div><span class="k">Penalty %</span><span class="v" id="bnAdm-pen"></span></div>
                <div class="span-2"><span class="k">Amount After Due Date</span><span class="v">₱<span id="bnAdm-after"></span></span></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body bn-grid-2 bn-kv">
                <div><span class="k">Due Date</span><span id="bnAdm-due" class="v"></span></div>
                <div><span class="k">Status</span><span id="bnAdm-status" class="v">Unpaid</span></div>
            </div>
        </div>
    </div>
</x-modal>

<style id="bnAdmStyles">
.bn-wrapper{ font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial; color:#111827; }
.bn-head{ display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #e5e7eb; }
.bn-title{ font-size:20px; font-weight:700; }
.bn-sub{ font-size:13px; color:#6b7280; margin-top:2px; }
.bn-actions .btn{ background:#f3f4f6; color:#111827; border:1px solid #e5e7eb; border-radius:8px; padding:6px 10px; font-size:13px; }
.bn-actions .btn:hover{ background:#eef2ff; }

.card{ border:1px solid #e5e7eb; border-radius:12px; background:#fff; }
.card + .card{ margin-top:12px; }
.card-body{ padding:12px; }

.bn-grid-2{ display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:10px; }
.bn-grid-3{ display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px; }
.bn-kv .k{ color:#6b7280; display:block; font-size:12px; text-transform:uppercase; letter-spacing:.04em; margin-bottom:2px; }
.bn-kv .v{ color:#111827; font-weight:600; }
.bn-breakdown > div{ padding:6px 4px; border-bottom:1px dashed #e5e7eb; }
.bn-breakdown .span-2{ grid-column: span 2; }

#bnAdm-total{ font-weight:700; }
#bnAdm-after{ font-weight:800; color:#b91c1c; }
</style>

<script>
function openAdminBillNotice(){
    // Helpers
    function parseJSON(id){ try{ const el=document.getElementById(id); return el? JSON.parse(el.textContent||'{}') : {}; }catch(e){ return {}; } }
    function setText(id,v){ const el=document.getElementById(id); if(el){ el.textContent = v; } }
    function setNum(id,n,d){ const el=document.getElementById(id); if(el){ el.textContent = Number(n||0).toLocaleString('en-PH',{minimumFractionDigits:d,maximumFractionDigits:d}); } }
    function fmtInt(n){ return String(Math.floor(Number(n || 0))); }

    const prevByMeter = parseJSON('prevByMeterData');
    const billing = parseJSON('billingConfigData');

    const metaEl = document.getElementById('consumerMeta');
    const consumerName = String((metaEl && metaEl.dataset.name) || '');
    const account      = String((metaEl && metaEl.dataset.account) || '');
    const address      = String((metaEl && metaEl.dataset.address) || '');
    const type         = String(((metaEl && metaEl.dataset.type) || 'residential').toLowerCase());

    const $meter   = document.getElementById('water_meter_id');
    const $present = document.getElementById('present_reading');
    const $arrears = document.getElementById('arrears');
    const $others  = document.getElementById('others');
    const $due     = document.getElementById('due_date');
    const $bm      = document.getElementById('billing_month');

    const meterId = String($meter.value || '');
    const optionText = ($meter.options[$meter.selectedIndex] || {}).text || '';
    let tag = '', meterNo = '';
    const parts = optionText.split('— SN:');
    if (parts.length >= 1) tag = parts[0].trim();
    if (parts.length >= 2) meterNo = parts[1].trim();

    const prevRaw = Number(prevByMeter[meterId] || 0);
    const prevInt = Math.floor(prevRaw);
    const rawVal = String($present.value || '').replace(/\D/g,'');
    if ($present.value !== rawVal) { $present.value = rawVal; }
    const present = rawVal === '' ? 0 : parseInt(rawVal,10);
    const arrears = Number($arrears.value || 0);
    const others  = Number($others.value || 0);

    const rates = billing.rates || {};
    const mins  = billing.min_charge || {};
    const pens  = billing.penalties || {};
    const rate  = Number(rates[type] ?? rates.residential ?? 0);
    const minC  = Number(mins[type] ?? mins.residential ?? 0);
    // Align fallback with global default (2%) to match Bills page modals
    const fr    = Number((billing && billing.franchise_tax != null) ? billing.franchise_tax : 0.02);
    const pen   = Number(pens[type] ?? pens.residential ?? 0);

    const usage = Math.max(0, present - prevInt);
    // Calculate bill with minimum charge: max(usage * rate, minimum charge)
    const calculated = Math.round(usage * rate * 100)/100;
    const bill  = Math.max(calculated, minC);
    const frTax = Math.round(bill * fr * 100)/100;
    const total = Math.round((bill + frTax + arrears + others) * 100)/100;
    const after = Math.round(total * (1 + pen) * 100)/100;

    // Header
    if ($bm && $bm.value) {
        try {
            setText('bnAdm-billing-month', new Date($bm.value + '-01').toLocaleString('en-US',{ month:'long', year:'numeric' }));
        } catch(e){ setText('bnAdm-billing-month', $bm.value); }
    } else {
        setText('bnAdm-billing-month', '');
    }

    // Account summary
    setText('bnAdm-consumer', consumerName || '—');
    setText('bnAdm-account', account || '—');
    setText('bnAdm-address', address || '—');
    setText('bnAdm-tag', tag || '—');
    setText('bnAdm-meter', meterNo || '—');
    setText('bnAdm-seq', 'TBA');

    // Breakdown
    setText('bnAdm-prev', fmtInt(prevInt) + ' m³');
    setText('bnAdm-present', fmtInt(present) + ' m³');
    setText('bnAdm-usage', fmtInt(usage) + ' m³');
    setNum('bnAdm-rate', rate, 2);
    setNum('bnAdm-bill', bill, 2);
    setNum('bnAdm-fr', frTax, 2);
    setNum('bnAdm-arr', arrears, 2);
    setNum('bnAdm-oth', others, 2);
    setNum('bnAdm-total', total, 2);
    setText('bnAdm-pen', (pen*100).toFixed(2).replace(/\.00$/,'') + '%');
    setNum('bnAdm-after', after, 2);

    // Dates & status
    setText('bnAdm-due', ($due && $due.value) ? $due.value : '—');
    setText('bnAdm-status', 'Unpaid');

    window.dispatchEvent(new CustomEvent('open-modal',{ detail: 'bill-notice-admin' }));
}

function printAdminBillNotice(){
    const src = document.getElementById('bnAdmin');
    if (!src) return;
    const css = (document.getElementById('bnAdmStyles')?.textContent || '') +
      ' body{background:#fff;} .bn-actions{display:none !important;} @page{margin:14mm;}';
    const html = '<html><head><meta charset="utf-8"><title>Billing Notice</title><style>'+css+'</style></head><body>'+src.outerHTML+'</body></html>';
    const w = window.open('', '_blank', 'noopener,noreferrer');
    if(!w) return;
    w.document.open(); w.document.write(html); w.document.close(); w.focus();
    setTimeout(()=>{ try{ w.print(); }catch(e){} }, 100);
}
</script>

        <script id="prevByMeterData" type="application/json">@json($prevByMeter ?? [])</script>
        <script id="billingConfigData" type="application/json">@json($billing ?? [])</script>
        <div id="consumerMeta"
             data-name="{{ $consumer->name }}"
             data-account="{{ $consumer->account_number }}"
             data-address="{{ $consumer->address }}"
             data-type="{{ strtolower($consumer->type ?? 'residential') }}"
             style="display:none;"></div>
        <script>
            (function(){
                function parseJSON(id){
                    var el = document.getElementById(id);
                    if (!el) return {};
                    try { return JSON.parse(el.textContent || '{}'); } catch(e){ return {}; }
                }
                const prevByMeter = parseJSON('prevByMeterData');
                const billing = parseJSON('billingConfigData');
                const consumerType = String("{{ strtolower($consumer->type ?? 'residential') }}");
                // Use only configured values; no hard-coded example fallbacks
                const rates = (billing && billing.rates) ? billing.rates : {};
                const mins = (billing && billing.min_charge) ? billing.min_charge : {};
                const penalties = (billing && billing.penalties) ? billing.penalties : {};
                const frRate = Number((billing && billing.franchise_tax != null) ? billing.franchise_tax : 0.02);

                const $meter = document.getElementById('water_meter_id');
                const $present = document.getElementById('present_reading');
                const $arrears = document.getElementById('arrears');
                const $others = document.getElementById('others');

                // Enforce integer-only typing for Present Reading (no ., e, +, - or ,)
                if ($present) {
                    // extra safety: ensure attributes hint numeric-only keyboards
                    try {
                        $present.setAttribute('inputmode','numeric');
                        $present.setAttribute('pattern','[0-9]*');
                    } catch(e){}
                    $present.addEventListener('keydown', function(e){
                        if (['.', '-', '+', 'e', 'E', ','].includes(e.key)) { e.preventDefault(); }
                    });
                    $present.addEventListener('paste', function(e){
                        try {
                            var t = (e.clipboardData || window.clipboardData).getData('text');
                            if (t && /\D/.test(t)) {
                                e.preventDefault();
                                var digits = t.replace(/\D/g,'');
                                // insert filtered digits
                                if (document.execCommand) {
                                    document.execCommand('insertText', false, digits);
                                } else {
                                    var start = $present.selectionStart, end = $present.selectionEnd;
                                    var val = String($present.value || '');
                                    $present.value = val.slice(0,start) + digits + val.slice(end);
                                }
                            }
                        } catch(_e){}
                    });
                    $present.addEventListener('input', function(){
                        const raw = String($present.value || '').replace(/\D/g,'');
                        if ($present.value !== raw) {
                            $present.value = raw;
                        }
                    });
                }

                const $prevOut = document.getElementById('prevReadingDisplay');
                const $presentOut = document.getElementById('presentReadingDisplay');
                const $usageOut = document.getElementById('usageDisplay');
                const $rateOut = document.getElementById('rateDisplay');
                const $billOut = document.getElementById('billAmountDisplay');
                const $frOut = document.getElementById('franchiseTaxDisplay');
                const $arrOut = document.getElementById('arrearsDisplay');
                const $othOut = document.getElementById('othersDisplay');
                const $totOut = document.getElementById('totalDueDisplay');
                const $aftOut = document.getElementById('afterDueDisplay');

                function num(v, d=2){
                    const n = Number(v || 0);
                    return n.toLocaleString('en-PH', { minimumFractionDigits: d, maximumFractionDigits: d });
                }
                function fmtInt(v){
                    return String(Math.floor(Number(v || 0)));
                }
                function recalc(){
                    const mid = String($meter.value || '');
                    const prevRaw = Number(prevByMeter[mid] || 0);
                    const prevInt = Math.floor(prevRaw);
                    const raw = String($present.value ?? '').replace(/\D/g,'');
                    if ($present.value !== raw) { $present.value = raw; }
                    const hasPresent = raw !== '';
                    const rate = Number(rates[consumerType] ?? rates.residential ?? 0);
                    const minC = Number(mins[consumerType] ?? mins.residential ?? 0);
                    const penaltyRate = Number(penalties[consumerType] ?? penalties.residential ?? 0);
                    const r2 = (x) => Math.round(Number(x || 0) * 100) / 100;

                    let present = hasPresent ? parseInt(raw, 10) : NaN;
                    let usage = 0, bill = 0, ft = 0;

                    // Only compute bill when a valid present reading is entered and is >= previous
                    if (hasPresent && !isNaN(present) && present >= prevInt) {
                        usage = Math.max(0, present - prevInt);
                        // Calculate bill with minimum charge: max(usage * rate, minimum charge)
                        const calculated = r2(usage * rate);
                        bill = Math.max(calculated, minC);
                        ft = r2(bill * frRate);
                    }

                    const arr = r2(Number($arrears.value || 0));
                    const oth = r2(Number($others.value || 0));
                    const total = r2(bill + ft + arr + oth);
                    const afterDue = r2(total * (1 + penaltyRate));

                    $prevOut.textContent = fmtInt(prevInt) + ' m³';
                    $presentOut.textContent = (hasPresent && !isNaN(present)) ? (fmtInt(present) + ' m³') : '—';
                    $usageOut.textContent = (hasPresent && !isNaN(present) && present >= prevInt) ? (fmtInt(usage) + ' m³') : '—';
                    $rateOut.textContent = num(rate, 2);
                    $billOut.textContent = '₱' + num(bill, 2);
                    $frOut.textContent = '₱' + num(ft, 2);
                    $arrOut.textContent = '₱' + num(arr, 2);
                    $othOut.textContent = '₱' + num(oth, 2);
                    $totOut.textContent = '₱' + num(total, 2);
                    $aftOut.textContent = '₱' + num(afterDue, 2);
                }

                [$meter, $present, $arrears, $others].forEach(function(el){
                    if (el) el.addEventListener('input', recalc);
                    if (el) el.addEventListener('change', recalc);
                });

                recalc();
            })();
        </script>
    </div>

    <style>
        .status-badge{font-size:12px;padding:2px 8px;border-radius:999px;display:inline-block;}
        .status-badge.is-active{background:#ecfdf5;color:#065f46;}
        .status-badge.is-inactive{background:#fef3c7;color:#92400e;}
        .form-label{display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;}
        .input, .select{
          width:100%; padding:10px 12px; background:#fff;
          border:1px solid #d1d5db; border-radius: 8px;
          color:#111827;
        }
        .input:focus, .select:focus{ outline:none; border-color:#c7d2fe; box-shadow: 0 0 0 3px rgba(99,102,241,.25); }
        .invalid{ border-color:#fca5a5 !important; }
        .error{ color:#b91c1c; font-size:12px; margin-top:4px; }
        .btn{
          appearance:none; border:1px solid transparent; border-radius:8px;
          padding:8px 14px; line-height:1; cursor:pointer; text-decoration:none;
          display:inline-flex; align-items:center; gap:8px; font-weight:500;
          background:#f3f4f6; color:#111827; border-color:#e5e7eb;
        }
        .btn-primary{ background:#4f46e5; color:#fff; border-color:#4f46e5; }
    </style>
@endsection
