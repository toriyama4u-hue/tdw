@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Meter Readings</h1>
        <div style="display:flex;gap:8px;align-items:center;">
            @can('manage-consumers')
            <a href="{{ route('readings.manual.select_consumer') }}" class="btn btn-primary btn-sm">Add Manual Reading</a>
            @endcan
            <a href="{{ route('records.index') }}" style="color:#6b7280;text-decoration:none;">← Back to Records</a>
        </div>
    </div>

    <form id="filters" method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Consumer, Account/Tag, or Meter No..." class="input">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Status</label>
                <select name="status" class="select">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="validated" {{ request('status') == 'validated' ? 'selected' : '' }}>Validated</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Date From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="input">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Date To</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="input">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Month</label>
                <input type="month" id="monthFilter" value="" class="input">
                <div class="help" style="font-size:12px;color:#6b7280;margin-top:2px;">Sets Date From/To to selected month</div>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="{{ route('records.meter_readings') }}" class="btn btn-ghost">Clear</a>
            <a href="{{ route('records.meter_readings', array_merge(request()->query(), ['export' => '1'])) }}" class="btn btn-success">Export CSV</a>
        </div>
    </form>

    {{-- Consumers summary (quick selection) --}}
    @php
        $uniqueConsumers = $meterReadings->pluck('consumer')->filter()->unique('id')->values();
    @endphp
    @if($uniqueConsumers->isNotEmpty() && !request()->filled('search') && !request()->boolean('archive'))
    <div class="card" style="margin-bottom:12px;">
        <table class="table" style="width:100%;">
            <thead>
                <tr>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">ID</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Name</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Account #</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Current Tag #</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Barangay</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Status</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($uniqueConsumers as $c)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->id }}</td>
                        <td style="padding:12px;font-size:14px;color:#111827;">
                            <div style="font-weight:600;">{{ $c->name }}</div>
                            <div class="sub">{{ $c->email ?? '' }}</div>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->account_number ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->current_tag_number ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->barangay?->name ?? '—' }}</td>
                        <td style="padding:12px;">
                            @php $cst = strtolower($c->status ?? ''); @endphp
                            <span class="badge {{ $cst === 'active' ? 'badge-success' : ($cst === 'inactive' ? 'badge-danger' : 'badge-warning') }}">{{ ucfirst($c->status ?? '—') }}</span>
                        </td>
                        <td style="padding:12px;">
                            <a href="{{ route('records.meter_readings', array_merge(request()->query(), ['archive' => 1, 'search' => $c->name])) }}" class="btn btn-primary btn-sm">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="card">
        <table class="table mr-table">
            <thead>
                <tr>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">ID</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Consumer</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Account / TagMeter No.</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:right;">Previous <span class="unit">(m³)</span></th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:right;">Present <span class="unit">(m³)</span></th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:right;">Usage <span class="unit">(m³)</span></th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Reading Date</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Status</th>
                    <th style="padding:12px;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;text-align:left;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($meterReadings as $mr)
                    @php
                        $consumer = $mr->consumer;
                        $meter = $mr->waterMeter;
                        $present = (float) ($mr->reading_value ?? 0);
                        $usage = (float) ($mr->volume ?? max(0, $present - (float) 0));
                        $previous = max(0, $present - $usage);
                        $ctype = strtolower($consumer->type ?? 'residential');
                        $cfg = config('billing') ?? [];
                        $rate = (float) (data_get($cfg, 'rates.' . $ctype) ?? 0);
                        $base = ($usage * $rate);
                        $ftRate = (float) (data_get($cfg, 'franchise_tax') ?? 0.02);
                        // Recommended approval amount is pre-tax (base). Tax will be added by the controller on approval.
                        $recommended = round($base, 2);
                        $avgFlag = ($usage > 0) ? false : false; // placeholder flag (can be replaced with avg-based logic)
                        $status = strtolower($mr->status ?? 'pending');
                        $badgeClass = match($status){
                            'validated' => 'background:#ecfdf5;color:#065f46;',
                            'rejected' => 'background:#fee2e2;color:#991b1b;',
                            default => 'background:#fef3c7;color:#92400e;',
                        };
                    @endphp
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $mr->id }}</td>
                        <td style="padding:12px;font-size:14px;color:#111827;">
                            <div style="font-weight:600;">{{ $consumer?->name ?? '—' }}</div>
                            <div class="sub">{{ $consumer?->email ?? '' }}</div>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            <div>{{ $consumer->account_number ?? '—' }} / {{ $consumer->current_tag_number ?? ($meter?->tag_number ?? '—') }}</div>
                            <div class="sub">Meter: {{ $meter?->serial_number ?? '—' }}</div>
                        </td>
                        <td class="num" style="padding:12px;font-size:14px;color:#374151;">{{ number_format($previous, 0, '.', '') }} m³</td>
                        <td class="num" style="padding:12px;font-size:14px;color:#374151;">{{ number_format($present, 0, '.', '') }} m³</td>
                        <td class="num" style="padding:12px;font-size:14px;color:#374151;">
                            {{ number_format($usage, 0, '.', '') }} m³
                            @if($avgFlag)
                                <span style="font-size:11px;margin-left:6px;background:#fef3c7;color:#92400e;border-radius:999px;padding:1px 6px;">High usage?</span>
                            @endif
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            <div>{{ $mr->reading_date?->format('M d,') ?? '—' }}</div>
                            <div class="sub">{{ $mr->reading_date?->format('Y') ?? '' }}</div>
                        </td>
                        <td style="padding:12px;">
                            <span class="badge {{ $status === 'validated' ? 'badge-success' : ($status === 'rejected' ? 'badge-danger' : 'badge-warning') }}">{{ ucfirst($status) }}</span>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            <div style="display:flex;gap:6px;flex-wrap:nowrap;">
                                <button type="button" class="btn btn-sm btn-ghost" onclick="openReadingView('{{ $mr->id }}')">View</button>
                                @can('manage-consumers')
                                    @if($status === 'pending' || $status === 'rejected')
                                        <button type="button" class="btn btn-sm" onclick="approveReading('{{ $mr->id }}')">Approve</button>
                                        <button type="button" class="btn btn-sm" onclick="rejectReading('{{ $mr->id }}')">Reject</button>
                                        <form id="approve-form-{{ $mr->id }}" method="POST" action="{{ route('approvals.readings.approve', $mr) }}" style="display:none;">
                                            @csrf
                                            <input type="hidden" name="approved_amount" id="approve-amount-{{ $mr->id }}" value="{{ number_format($recommended, 2, '.', '') }}">
                                        </form>
                                        <form id="reject-form-{{ $mr->id }}" method="POST" action="{{ route('approvals.readings.reject', $mr) }}" style="display:none;">
                                            @csrf
                                            <input type="hidden" name="rejection_reason" id="reject-reason-{{ $mr->id }}" value="">
                                        </form>
                                    @endif
                                @endcan
                            </div>
                            @php
                                $payload = [
                                    'id' => (int) ($mr->id ?? 0),
                                    'consumer' => (string) ($consumer?->name ?? '—'),
                                    'account' => (string) ($consumer->account_number ?? '—'),
                                    'tag' => (string) ($meter?->tag_number ?? '—'),
                                    'meter' => (string) ($meter?->serial_number ?? '—'),
                                    'previous' => (float) ($previous ?? 0),
                                    'present' => (float) ($present ?? 0),
                                    'usage' => (float) ($usage ?? 0),
                                    // Prefer stored values when present
                                    'previous_reading' => $mr->previous_reading ? (float) $mr->previous_reading : null,
                                    'present_reading' => $mr->present_reading ? (float) $mr->present_reading : null,
                                    'usage_m3' => $mr->volume ? (float) $mr->volume : null,
                                    // Aux info
                                    'date' => (string) ($mr->reading_date?->format('M d, Y') ?? '—'),
                                    'status' => (string) ucfirst($status),
                                    'reader' => (string) ($mr->reader?->name ?? '—'),
                                    'remarks' => (string) ($mr->rejection_reason ?? ''),
                                    // Billing context for approval modal
                                    'ctype' => (string) $ctype,
                                    'ctype_label' => ucfirst($ctype),
                                    'rate' => (float) $rate,
                                    'franchise_tax_rate' => (float) $ftRate,
                                ];
                            @endphp
                            <script type="application/json" id="reading-json-{{ $mr->id }}" data-rec="{{ number_format($recommended,2,'.','') }}">
                                {!! json_encode($payload, JSON_UNESCAPED_UNICODE) !!}
                            </script>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="padding:24px;text-align:center;color:#6b7280;">No meter readings found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;">
        {{ $meterReadings->appends(request()->query())->links() }}
    </div>

    {{-- View Reading Modal --}}
    <x-modal name="reading-details" :show="false" maxWidth="lg">
        <div id="rdNotice" class="rd-wrap">
            <div class="rd-panel">
                <div class="rd-head">
                    <div class="rd-title">Reading Details</div>
                    <div class="rd-sub" id="rd-date"></div>
                    <button type="button" class="rd-close" aria-label="Close" title="Close"
                        onclick="window.dispatchEvent(new CustomEvent('close-modal',{detail:'reading-details'}))">&times;</button>
                </div>

                
                <div class="rd-section">
                    <div class="rd-grid-3 rd-kv rd-metrics">
                        <div><span class="k">Previous (m³)</span><span id="rd-prev" class="v"></span></div>
                        <div><span class="k">Present (m³)</span><span id="rd-present" class="v"></span></div>
                        <div><span class="k">Usage (m³)</span><span id="rd-usage" class="v"></span></div>
                    </div>
                </div>

                
                <div class="rd-footer">
                    <button type="button" class="btn btn-sm btn-secondary"
                        onclick="window.dispatchEvent(new CustomEvent('close-modal',{detail:'reading-details'}))">Close</button>
                </div>
            </div>
        </div>
    </x-modal>

    {{-- Approve Reading Modal --}}
    <x-modal name="approve-reading" :show="false" maxWidth="lg">
        <div class="rd-wrap">
            <div class="rd-panel">
                <div class="rd-head">
                    <div class="rd-title">Approve Reading</div>
                    <div class="rd-sub" id="appr-date"></div>
                    <button type="button" class="rd-close" aria-label="Close" title="Close"
                        onclick="window.dispatchEvent(new CustomEvent('close-modal',{detail:'approve-reading'}))">&times;</button>
                </div>

                <div class="rd-section">
                    <div class="rd-grid-2 rd-kv">
                        <div><span class="k">Consumer</span><span id="appr-consumer" class="v"></span></div>
                        <div><span class="k">Type</span><span id="appr-type" class="v"></span></div>
                        <div><span class="k">Account / Tag</span><span id="appr-accttag" class="v"></span></div>
                        <div><span class="k">Meter No.</span><span id="appr-meter" class="v"></span></div>
                    </div>
                </div>

                <div class="rd-section">
                    <div class="rd-grid-3 rd-kv rd-metrics">
                        <div><span class="k">Previous (m³)</span><span id="appr-prev" class="v"></span></div>
                        <div><span class="k">Present (m³)</span><span id="appr-present" class="v"></span></div>
                        <div><span class="k">Usage (m³)</span><span id="appr-usage" class="v"></span></div>
                    </div>
                </div>

                <div class="rd-section">
                    <div class="rd-grid-2 rd-kv">
                        <div><span class="k">Rate</span><span id="appr-rate" class="v"></span></div>
                        <div><span class="k">Bill Amount (pre-tax)</span><span id="appr-base" class="v"></span></div>
                        <div><span class="k">Franchise Tax (2%)</span><span id="appr-tax" class="v"></span></div>
                        <div class="rd-grid-1" style="grid-column:1 / -1;">
                            <span class="k">Total Due (Base + Tax)</span><span id="appr-total" class="v" style="font-size:20px;"></span>
                        </div>
                    </div>
                </div>

                <div class="rd-section">
                    <label class="k" for="appr-input" style="display:block;margin-bottom:6px;">Approve reading amount (₱)</label>
                    <input id="appr-input" type="number" step="0.01" min="0" class="input" style="max-width:220px;" />
                </div>

                <div class="rd-footer" style="gap:8px;">
                    <button type="button" class="btn btn-sm btn-secondary"
                        onclick="window.dispatchEvent(new CustomEvent('close-modal',{detail:'approve-reading'}))">Cancel</button>
                    <button id="appr-confirm" type="button" class="btn btn-sm btn-success">Confirm</button>
                </div>
            </div>
        </div>
    </x-modal>

    <style>
        .rd-wrap{ font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial; color:#111827; padding:8px; }
        .rd-panel{ background:#fff; border:1px solid #e5e7eb; border-radius:16px; padding:16px; box-shadow: 0 10px 24px rgba(17,24,39,.08), 0 2px 4px rgba(17,24,39,.06); }
        .rd-head{ position:relative; display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #e5e7eb; }
        .rd-title{ font-size:20px; font-weight:700; }
        .rd-sub{ font-size:13px; color:#6b7280; }
        .rd-close{ position:absolute; right:0; top:0; width:32px; height:32px; border-radius:999px; border:1px solid #e5e7eb; background:#fff; color:#6b7280; display:flex; align-items:center; justify-content:center; line-height:1; cursor:pointer; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
        .rd-close:hover{ background:#f3f4f6; color:#111827; }
        .rd-grid-1{ display:grid; grid-template-columns:1fr; gap:10px; }
        .rd-grid-2{ display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:10px; }
        .rd-grid-3{ display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:10px; }
        .rd-kv .k{ color:#6b7280; display:block; font-size:11px; text-transform:uppercase; letter-spacing:.04em; margin-bottom:2px; }
        .rd-kv .v{ color:#111827; font-weight:600; font-size:15px; }
        .rd-section{ background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:14px; }
        .rd-footer{ display:flex; justify-content:flex-end; margin-top:12px; }
        @media (max-width:640px){ .rd-grid-2,.rd-grid-3{ grid-template-columns:1fr; } }
 
        /* Meter Readings table presentation */
        .mr-table th, .mr-table td { vertical-align: middle; }
        .mr-table th .unit { color:#6b7280; font-weight:400; font-size:11px; margin-left:4px; }
        .mr-table .sub { color:#6b7280; font-size:12px; line-height:1.2; white-space:nowrap; }
        .mr-table .num { text-align:right; font-variant-numeric: tabular-nums; white-space:nowrap; }
        .mr-table tbody tr:hover { background:#f9fafb; }
        /* Table sizing */
        .mr-table { table-layout: auto; width: 100%; }
        /* Column sizing (9 columns) */
        .mr-table th:nth-child(1), .mr-table td:nth-child(1){ width:56px; }
        .mr-table th:nth-child(2){ width:22%; }
        .mr-table th:nth-child(3){ width:26%; }
        .mr-table th:nth-child(4), .mr-table td:nth-child(4){ width:9%; }
        .mr-table th:nth-child(5), .mr-table td:nth-child(5){ width:9%; }
        .mr-table th:nth-child(6), .mr-table td:nth-child(6){ width:9%; }
        .mr-table th:nth-child(7), .mr-table td:nth-child(7){ width:12%; }
        .mr-table th:nth-child(8), .mr-table td:nth-child(8){ width:8%; white-space:nowrap; }
        .mr-table th:nth-child(9), .mr-table td:nth-child(9){ width:9%; white-space:nowrap; }
 
        /* Legacy local badge variants (kept for safety) */
        .badge{ font-size:12px; padding:2px 8px; border-radius:999px; display:inline-block; }
        .badge--validated{ background:#ecfdf5; color:#065f46; }
        .badge--rejected{ background:#fee2e2; color:#991b1b; }
        .badge--pending{ background:#fef3c7; color:#92400e; }
        /* Modal polish overrides */
        .rd-panel{ border-radius:16px; padding:16px; box-shadow: 0 10px 20px rgba(17,24,39,.08), 0 2px 4px rgba(17,24,39,.06); }
        .rd-close{ width:32px; height:32px; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
        .rd-grid-1{ gap:12px; }
        .rd-grid-2{ gap:12px; }
        .rd-grid-3{ gap:12px; }
        .rd-kv .v{ font-size:16px; }
        .rd-section{ border-radius:12px; padding:14px; }
        .rd-section + .rd-section{ margin-top:12px; }
        .rd-footer{ margin-top:12px; }

        /* Metrics emphasis */
        .rd-metrics .v{ font-size:18px; text-align:center; }

        /* Status badge in modal */
        .rd-badge{ font-size:12px; padding:3px 10px; border-radius:999px; display:inline-block; border:1px solid transparent; }
        .rd-badge--success{ background:#ecfdf5; color:#065f46; border-color:#a7f3d0; }
        .rd-badge--warning{ background:#fff7ed; color:#92400e; border-color:#fed7aa; }
        .rd-badge--danger{ background:#fee2e2; color:#991b1b; border-color:#fecaca; }
    </style>

    <script>
        // Month filter to set date_from/to
        (function(){
            const m = document.getElementById('monthFilter');
            const f = document.getElementById('filters');
            if (m && f){
                m.addEventListener('change', () => {
                    if (!m.value) return;
                    const [y,mm] = m.value.split('-');
                    if (!y || !mm) return;
                    const from = `${y}-${mm}-01`;
                    const dt = new Date(Number(y), Number(mm), 0);
                    const to = `${y}-${mm}-${String(dt.getDate()).padStart(2,'0')}`;
                    const df = f.querySelector('input[name="date_from"]');
                    const dtf = f.querySelector('input[name="date_to"]');
                    if (df) df.value = from;
                    if (dtf) dtf.value = to;
                });
            }
        })();

        function openReadingView(id){
            try{
                const el = document.getElementById('reading-json-' + id);
                if (!el) return;
                const data = JSON.parse(el.textContent || '{}');
                const fmt2  = (n) => Number(n||0).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});
                const fmt3  = (n) => Number(n||0).toLocaleString('en-PH',{minimumFractionDigits:3,maximumFractionDigits:3});
                const fmtInt = (n) => String(Math.floor(Number(n || 0)));

                document.getElementById('rd-date').textContent = data.date || '';
                var prev = (data.previous_reading !== null && data.previous_reading !== undefined) ? Math.floor(Number(data.previous_reading)) : (data.previous || 0);
                var pres = (data.present_reading !== null && data.present_reading !== undefined) ? Math.floor(Number(data.present_reading)) : (data.present || 0);
                var useg = (data.usage_m3 !== null && data.usage_m3 !== undefined) ? Math.floor(Number(data.usage_m3)) : (data.usage || 0);

                document.getElementById('rd-prev').textContent = fmtInt(prev) + ' m³';
                document.getElementById('rd-present').textContent = fmtInt(pres) + ' m³';
                document.getElementById('rd-usage').textContent = fmtInt(useg) + ' m³';
                
                window.dispatchEvent(new CustomEvent('open-modal',{detail:'reading-details'}));
            }catch(e){}
        }
        function approveReading(id){
            try{
                const jsonEl = document.getElementById('reading-json-' + id);
                if (!jsonEl) return;
                const data = JSON.parse(jsonEl.textContent || '{}');
                const rec = Number(jsonEl.getAttribute('data-rec') || '0');

                // Prefer stored values; fallback to computed
                const prev = (data.previous_reading !== null && data.previous_reading !== undefined)
                    ? Math.floor(Number(data.previous_reading)) : Math.floor(Number(data.previous || 0));
                const pres = (data.present_reading !== null && data.present_reading !== undefined)
                    ? Math.floor(Number(data.present_reading)) : Math.floor(Number(data.present || 0));
                const useg = (data.usage_m3 !== null && data.usage_m3 !== undefined)
                    ? Math.floor(Number(data.usage_m3)) : Math.floor(Number(data.usage || 0));

                const rate = Number(data.rate || 0);
                const frRate = Number(data.franchise_tax_rate || 0.02);

                const base = useg * rate;
                const frTax = base * frRate;
                const total = base + frTax;

                // Fill modal fields
                const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
                const fmtInt = (n) => String(Math.floor(Number(n || 0)));
                const fmt2 = (n) => Number(n || 0).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});

                setText('appr-date', data.date || '');
                setText('appr-consumer', data.consumer || '—');
                setText('appr-type', (data.ctype_label || '').toString() || '—');
                setText('appr-accttag', `${data.account || '—'} / ${data.tag || '—'}`);
                setText('appr-meter', data.meter || '—');

                setText('appr-prev', fmtInt(prev) + ' m³');
                setText('appr-present', fmtInt(pres) + ' m³');
                setText('appr-usage', fmtInt(useg) + ' m³');

                setText('appr-rate', '₱ ' + fmt2(rate) + ' / m³');
                setText('appr-base', '₱ ' + fmt2(base));
                setText('appr-tax', '₱ ' + fmt2(frTax));
                setText('appr-total', '₱ ' + fmt2(total));

                const input = document.getElementById('appr-input');
                if (input){
                    // Default to recommended pre-tax base to align with server-side approval expectation
                    input.value = fmt2(rec > 0 ? rec : base);
                }

                const btn = document.getElementById('appr-confirm');
                if (btn && !btn.dataset.bound){
                    btn.dataset.bound = '1';
                    btn.addEventListener('click', function(){
                        const amountInput = document.getElementById('appr-input');
                        if (!amountInput) return;
                        const val = String(amountInput.value || '').trim();
                        const num = Number(val);
                        if (!isFinite(num) || num < 0){
                            alert('Invalid amount'); return;
                        }
                        const hidden = document.getElementById('approve-amount-' + String(btn.dataset.currentId || ''));
                        const form = document.getElementById('approve-form-' + String(btn.dataset.currentId || ''));
                        if (hidden && form){
                            hidden.value = num.toFixed(2);
                            // Close modal then submit
                            window.dispatchEvent(new CustomEvent('close-modal',{detail:'approve-reading'}));
                            form.submit();
                        }
                    });
                }
                if (btn){
                    btn.dataset.currentId = String(id);
                }

                // Open modal via Alpine component
                window.dispatchEvent(new CustomEvent('open-modal',{detail:'approve-reading'}));
                // Fallback: if the Alpine modal didn't become visible (e.g., Alpine not initialized/PJAX edge),
                // show a lightweight overlay so Approve never blocks the admin.
                setTimeout(function(){
                    try {
                        var wrap = document.querySelector('[x-on\\:open-modal\\.window*="approve-reading"]');
                        var visible = false;
                        if (wrap) {
                            try {
                                var cs = window.getComputedStyle ? window.getComputedStyle(wrap) : null;
                                // Consider both layout and computed visibility (x-cloak applies via CSS, not inline style)
                                visible = (wrap.offsetParent !== null) || (cs && cs.display !== 'none' && cs.visibility !== 'hidden' && String(cs.opacity || '1') !== '0');
                            } catch(_) {
                                visible = (wrap.offsetParent !== null);
                            }
                        }
                        if (visible) return;
                    } catch(_) {}
                    // Build fallback overlay (ensures Approve works even if Alpine/PJAX didn’t initialize)
                    var old = document.getElementById('appr-fallback');
                    if (old) { try { old.remove(); } catch(_) {} }
                    var overlay = document.createElement('div');
                    overlay.id = 'appr-fallback';
                    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:1000;display:flex;align-items:center;justify-content:center;padding:10px;';
                    var box = document.createElement('div');
                    box.style.cssText = 'background:#fff;border:1px solid #e5e7eb;border-radius:12px;max-width:640px;width:100%;padding:16px;';
                    var fmt2 = (n) => Number(n || 0).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});
                    var fmtInt = (n) => String(Math.floor(Number(n || 0)));
                    box.innerHTML = ''
                        + '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">'
                        +   '<div style="font-weight:700;font-size:18px;">Approve Reading</div>'
                        +   '<button type="button" id="appr-fb-close" class="btn btn-sm btn-ghost" aria-label="Close">&times;</button>'
                        + '</div>'
                        + '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px;margin-bottom:12px;">'
                        +   '<div><div class="help">Consumer</div><div style="font-weight:600">' + (data.consumer||'—') + '</div></div>'
                        +   '<div><div class="help">Type</div><div style="font-weight:600">' + (data.ctype_label||'—') + '</div></div>'
                        +   '<div><div class="help">Account / Tag</div><div style="font-weight:600">' + (data.account||'—') + ' / ' + (data.tag||'—') + '</div></div>'
                        +   '<div><div class="help">Meter No.</div><div style="font-weight:600">' + (data.meter||'—') + '</div></div>'
                        + '</div>'
                        + '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;margin-bottom:12px;text-align:center;">'
                        +   '<div><div class="help">Previous (m³)</div><div style="font-weight:700">' + fmtInt(prev) + '</div></div>'
                        +   '<div><div class="help">Present (m³)</div><div style="font-weight:700">' + fmtInt(pres) + '</div></div>'
                        +   '<div><div class="help">Usage (m³)</div><div style="font-weight:700">' + fmtInt(useg) + '</div></div>'
                        + '</div>'
                        + '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px;margin-bottom:10px;">'
                        +   '<div><div class="help">Rate</div><div style="font-weight:700">₱ ' + fmt2(rate) + ' / m³</div></div>'
                        +   '<div><div class="help">Bill Amount (pre-tax)</div><div style="font-weight:700">₱ ' + fmt2(base) + '</div></div>'
                        +   '<div><div class="help">Franchise Tax (2%)</div><div style="font-weight:700">₱ ' + fmt2(frTax) + '</div></div>'
                        +   '<div style="grid-column:1 / -1"><div class="help">Total Due (Base + Tax)</div><div style="font-weight:800;font-size:18px">₱ ' + fmt2(total) + '</div></div>'
                        + '</div>'
                        + '<div style="margin-top:6px;">'
                        +   '<label class="help" for="appr-fb-input" style="display:block;margin-bottom:4px;">Approve reading amount (₱)</label>'
                        +   '<input id="appr-fb-input" type="number" step="0.01" min="0" class="input" style="max-width:220px;" value="' + fmt2(rec > 0 ? rec : base) + '" />'
                        + '</div>'
                        + '<div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px;">'
                        +   '<button type="button" id="appr-fb-cancel" class="btn btn-sm btn-secondary">Cancel</button>'
                        +   '<button type="button" id="appr-fb-ok" class="btn btn-sm btn-success">Confirm</button>'
                        + '</div>';
                    overlay.appendChild(box);
                    document.body.appendChild(overlay);
                    var close = function(){ try { overlay.remove(); } catch(_) {} };
                    var cancelBtn = document.getElementById('appr-fb-cancel');
                    var closeBtn = document.getElementById('appr-fb-close');
                    var okBtn = document.getElementById('appr-fb-ok');
                    if (cancelBtn) cancelBtn.addEventListener('click', close);
                    if (closeBtn) closeBtn.addEventListener('click', close);
                    if (okBtn) okBtn.addEventListener('click', function(){
                        var amountInput = document.getElementById('appr-fb-input');
                        if (!amountInput) return;
                        var val = String(amountInput.value || '').trim();
                        var num = Number(val);
                        if (!isFinite(num) || num < 0){ alert('Invalid amount'); return; }
                        var hidden = document.getElementById('approve-amount-' + String(id));
                        var form = document.getElementById('approve-form-' + String(id));
                        if (hidden && form){
                            hidden.value = num.toFixed(2);
                            close();
                            form.submit();
                        }
                    });
                }, 80);
            }catch(e){}
        }
        function rejectReading(id){
            try{
                let reason = prompt('Enter rejection remarks:');
                if (reason === null) return;
                reason = String(reason).trim();
                if (reason.length === 0){ alert('Remarks required'); return; }
                const input = document.getElementById('reject-reason-' + id);
                const form = document.getElementById('reject-form-' + id);
                if (input && form){
                    input.value = reason;
                    form.submit();
                }
            }catch(e){}
        }
    </script>
@endsection