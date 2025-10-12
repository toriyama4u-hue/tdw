@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Edit Consumer</h1>
            <div style="color:#6b7280;font-size:13px;margin-top:4px;">Update record: {{ $consumer->name }}</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('consumers.show', $consumer) }}" style="color:#6b7280;text-decoration:none;">← Back to Consumer</a>
            <a href="{{ route('consumers.index') }}" style="color:#6b7280;text-decoration:none;">Back to List</a>
        </div>
    </div>

    @if ($errors->any())
        <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:12px 14px;border-radius:8px;margin-bottom:16px;">
            <div style="font-weight:600;margin-bottom:6px;">There were some problems with your input:</div>
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li style="margin:4px 0;">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('consumers.update', $consumer) }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;max-width:880px;">
        @csrf
        @method('PUT')

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Full Name <span style="color:#dc2626">*</span></label>
                <input type="text" name="name" value="{{ old('name', $consumer->name) }}" required
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Email</label>
                <input type="email" name="email" value="{{ old('email', $consumer->email) }}"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $consumer->phone) }}"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Address</label>
                <input type="text" name="address" value="{{ old('address', $consumer->address) }}"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Sitio (optional)</label>
                <input type="text" name="sitio" value="{{ old('sitio', $consumer->sitio) }}"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Barangay (optional)</label>
                <select name="barangay_id" style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    <option value="">— None —</option>
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}" {{ (string)old('barangay_id', $consumer->barangay_id)===(string)$b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                @php
                    $type = strtolower(old('type', $consumer->type ?? 'residential'));
                    $rRate = number_format((float) config('billing.rates.residential', 7.80), 2);
                    $cRate = number_format((float) config('billing.rates.commercial', 21.35), 2);
                @endphp
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Type <span style="color:#dc2626">*</span></label>
                <select name="type" required style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    <option value="residential" {{ $type==='residential' ? 'selected' : '' }}>Residential ₱{{ $rRate }}</option>
                    <option value="commercial"  {{ $type==='commercial'  ? 'selected' : '' }}>Commercial ₱{{ $cRate }}</option>
                </select>
            </div>

            <div>
                @php $status = old('status', $consumer->status); @endphp
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Status <span style="color:#dc2626">*</span></label>
                <select name="status" required style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    <option value="active" {{ $status==='active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $status==='inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:16px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:10px 16px;border-radius:8px;cursor:pointer;">Update</button>
            <a href="{{ route('consumers.show', $consumer) }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;">Cancel</a>
        </div>
    </form>

    <div style="margin-top:16px;">
        <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:12px;max-width:880px;">
            <div style="font-size:12px;color:#6b7280;margin-bottom:8px;">Identifiers</div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">
                <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:10px;">
                    <div style="font-size:12px;color:#6b7280;">Account Number</div>
                    <div style="font-size:14px;color:#111827;">{{ $consumer->account_number ?: '—' }}</div>
                </div>
                <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:10px;">
                    <div style="font-size:12px;color:#6b7280;">Current Tag Number</div>
                    <div style="font-size:14px;color:#111827;">{{ $consumer->current_tag_number ?: '—' }}</div>
                </div>
            </div>
            <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">
                <a href="{{ route('consumers.issue_ids.form', $consumer) }}" style="background:#0ea5e9;color:#fff;text-decoration:none;padding:8px 12px;border-radius:8px;">Issue IDs</a>
                <a href="{{ route('consumers.replace_tag.form', $consumer) }}" style="background:#f59e0b;color:#fff;text-decoration:none;padding:8px 12px;border-radius:8px;">Replace Tag</a>
            </div>
        </div>
    </div>
@endsection