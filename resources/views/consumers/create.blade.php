@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Add Consumer</h1>
            <div style="color:#6b7280;font-size:13px;margin-top:4px;">Create a new consumer record</div>
        </div>
        <a href="{{ route('consumers.index') }}" style="color:#6b7280;text-decoration:none;">← Back to Consumers</a>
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

    @php $status = old('status', 'active'); @endphp

    <form method="POST" action="{{ route('consumers.store') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;max-width:880px;">
        @csrf

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Full Name <span style="color:#dc2626">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Email</label>
                <input type="email" name="email" value="{{ old('email') }}"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Phone</label>
                <input type="text" name="phone" value="{{ old('phone') }}"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Address</label>
                <input type="text" name="address" value="{{ old('address') }}"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Sitio (optional)</label>
                <input type="text" name="sitio" value="{{ old('sitio') }}"
                       style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Barangay (optional)</label>
                <select name="barangay_id" style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    <option value="">— None —</option>
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}" {{ (string)old('barangay_id', request('barangay_id'))===(string)$b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Status <span style="color:#dc2626">*</span></label>
                <select name="status" required style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                    <option value="active" {{ $status==='active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $status==='inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:16px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:10px 16px;border-radius:8px;cursor:pointer;">Save</button>
            <a href="{{ route('consumers.index') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;">Cancel</a>
        </div>
    </form>
@endsection