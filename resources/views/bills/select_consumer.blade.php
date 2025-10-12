@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:700;color:#111827;">Issue Bill: Select Consumer</h1>
        <div style="display:flex;gap:8px;align-items:center;">
            <a href="{{ route('records.bills') }}" style="color:#6b7280;text-decoration:none;">← Back to Bills</a>
        </div>
    </div>

    <form method="GET" action="{{ route('bills.select_consumer') }}" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="q" value="{{ $q }}" placeholder="Search by name, account number, or tag number..." style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
                <div style="font-size:12px;color:#6b7280;margin-top:4px;">Only consumers with issued Account Number and Tag Number are listed.</div>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 16px;border-radius:8px;cursor:pointer;">Search</button>
            <a href="{{ route('bills.select_consumer') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 16px;border-radius:8px;">Clear</a>
        </div>
    </form>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead style="background:#f9fafb;">
                <tr>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">ID</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Name</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Account #</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Current Tag #</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Barangay</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($consumers as $c)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->id }}</td>
                        <td style="padding:12px;font-size:14px;color:#111827;font-weight:600;">
                            {{ $c->name }}
                            <div style="font-size:12px;color:#6b7280;">{{ $c->email ?? '—' }}</div>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->account_number ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->current_tag_number ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $c->barangay->name ?? '—' }}</td>
                        <td style="padding:12px;">
                            <span class="{{ ($c->status ?? 'inactive') === 'active' ? 'bg-[#ecfdf5] text-[#065f46]' : 'bg-[#fef3c7] text-[#92400e]' }}" style="font-size:12px;padding:2px 8px;border-radius:999px;">
                                {{ ucfirst($c->status ?? 'inactive') }}
                            </span>
                        </td>
                        <td style="padding:12px;">
                            @php($e = $eligibility[$c->id] ?? null)
                            @if($e && ($e['eligible'] ?? false))
                                <a href="{{ route('bills.create', ['consumer' => $c->id]) }}"
                                   style="background:#4f46e5;color:#fff;text-decoration:none;padding:8px 12px;border-radius:8px;">
                                    Select
                                </a>
                            @else
                                <button type="button" disabled
                                        style="background:#9ca3af;color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:not-allowed;opacity:.8;">
                                    Ineligible
                                </button>
                                <div style="margin-top:6px;font-size:12px;color:#6b7280;">
                                    {{ implode('; ', $e['reasons'] ?? ['Not eligible for billing this month']) }}
                                    <div style="margin-top:4px;display:flex;gap:8px;flex-wrap:wrap;">
                                        @php($reasonsText = implode(' ', $e['reasons'] ?? []))
                                        @if(stripos($reasonsText, 'Missing Account') !== false || stripos($reasonsText, 'Tag Number') !== false)
                                            <a href="{{ route('consumers.issue_ids.form', $c->id) }}" style="text-decoration:none;color:#4f46e5;">Assign IDs</a>
                                        @endif
                                        @if(stripos($reasonsText, 'No Approved reading') !== false)
                                            <a href="{{ route('readings.manual.create', ['consumer' => $c->id]) }}" style="text-decoration:none;color:#4f46e5;">Add Reading</a>
                                        @endif
                                        @if(stripos($reasonsText, 'Already billed') !== false)
                                            <a href="{{ route('records.bills', ['q' => $c->account_number]) }}" style="text-decoration:none;color:#4f46e5;">View Bills</a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </td>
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
        {{ $consumers->links() }}
    </div>
@endsection