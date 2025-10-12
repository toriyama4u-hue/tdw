@extends('layouts.admin')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Process Payment</h1>
    <a href="{{ route('records.index') }}" style="color:#6b7280;text-decoration:none;">← Back to Records</a>
</div>

<!-- Search Form -->
<form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
        <div>
            <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search Consumer</label>
            <input type="text" name="q" value="{{ $q }}" placeholder="Name, account number, or tag number..." style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
        </div>
    </div>
    <div style="display:flex;gap:8px;">
        <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Search</button>
        <a href="{{ route('admin.payments.select_consumer') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Clear</a>
    </div>
</form>

<!-- Consumers List -->
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
    <table style="width:100%;border-collapse:collapse;">
        <thead style="background:#f9fafb;">
            <tr>
                <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Consumer Name</th>
                <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Account Number</th>
                <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Tag Number</th>
                <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($consumers as $consumer)
                <tr style="border-bottom:1px solid #f3f4f6;">
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->name }}</td>
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->account_number ?? '—' }}</td>
                    <td style="padding:12px;font-size:14px;color:#374151;">{{ $consumer->current_tag_number ?? '—' }}</td>
                    <td style="padding:12px;">
                        @php
                            $hasUnpaid = $hasUnpaidBills[$consumer->id] ?? false;
                            $statusClasses = $hasUnpaid ? 'bg-green-50 text-green-700' : 'bg-gray-50 text-gray-700';
                        @endphp
                        <span class="{{ $statusClasses }}" style="font-size:12px;padding:2px 8px;border-radius:999px;">
                            {{ $hasUnpaid ? 'Has Unpaid Bills' : 'No Unpaid Bills' }}
                        </span>
                    </td>
                    <td style="padding:12px;">
                        @if($hasUnpaidBills[$consumer->id] ?? false)
                            <a href="{{ route('admin.payments.create', ['consumer' => $consumer->id]) }}"
                               style="background:#10b981;color:#fff;text-decoration:none;padding:6px 12px;border-radius:4px;font-size:12px;">
                                Process Payment
                            </a>
                        @else
                            <span style="color:#6b7280;font-size:12px;">No unpaid bills</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="padding:24px;text-align:center;color:#6b7280;">
                        @if($q)
                            No consumers found matching "{{ $q }}".
                        @else
                            No consumers found.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Pagination -->
<div style="margin-top:16px;">
    {{ $consumers->appends(request()->query())->links() }}
</div>
@endsection
