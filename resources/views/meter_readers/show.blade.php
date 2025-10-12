@extends('layouts.admin')

@section('content')
    <div class="toolbar">
        <h1 class="page-title">{{ $reader->name }}</h1>
        <div class="stack">
            <a href="{{ route('meter-readers.index') }}" class="btn btn-ghost">← Back</a>
            <a href="{{ route('meter-readers.edit', $reader) }}" class="btn">Edit</a>
            @if(($reader->status ?? '') !== 'inactive')
            <form method="POST" action="{{ route('meter_readers.deactivate', $reader) }}" onsubmit="return confirm('Deactivate this reader? This will close all active meter assignments.');">
                @csrf
                <button type="submit" class="btn btn-danger">Deactivate</button>
            </form>
            @endif
        </div>
    </div>
    <div class="stack" style="margin-bottom:12px;">
        <a href="#overview" class="btn btn-ghost btn-sm">Overview</a>
        <a href="#coverage" class="btn btn-ghost btn-sm">Coverage</a>
        <a href="#assign" class="btn btn-ghost btn-sm">Assign</a>
        <a href="#active" class="btn btn-ghost btn-sm">Active Assignments</a>
    </div>

    @if(session('success'))
        <div style="background:#ecfeff;border:1px solid #67e8f9;color:#0c4a6e;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background:#fef2f2;border:1px solid #fecaca;color:#7f1d1d;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            {{ session('error') }}
        </div>
    @endif
    @if(session('warning'))
        <div style="background:#fffbeb;border:1px solid #fde68a;color:#7c2d12;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            {{ session('warning') }}
        </div>
    @endif
    @if ($errors->any())
        <div style="background:#fff7ed;border:1px solid #fdba74;color:#7c2d12;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            <ul style="margin:0 0 0 18px;padding:0;">
                @foreach ($errors->all() as $error)
                    <li style="margin:2px 0;">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div id="overview" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:16px;">
        <!-- Profile details -->
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;">
            <div style="font-weight:600;color:#111827;margin-bottom:8px;">Profile</div>
            <div style="display:grid;grid-template-columns:140px 1fr;gap:8px;font-size:14px;color:#374151;">
                <div>Name</div><div>{{ $reader->name }}</div>
                <div>Contact</div><div>{{ $reader->contact_number ?? '—' }}</div>
                <div>Status</div>
                <div>
                    @php
                        $isActive = ($reader->status ?? 'inactive') === 'active';
                        $label = ucfirst($reader->status ?? 'inactive');
                    @endphp
                    @if($isActive)
                        <span style="font-size:12px;padding:2px 8px;border-radius:999px;background:#ecfdf5;color:#065f46;">{{ $label }}</span>
                    @else
                        <span style="font-size:12px;padding:2px 8px;border-radius:999px;background:#fee2e2;color:#991b1b;">{{ $label }}</span>
                    @endif
                </div>
                <div>Last Login</div><div>{{ $reader->last_login_at?->format('Y-m-d H:i') ?? '—' }}</div>
            </div>
        </div>

        <!-- Performance -->
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;">
            <div style="font-weight:600;color:#111827;margin-bottom:8px;">Performance</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:12px;">
                    <div style="color:#6b7280;font-size:12px;">Submitted Readings</div>
                    <div style="font-size:20px;font-weight:700;color:#111827;">{{ $submittedCount }}</div>
                </div>
                <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:12px;">
                    <div style="color:#6b7280;font-size:12px;">Pending Readings</div>
                    <div style="font-size:20px;font-weight:700;color:#111827;">{{ $pendingCount }}</div>
                </div>
                <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:12px;grid-column:1/-1;">
                    <div style="color:#6b7280;font-size:12px;">Last Submission</div>
                    <div style="font-size:14px;color:#111827;">
                        {{ $lastSubmission?->reading_date?->format('Y-m-d') ?? '—' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:16px;">
        <!-- Barangay coverage -->
        <div id="coverage" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <div style="font-weight:600;color:#111827;">Assigned Barangays</div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                @forelse($reader->barangays as $b)
                    <div style="display:flex;gap:8px;align-items:center;margin-bottom:4px;">
                        <a href="{{ route('records.barangays.show', $b) }}" style="color:#4f46e5;text-decoration:none;">{{ $b->name }}</a>
                        <form method="POST" action="{{ route('meter_readers.barangays.detach', [$reader, $b]) }}"
                              onsubmit="return confirm('Detach barangay {{ $b->name }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Detach"
                                    style="background:#f1f5f9;color:#111827;border:1px solid #e5e7eb;padding:4px 8px;border-radius:999px;cursor:pointer;font-size:12px;">
                                ✕
                            </button>
                        </form>
                    </div>
                @empty
                    <div style="color:#6b7280;">No barangays assigned.</div>
                @endforelse
            </div>

            @php
                $__allBarangays = \App\Models\Barangay::orderBy('name')->get(['id','name']);
                $__assignedIds = $reader->barangays->pluck('id')->all();
            @endphp

            <form method="POST" action="{{ route('meter_readers.barangays.attach', $reader) }}">
                @csrf
                <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">Attach Barangays</label>
                <select name="barangay_ids[]" multiple size="5" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;margin-bottom:8px;">
                    @foreach($__allBarangays as $b)
                        @if(!in_array($b->id, $__assignedIds))
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endif
                    @endforeach
                </select>
                <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:pointer;">Attach Selected</button>
            </form>
        </div>

        <!-- Assign from Available (within reader's barangays) -->
        <div id="assign" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;">
            <div style="font-weight:600;color:#111827;margin-bottom:8px;">Assign from Available (Coverage)</div>

            @php
                $canAssignAvailable = (($reader->status ?? '') === 'active') && $reader->barangays->isNotEmpty();
                $availableCount = isset($availableMeters) ? $availableMeters->count() : 0;
            @endphp

            @if(!$canAssignAvailable)
                <div style="background:#fffbeb;border:1px solid #fde68a;color:#7c2d12;padding:10px 12px;border-radius:8px;">
                    @if(($reader->status ?? '') !== 'active')
                        This reader is inactive. Reactivate to assign meters.
                    @elseif($reader->barangays->isEmpty())
                        No barangays attached to this reader. Attach barangays first to see available meters.
                    @endif
                </div>
            @elseif($availableCount === 0)
                <div style="color:#6b7280;">No available meters within this reader’s barangay coverage.</div>
            @else
                <form method="POST" action="{{ route('meter_readers.assign_from_available', $reader) }}">
                    @csrf
                    <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;">
                        Select Meters (unassigned within coverage) — {{ number_format($availableCount) }} found
                    </label>
                    <select name="water_meter_ids[]" multiple size="10"
                            style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;margin-bottom:8px;">
                        @foreach($availableMeters as $m)
                            @php
                                $tag = $m->tag_number ?: 'No tag';
                                $sn  = $m->serial_number ?: '—';
                                $cn  = $m->consumer?->name ?? '—';
                            @endphp
                            <option value="{{ $m->id }}">
                                {{ $tag }} — SN: {{ $sn }} — {{ $cn }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" style="background:#10b981;color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:pointer;">
                        Assign Selected
                    </button>
                    <div style="color:#6b7280;font-size:12px;margin-top:8px;">
                        Only meters whose consumers are in the reader’s assigned barangays are listed. Existing active
                        assignments (if any) on selected meters will be closed automatically.
                    </div>
                </form>
            @endif
        </div>
    </div>

    <!-- Active Assignments -->
    <div id="active" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <div style="font-weight:600;color:#111827;">Active Meter Assignments</div>
            <a href="{{ route('meter_readings.index', ['search' => $reader->name]) }}" style="color:#4f46e5;text-decoration:none;font-size:14px;">View Readings</a>
        </div>
        <div style="overflow:auto;">
            <table class="table" style="min-width:720px;">
                <thead style="background:#f9fafb;">
                    <tr>
                        <th style="padding:10px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Tag Number</th>
                        <th style="padding:10px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Serial Number</th>
                        <th style="padding:10px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Consumer</th>
                        <th style="padding:10px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Start</th>
                        <th style="padding:10px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activeAssignments as $a)
                        <tr style="border-bottom:1px solid #f3f4f6;">
                            <td style="padding:10px;font-size:14px;color:#374151;">
                                {{ $a->waterMeter?->tag_number ?? '—' }}
                                @if($a->waterMeter?->tag_number)
                                    <a href="{{ route('water_meters.index', ['search' => $a->waterMeter->tag_number]) }}"
                                       style="color:#4f46e5;text-decoration:none;font-size:12px;margin-left:6px;">View Meter</a>
                                @endif
                            </td>
                            <td style="padding:10px;font-size:14px;color:#374151;">{{ $a->waterMeter?->serial_number ?? '—' }}</td>
                            <td style="padding:10px;font-size:14px;color:#374151;">{{ $a->waterMeter?->consumer?->name ?? '—' }}</td>
                            <td style="padding:10px;font-size:14px;color:#374151;">{{ $a->start_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td style="padding:10px;">
                                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                    <form method="POST" action="{{ route('meter_readers.assignments.close', [$reader, $a]) }}"
                                          onsubmit="return confirm('End assignment?');">
                                        @csrf
                                        <button type="submit" style="background:#fde68a;color:#78350f;border:none;padding:6px 10px;border-radius:6px;cursor:pointer;">End</button>
                                    </form>
                                    <form method="POST" action="{{ route('meter_readers.assignments.unassign', [$reader, $a]) }}"
                                          onsubmit="return confirm('End assignment (history kept)?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="background:#fee2e2;color:#991b1b;border:none;padding:6px 10px;border-radius:6px;cursor:pointer;">Remove</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:16px;text-align:center;color:#6b7280;">No active meter assignments.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection