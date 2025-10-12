@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Payments Archive</h1>
        <a href="{{ route('records.index') }}" style="color:#6b7280;text-decoration:none;">← Back to Records</a>
    </div>

    <form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Consumer name or method..." style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Status</label>
                <select name="status" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">All Status</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Search</button>
            <a href="{{ route('records.payments') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Clear</a>
            <a href="{{ route('records.payments', array_merge(request()->query(), ['export' => '1'])) }}" style="background:#10b981;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Export CSV</a>
        </div>
    </form>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead style="background:#f9fafb;">
                <tr>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">ID</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Consumer</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Amount</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Method</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Paid At</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Created</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $payment->id }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $payment->bill->consumer?->name ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">₱{{ number_format($payment->amount ?? 0, 2) }}</td>
                        <td style="padding:12px;">
                            @php
                                $ok = ($payment->status ?? '') === 'completed';
                                $classes = $ok ? 'bg-[#ecfdf5] text-[#065f46]' : 'bg-[#fef3c7] text-[#92400e]';
                            @endphp
                            <span class="{{ $classes }}" style="font-size:12px;padding:2px 8px;border-radius:999px;">{{ ucfirst($payment->status ?? 'unknown') }}</span>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $payment->method ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $payment->paid_at?->format('M d, Y H:i') ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#6b7280;">{{ $payment->created_at?->format('M d, Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding:24px;text-align:center;color:#6b7280;">No payments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;">
        {{ $payments->appends(request()->query())->links() }}
    </div>
@endsection