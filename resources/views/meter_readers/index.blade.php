@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Meter Readers</h1>
        <a href="{{ route('meter-readers.create') }}" style="background:#4f46e5;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">+ Add Meter Reader</a>
    </div>

    @if(session('success'))
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;padding:12px;margin-bottom:16px;color:#065f46;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:12px;margin-bottom:16px;color:#dc2626;">{{ session('error') }}</div>
    @endif
    @if(session('warning'))
        <div style="background:#fef3c7;border:1px solid #fde68a;border-radius:8px;padding:12px;margin-bottom:16px;color:#92400e;">{{ session('warning') }}</div>
    @endif

    <form method="GET" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or contact..." style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Barangay</label>
                <select name="barangay_id" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">All Barangays</option>
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}" {{ (string)$b->id === (string)request('barangay_id') ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Meter Tag</label>
                <input type="text" name="tag" value="{{ request('tag') }}" placeholder="Tag Number..." style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Status</label>
                <select name="status" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">All</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Filter</button>
            <a href="{{ route('meter-readers.index') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:8px 16px;border-radius:4px;">Clear</a>
        </div>
    </form>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <div style="overflow:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:900px;">
                <thead style="background:#f9fafb;">
                    <tr>
                        <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Reader ID</th>
                        <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Full Name</th>
                        <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Contact Number</th>
                        <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Assigned Barangay(s)</th>
                        <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;"># Meters Assigned</th>
                        <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                        <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;width:240px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($readers as $r)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $r->id }}</td>
                        <td style="padding:12px;font-size:14px;color:#111827;font-weight:500;">{{ $r->name }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">{{ $r->contact_number ?? '—' }}</td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            @php $bn = $r->barangays->pluck('name')->all(); @endphp
                            @if(empty($bn))
                                —
                            @else
                                {{ implode(', ', $bn) }}
                            @endif
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            {{ $r->active_assignments_count ?? 0 }}
                        </td>
                        <td style="padding:12px;">
                            @php
                                $isActive = ($r->status ?? 'inactive') === 'active';
                                $label = ucfirst($r->status ?? 'inactive');
                            @endphp
                            @if($isActive)
                                <span style="font-size:12px;padding:2px 8px;border-radius:999px;background:#ecfdf5;color:#065f46;">{{ $label }}</span>
                            @else
                                <span style="font-size:12px;padding:2px 8px;border-radius:999px;background:#fef3c7;color:#92400e;">{{ $label }}</span>
                            @endif
                        </td>
                        <td style="padding:12px;">
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a href="{{ route('meter-readers.show', $r) }}" style="background:#6b7280; color:#fff; text-decoration:none; padding:6px 12px; border-radius:6px; font-size:12px; display:inline-flex; align-items:center; gap:6px; min-width:65px; justify-content:center;">
                                    <svg viewBox="0 0 24 24" fill="none" style="width:14px;height:14px; stroke:currentColor;">
                                        <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    View
                                </a>
                                <a href="{{ route('meter-readers.edit', $r) }}" style="background:#10b981; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; min-width:85px; justify-content:center; width:85px;">
                                    <svg viewBox="0 0 24 24" fill="none" style="width:14px;height:14px; stroke:currentColor;">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    Edit
                                </a>
                                @if(($r->status ?? '') !== 'inactive')
                                <form method="POST" action="{{ route('meter_readers.deactivate', $r) }}" onsubmit="return confirm('Deactivate this reader? Active assignments will be closed.');" style="display:inline;">
                                    @csrf
                                    <button type="submit" style="background:#dc2626; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:12px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; min-width:85px; justify-content:center; width:85px;">
                                        <svg viewBox="0 0 24 24" fill="none" style="width:14px;height:14px; stroke:currentColor;">
                                            <path d="M9 12l2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M21 12c0 4.97-4.03 9-9 9s-9-4.03-9-9 4.03-9 9-9 9 4.03 9 9z" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        Deactivate
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding:24px;text-align:center;color:#6b7280;">No meter readers found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:16px;">
        {{ $readers->links() }}
    </div>
@endsection
