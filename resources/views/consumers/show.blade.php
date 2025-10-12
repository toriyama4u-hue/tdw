@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:700;color:#111827;">Consumer Details</h1>
            <div style="margin-top:4px;font-size:13px;color:#6b7280;">Viewing details for <strong style="color:#111827;">{{ $consumer->name }}</strong></div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('consumers.index') }}" style="background:#e5e7eb;color:#111827;text-decoration:none;padding:8px 12px;border-radius:8px;">Back</a>
            <a href="{{ route('consumers.edit', $consumer) }}" style="background:#4f46e5;color:#fff;text-decoration:none;padding:8px 12px;border-radius:8px;">Edit</a>
            <a href="{{ route('consumers.issue_ids.form', $consumer) }}" style="background:#0ea5e9;color:#fff;text-decoration:none;padding:8px 12px;border-radius:8px;">Issue IDs</a>
            <a href="{{ route('consumers.replace_tag.form', $consumer) }}" style="background:#f59e0b;color:#fff;text-decoration:none;padding:8px 12px;border-radius:8px;">Replace Tag</a>
            @can('manage-consumers')
            <a href="{{ route('bills.create', ['consumer' => $consumer->id]) }}" style="background:#4f46e5;color:#fff;text-decoration:none;padding:8px 12px;border-radius:8px;">Issue Bill</a>
            @endcan
            <form method="POST" action="{{ route('consumers.destroy', $consumer) }}" onsubmit="return confirm('Delete this consumer? This cannot be undone.')" style="margin:0;">
                @csrf @method('DELETE')
                <button type="submit" style="background:#dc2626;color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:pointer;">Delete</button>
            </form>
        </div>
    </div>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e5e7eb;background:#f9fafb;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:44px;height:44px;border-radius:999px;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;">
                    {{ strtoupper(substr($consumer->name, 0, 1)) }}
                </div>
                <div>
                    <div style="font-weight:700;color:#111827;font-size:16px;">{{ $consumer->name }}</div>
                    <div style="font-size:12px;color:#6b7280;">Account: {{ $consumer->account_number ?? '—' }}</div>
                </div>
            </div>
            <span class="status-badge {{ $consumer->status == 'active' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($consumer->status) }}</span>
        </div>

        <div style="padding:18px 20px;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Name</label>
                    <input type="text" readonly value="{{ $consumer->name }}" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Email</label>
                    <input type="text" readonly value="{{ $consumer->email ?? '' }}" placeholder="—" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Phone</label>
                    <input type="text" readonly value="{{ $consumer->phone ?? '' }}" placeholder="—" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Barangay</label>
                    <input type="text" readonly value="{{ $consumer->barangay?->name ?? '' }}" placeholder="—" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Account Number</label>
                    <input type="text" readonly value="{{ $consumer->account_number ?? '' }}" placeholder="—" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Current Tag Number</label>
                    <input type="text" readonly value="{{ $consumer->current_tag_number ?? '' }}" placeholder="—" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Address</label>
                    <input type="text" readonly value="{{ $consumer->address ?? '' }}" placeholder="—" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Sitio</label>
                    <input type="text" readonly value="{{ $consumer->sitio ?? '' }}" placeholder="—" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <label style="font-size:12px;color:#6b7280;">Status</label>
                    <input type="text" readonly value="{{ ucfirst($consumer->status) }}" style="padding:10px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;color:#111827;">
                </div>
            </div>
        </div>
    </div>

    <style>
        .status-badge{font-size:12px;padding:2px 8px;border-radius:999px;display:inline-block;}
        .status-badge.is-active{background:#ecfdf5;color:#065f46;}
        .status-badge.is-inactive{background:#fef3c7;color:#92400e;}
    </style>
@endsection