@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Consumers Archive</h1>
        <a href="{{ route('records.index') }}" style="color:#6b7280;text-decoration:none;">← Back to Records</a>
    </div>

    @if(isset($debugInfo))
    <div style="background:#f0f9ff;border:1px solid #0ea5e9;border-radius:8px;padding:12px;margin-bottom:16px;">
        <h3 style="margin:0 0 8px 0;font-size:14px;font-weight:600;color:#0c4a6e;">Debug Information</h3>
        <div style="font-size:12px;color:#0c4a6e;">
            <strong>Admin Consumers:</strong> {{ $debugInfo['total_admin_consumers'] }} |
            <strong>Consumer Role Users:</strong> {{ $debugInfo['total_users_with_consumer_role'] }} |
            <strong>Last Check:</strong> {{ $debugInfo['last_sync_check'] }}
        </div>
    </div>
    @endif

    <form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, email, phone..." style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Status</label>
                <select name="status" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Barangay</label>
                <select name="barangay_id" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">All Barangays</option>
                    @foreach(\App\Models\Barangay::all() as $barangay)
                        <option value="{{ $barangay->id }}" {{ request('barangay_id') == $barangay->id ? 'selected' : '' }}>{{ $barangay->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Search</button>
            <a href="{{ route('records.consumers') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Clear</a>
            <a href="{{ route('records.consumers', array_merge(request()->query(), ['export' => '1'])) }}" style="background:#10b981;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Export CSV</a>
        </div>
    </form>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead style="background:#f9fafb;">
                <tr>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">ID</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Name</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Email</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Phone</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Barangay</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Created</th>
                </tr>
            </thead>
            <tbody>
                @forelse($consumers as $consumer)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->id }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->name }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->email ?: '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->phone ?: '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->barangay?->name ?: '—' }}</td>
                        <td style="padding:12px;">
                            <span class="{{ $consumer->status == 'active' ? 'bg-[#ecfdf5] text-[#065f46]' : 'bg-[#fef3c7] text-[#92400e]' }}" style="font-size:12px;padding:2px 8px;border-radius:999px;">
                                {{ ucfirst($consumer->status) }}
                            </span>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#6b7280;">{{ $consumer->created_at->format('M d, Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding:24px;text-align:center;color:#6b7280;">No consumers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;">
        {{ $consumers->appends(request()->query())->links() }}
    </div>
@endsection
