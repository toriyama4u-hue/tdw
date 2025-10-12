@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:700;color:#111827;">Add Meter Reading</h1>
            <div style="margin-top:4px;font-size:13px;color:#6b7280;">Create a manual reading for <strong style="color:#111827;">{{ $consumer->name }}</strong></div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <a href="{{ route('readings.manual.select_consumer') }}" style="color:#6b7280;text-decoration:none;">← Select another consumer</a>
            <a href="{{ route('records.meter_readings') }}" style="color:#6b7280;text-decoration:none;">← Back to Meter Readings</a>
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
        <div class="help" style="padding:12px 20px; border-bottom:1px solid #e5e7eb;">
            {{ $pagePrompt ?? 'Enter the current cumulative meter reading. The system will automatically compute consumption by subtracting the last recorded reading.' }}
        </div>
        <form method="POST" action="{{ route('readings.manual.store') }}" style="padding:18px 20px;">
            @csrf
            <input type="hidden" name="consumer_id" value="{{ $consumer->id }}" />

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                <div>
                    <label class="form-label">Water Meter (Tag Number)</label>
                    <select name="water_meter_id" class="select {{ $errors->has('water_meter_id') ? 'invalid' : '' }}" required>
                        @foreach ($meters as $m)
                            <option value="{{ $m->id }}" @selected(old('water_meter_id', $defaultMeterId) == $m->id)>
                                {{ $m->tag_number }} — SN: {{ $m->serial_number }}
                            </option>
                        @endforeach
                    </select>
                    @error('water_meter_id') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label">Reading Date</label>
                    <input type="date" name="reading_date" value="{{ old('reading_date', $defaultReadingDate) }}" class="input {{ $errors->has('reading_date') ? 'invalid' : '' }}" required />
                    @error('reading_date') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="form-label">Reading Value</label>
                    <input
                        id="reading_value"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="{{ $odometerDigits ?? 5 }}"
                        name="reading_value"
                        value="{{ old('reading_value', '') }}"
                        class="input {{ $errors->has('reading_value') ? 'invalid' : '' }}"
                        placeholder="{{ str_repeat('0', $odometerDigits ?? 5) }}"
                        aria-describedby="rvHelp"
                        style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', monospace; font-variant-numeric: tabular-nums; letter-spacing: 2px;"
                        required
                    />
                    <div id="rvHelp" class="help">Enter the cumulative meter reading as shown on the meter. The field displays with leading zeros. Rollover is handled automatically.</div>
                    @error('reading_value') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="card" style="margin-top:12px;">
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Previous Reading (m³)</div>
                            <div id="prevReading" style="font-weight:700;color:#111827;">{{ number_format($defaultPrev ?? 0, 0, '.', '') }} m³</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Current Reading (m³)</div>
                            <div id="curReading" style="font-weight:700;color:#111827;">—</div>
                        </div>
                        <div>
                            <div class="form-label" style="margin-bottom:4px;">Consumption (m³)</div>
                            <div id="consumption" style="font-weight:700;color:#111827;">0 m³</div>
                        </div>
                    </div>
                    <div id="consWarn" class="help" style="color:#991b1b; display:none; margin-top:8px;">Current reading cannot be less than Previous. Please double-check the meter value.</div>
                </div>
            </div>

            <div class="card" style="margin-top:12px;">
                <div class="card-body">
                    <div class="form-label" style="margin-bottom:6px;">What Happens Next</div>
                    <ul style="margin:0; padding-left:18px; color:#374151; font-size:14px;">
                        <li>Previous Reading = last stored cumulative value.</li>
                        <li>Current Reading = value you enter above.</li>
                        <li>Consumption = Current − Previous (system computed).</li>
                    </ul>
                    <div class="help" style="margin-top:8px;">
                        Example: Previous = 1500, Current = 1523, Consumption = 23 m³.
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:8px;margin-top:16px;">
                <button type="submit" class="btn btn-primary">Add Reading</button>
                <a href="{{ route('records.meter_readings') }}" class="btn">Cancel</a>
            </div>
        </form>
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
        .help{ font-size:12px; color:#6b7280; margin-top:4px; }
        .btn{
          appearance:none; border:1px solid transparent; border-radius:8px;
          padding:8px 14px; line-height:1; cursor:pointer; text-decoration:none;
          display:inline-flex; align-items:center; gap:8px; font-weight:500;
          background:#f3f4f6; color:#111827; border-color:#e5e7eb;
        }
        .btn-primary{ background:#4f46e5; color:#fff; border-color:#4f46e5; }
    </style>
    <script type="application/json" id="last-by-meter">
        {!! json_encode($lastByMeter ?? [], JSON_UNESCAPED_UNICODE) !!}
    </script>
    <script type="application/json" id="reading-config">
        {!! json_encode(['digits' => $odometerDigits ?? 5], JSON_UNESCAPED_UNICODE) !!}
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', function(){
        var mapEl = document.getElementById('last-by-meter');
        var cfgEl = document.getElementById('reading-config');
        var lastMap = {};
        var digits = 5;
        try { lastMap = JSON.parse(mapEl ? (mapEl.textContent || '{}') : '{}'); } catch(e){ lastMap = {}; }
        try { var cfg = JSON.parse(cfgEl ? (cfgEl.textContent || '{}') : '{}'); digits = Math.max(1, parseInt(cfg.digits || 5, 10)); } catch(e){}
        var modulus = Math.pow(10, digits);
 
        var meterSel = document.querySelector('select[name="water_meter_id"]');
        var input = document.getElementById('reading_value');
        var prevEl = document.getElementById('prevReading');
        var curEl = document.getElementById('curReading');
        var consEl = document.getElementById('consumption');
        var warnEl = document.getElementById('consWarn');
 
        function digitsOnly(s){ return String(s||'').replace(/\D/g, ''); }
        function pad(v){ var s = digitsOnly(v).slice(0, digits); return s.padStart(digits, '0'); }
        function toInt(v){ var s = digitsOnly(v); return s ? parseInt(s, 10) : 0; }
 
        function getPrev(){
            var wid = Number(meterSel && meterSel.value ? meterSel.value : 0);
            return Number(lastMap[wid] || 0);
        }
 
        function updatePreview(){
            var prev = getPrev();
            if (prevEl) prevEl.textContent = pad(prev) + ' m³';
 
            var raw = input ? input.value : '';
            var curDigits = digitsOnly(raw).slice(0, digits);
            var cur = curDigits ? parseInt(curDigits, 10) : 0;
            // keep input as typed; show padded value only in the preview
            if (curEl) curEl.textContent = curDigits ? (pad(curDigits) + ' m³') : '—';
 
            var diff;
            if (cur >= prev) { diff = cur - prev; } else { diff = (modulus - prev) + cur; }
 
            if (consEl) consEl.textContent = String(diff >= 0 ? Math.floor(diff) : 0) + ' m³';
 
            if (warnEl){
                if (cur < prev){
                    warnEl.style.display = 'block';
                    warnEl.textContent = 'Rollover detected. Usage computed as (' + modulus + ' - ' + prev + ') + ' + cur + ' = ' + diff + ' m³';
                } else {
                    warnEl.style.display = 'none';
                }
            }
        }
 
        function maybePrefill(){
            if (!input) return;
            var val = String(input.value || '').trim();
            if (val === ''){
                // leave empty so admin can type manually; placeholder shows zeros
                return;
            } else {
                var s = digitsOnly(val).slice(0, digits);
                input.value = s;
            }
        }
 
        function enforceNumeric(e){
            // Allow all keys; filtering happens on input event
            return;
        }
 
        function limitLength(){
            if (!input) return;
            var s = digitsOnly(input.value);
            if (s.length > digits) s = s.slice(0, digits);
            input.value = s;
        }
 
        if (meterSel) meterSel.addEventListener('change', function(){ maybePrefill(); updatePreview(); });
        if (input){
            input.addEventListener('keydown', enforceNumeric);
            input.addEventListener('paste', function(e){
                try{
                    var t = (e.clipboardData || window.clipboardData).getData('text');
                    if (t && /\D/.test(t)){
                        e.preventDefault();
                        var digitsOnlyText = digitsOnly(t).slice(0, digits);
                        if (document.execCommand) {
                            document.execCommand('insertText', false, digitsOnlyText);
                        }
                    }
                }catch(_e){}
            });
            input.addEventListener('input', function(){ limitLength(); updatePreview(); });
            try{ input.setAttribute('maxlength', String(digits)); }catch(_e){}
        }
 
        maybePrefill();
        updatePreview();
    });
    </script>
@endsection