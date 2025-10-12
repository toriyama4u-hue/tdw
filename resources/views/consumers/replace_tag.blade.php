@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">
            Replace Meter Tag Number
        </h1>
        <a href="{{ route('consumers.show', $consumer) }}" style="color:#6b7280;text-decoration:none;">← Back to Consumer</a>
    </div>

    @if (session('success'))
        <div style="background:#ecfdf5;border:1px solid #d1fae5;color:#065f46;padding:12px;border-radius:8px;margin-bottom:16px;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background:#fef2f2;border:1px solid #fee2e2;color:#991b1b;padding:12px;border-radius:8px;margin-bottom:16px;">
            <strong>There were some problems with your input:</strong>
            <ul style="margin:8px 0 0 16px;list-style:disc;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;margin-bottom:16px;">
        <div style="padding:16px;border-bottom:1px solid #e5e7eb;background:#f9fafb;">
            <div style="font-size:14px;color:#374151;">
                <div><strong>Consumer:</strong> {{ $consumer->name }}</div>
                <div><strong>Email:</strong> {{ $consumer->email ?: '—' }}</div>
                <div><strong>Phone:</strong> {{ $consumer->phone ?: '—' }}</div>
                <div><strong>Barangay:</strong> {{ $consumer->barangay?->name ?: '—' }}</div>
                <div><strong>Current Tag Number:</strong> {{ $consumer->current_tag_number ?: '—' }}</div>
            </div>
        </div>

        <form method="POST" action="{{ route('consumers.replace_tag.store', $consumer) }}" style="padding:16px;">
            @csrf
            <input type="hidden" id="mode-default" value="{{ old('mode','existing') }}">

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">New Meter Tag Number <span style="color:#dc2626">*</span></label>
                    <input type="text" name="tag_number" value="{{ old('tag_number') }}" placeholder="e.g. TAG-000456"
                           style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;" required />
                    <div style="font-size:12px;color:#6b7280;margin-top:4px;">Must be unique across all water meters.</div>
                </div>
            </div>

            <hr style="border:none;border-top:1px solid #e5e7eb;margin:16px 0;" />

            <div style="margin-bottom:8px;font-size:14px;font-weight:600;color:#111827;">Attach New Tag Number To</div>
            <div style="display:flex;gap:16px;align-items:center;margin-bottom:12px;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="radio" name="mode" value="existing" {{ old('mode','existing') === 'existing' ? 'checked' : '' }} />
                    <span style="font-size:14px;color:#374151;">Existing Untagged Meter</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="radio" name="mode" value="new" {{ old('mode') === 'new' ? 'checked' : '' }} />
                    <span style="font-size:14px;color:#374151;">Create New Meter</span>
                </label>
            </div>

            <div id="existing-meter" hidden>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Select Untagged Meter</label>
                <select name="existing_meter_id" style="width:100%;max-width:520px;padding:10px;border:1px solid #d1d5db;border-radius:6px;">
                    <option value="">-- Choose an untagged meter --</option>
                    @forelse ($availableMeters as $wm)
                        <option value="{{ $wm->id }}" {{ old('existing_meter_id') == $wm->id ? 'selected' : '' }}>
                            #{{ $wm->id }} — Serial: {{ $wm->serial_number }}
                        </option>
                    @empty
                        <option value="">(No untagged meters available)</option>
                    @endforelse
                </select>
                <div style="font-size:12px;color:#6b7280;margin-top:4px;">Only meters without a tag can be selected to preserve historical data.</div>
            </div>

            <div id="new-meter" hidden style="margin-top:12px;">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">New Meter Serial Number</label>
                        <input type="text" name="serial_number" value="{{ old('serial_number') }}" placeholder="e.g. SN-987654"
                               style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;" />
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Installed At</label>
                        <input type="date" name="installed_at" value="{{ old('installed_at') }}"
                               style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;" />
                    </div>
                </div>
                <div style="font-size:12px;color:#6b7280;margin-top:4px;">A new active meter will be created and linked to this consumer.</div>
            </div>

            <div style="display:flex;gap:8px;margin-top:16px;">
                <button type="submit" style="background:#f59e0b;color:#111827;border:none;padding:10px 16px;border-radius:6px;cursor:pointer;">
                    Replace Tag
                </button>
                <a href="{{ route('consumers.show', $consumer) }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:10px 16px;border-radius:6px;">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const modeRadios = document.querySelectorAll('input[name="mode"]');
            const existingEl = document.getElementById('existing-meter');
            const newEl = document.getElementById('new-meter');
            const defaultModeInput = document.getElementById('mode-default');
            const initialMode = defaultModeInput ? defaultModeInput.value : 'existing';
            if (initialMode === 'existing') {
                existingEl.hidden = false;
                newEl.hidden = true;
            } else {
                existingEl.hidden = true;
                newEl.hidden = false;
            }
            modeRadios.forEach(r => {
                r.addEventListener('change', function () {
                    if (this.value === 'existing') {
                        existingEl.hidden = false;
                        newEl.hidden = true;
                    } else {
                        existingEl.hidden = true;
                        newEl.hidden = false;
                    }
                });
            });
        })();
    </script>
@endsection