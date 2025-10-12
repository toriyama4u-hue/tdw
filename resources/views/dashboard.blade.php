@extends('layouts.admin')

@section('content')
    <style>
        .cards { display:grid; grid-template-columns:repeat(12,1fr); gap:16px; }
        @media (max-width: 1200px){ .cards{ grid-template-columns:repeat(8,1fr);} }
        @media (max-width: 900px){ .cards{ grid-template-columns:repeat(4,1fr);} }
        @media (max-width: 640px){ .cards{ grid-template-columns:repeat(2,1fr);} }
        .card, .tile {
            background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:20px;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        }
        .metric { grid-column: span 3; display:block; color:inherit; text-decoration:none; transition: all 0.2s; }
        .metric:hover { border-color:#d1d5db; background:#f9fafb; transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .metric .label { font-size:12px; color:#6b7280; margin-bottom:8px; display:flex; justify-content:space-between; align-items:center;}
        .metric .value { font-size:28px; font-weight:700; color:#111827; }
        .muted { color:#6b7280; font-size:12px; }
        .section-title { margin:32px 0 16px; font-size:20px; font-weight:600; color:#111827; }
        .chart-container { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:20px; margin-bottom:24px; }
        .recent-list { background:#fff; border:1px solid #e5e7eb; border-radius:12px; overflow:hidden; }
        .recent-item { padding:16px 20px; border-bottom:1px solid #f3f4f6; display:flex; justify-content:space-between; align-items:center; }
        .recent-item:last-child { border-bottom:none; }
        .recent-item .title { font-weight:500; color:#111827; }
        .recent-item .subtitle { color:#6b7280; font-size:14px; }
        .recent-item .status { font-size:12px; padding:4px 8px; border-radius:999px; }
        .status-active { background:#ecfdf5; color:#065f46; }
        .status-pending { background:#fef3c7; color:#92400e; }
        .status-paid { background:#ecfdf5; color:#065f46; }
        .status-unpaid { background:#fef2c7; color:#92400e; }
        .alert { background:#fef3c7; border:1px solid #f59e0b; border-radius:8px; padding:12px; margin-bottom:16px; }
        .alert-warning { background:#fef3c7; border-color:#f59e0b; }
        .alert-info { background:#eff6ff; border-color:#3b82f6; }
        .quick-actions { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:12px; margin-bottom:24px; }
        .action-btn { background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:16px; text-decoration:none; color:#374151; transition: all 0.2s; }
        .action-btn:hover { border-color:#6366f1; color:#6366f1; transform: translateY(-1px); }
        .action-btn .icon { width:24px; height:24px; margin-bottom:8px; }
        .welcome-msg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:#fff; border-radius:12px; padding:24px; margin-bottom:24px; }
        .welcome-msg h1 { margin:0 0 8px 0; font-size:24px; font-weight:700; }
        .welcome-msg p { margin:0; opacity:0.9; }
        .top-banner { width:100%; margin-bottom:16px; position:relative; }
        .top-banner img { width:100%; height:auto; display:block; border-radius:12px; border:1px solid #e5e7eb; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        .pst-clock { position:absolute; right:14px; top:10px; background:rgba(255,255,255,0.9); color:#111827; border:1px solid #e5e7eb; border-radius:8px; padding:6px 10px; font-size:12px; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
        .due-bill-name { color:#b91c1c; font-weight:700; }
    </style>

    <!-- Top Banner -->
    <div class="top-banner">
        <img src="{{ asset('images/top.png') }}" alt="Top Banner" />
        <span id="pstClock" class="pst-clock">Philippine Standard Time: —</span>
    </div>

    <!-- Welcome Message -->
    <div class="welcome-msg">
        <h1>Welcome back, {{ auth()->user()->name }}!</h1>
        <p>Here's what's happening with your water district management system today.</p>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        @if(in_array('consumers', $modules ?? []))
        <a href="{{ route('consumers.index') }}" class="action-btn">
            <svg viewBox="0 0 24 24" fill="none" class="icon" style="stroke:currentColor;">
                <circle cx="12" cy="8" r="3.5" />
                <path d="M5 19a7 7 0 0 1 14 0" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div style="font-weight:600;">Manage Consumers</div>
            <div style="font-size:12px; color:#6b7280;">Add, edit, and view consumer records</div>
        </a>
        @endif

        @if(in_array('water_meters', $modules ?? []))
        <a href="{{ route('water_meters.index') }}" class="action-btn">
            <svg viewBox="0 0 24 24" fill="none" class="icon" style="stroke:currentColor;">
                <path d="M12 3c4 5 6 7 6 10a6 6 0 1 1-12 0c0-3 2-5 6-10z" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div style="font-weight:600;">Water Meters</div>
            <div style="font-size:12px; color:#6b7280;">Monitor and manage water meters</div>
        </a>
        @endif

        @if(in_array('meter_readings', $modules ?? []))
        <a href="{{ route('meter_readings.index') }}" class="action-btn">
            <svg viewBox="0 0 24 24" fill="none" class="icon" style="stroke:currentColor;">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3 3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div style="font-weight:600;">Meter Readings</div>
            <div style="font-size:12px; color:#6b7280;">Record and validate readings</div>
        </a>
        @endif

        @if(in_array('billing', $modules ?? []))
        <a href="{{ route('billing.index') }}" class="action-btn">
            <svg viewBox="0 0 24 24" fill="none" class="icon" style="stroke:currentColor;">
                <path d="M8 4h7l5 5v11H8z" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M15 4v5h5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div style="font-weight:600;">Billing</div>
            <div style="font-size:12px; color:#6b7280;">Generate and manage bills</div>
        </a>
        @endif

        @if(in_array('reports', $modules ?? []))
        <a href="{{ route('reports.index') }}" class="action-btn">
            <svg viewBox="0 0 24 24" fill="none" class="icon" style="stroke:currentColor;">
                <path d="M9 19v-6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2z" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M13 17V9a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2z" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M17 15V7a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2z" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div style="font-weight:600;">Reports</div>
            <div style="font-size:12px; color:#6b7280;">Generate detailed reports</div>
        </a>
        @endif
    </div>

    <!-- Key Metrics -->
    <div class="section-title">System Overview</div>
    <div class="cards">
        <a href="{{ route('consumers.index') }}" class="metric card">
            <div class="label">
                <span>Total Consumers</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <circle cx="12" cy="8" r="3.5" />
                    <path d="M5 19a7 7 0 0 1 14 0" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value">{{ number_format($metrics['total_consumers_active_with_meters'] ?? 0) }}</div>
            <div class="muted">Active consumers with meters</div>
        </a>

        <a href="{{ route('water_meters.index') }}" class="metric card">
            <div class="label">
                <span>Water Meters</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <path d="M12 3c4 5 6 7 6 10a6 6 0 1 1-12 0c0-3 2-5 6-10z" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value">{{ number_format($metrics['total_water_meters_active'] ?? 0) }}</div>
            <div class="muted">Active water meters installed</div>
        </a>

        <a href="{{ route('meter_readings.index') }}" class="metric card">
            <div class="label">
                <span>Meter Readings</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 7v5l3 3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value">{{ number_format($metrics['total_meter_readings_validated'] ?? 0) }}</div>
            <div class="muted">Validated readings</div>
        </a>

        <div class="metric card">
            <div class="label">
                <span>Latest Upload</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <path d="M12 2v6l4 2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="12" cy="14" r="8"/>
                </svg>
            </div>
            <div class="value">{{ number_format($metrics['latest_uploaded_readings_count'] ?? 0) }}</div>
            <div class="muted">{{ $metrics['latest_uploaded_readings_date'] ? \Carbon\Carbon::parse($metrics['latest_uploaded_readings_date'])->format('M d, Y') : 'No recent uploads' }}</div>
        </div>
    </div>

    <div class="section-title">Trends</div>
    <div class="chart-container"></div>

    <!-- Billing Overview -->
    <div class="section-title">Billing Overview</div>
    <div class="cards">
        <div class="metric card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
            <div class="label" style="color: rgba(255,255,255,0.8);">
                <span>Paid Bills</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:currentColor;">
                    <path d="M9 12l2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M21 12c0 4.97-4.03 9-9 9s-9-4.03-9-9 4.03-9 9-9 9 4.03 9 9z" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value" style="color: white;">{{ number_format($billing['paid']['count'] ?? 0) }}</div>
            <div class="muted" style="color: rgba(255,255,255,0.8);">₱{{ number_format($billing['paid']['amount'] ?? 0, 2) }}</div>
        </div>

        <div class="metric card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
            <div class="label" style="color: rgba(255,255,255,0.8);">
                <span>Unpaid Bills</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:currentColor;">
                    <path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value" style="color: white;">{{ number_format($billing['unpaid']['count'] ?? 0) }}</div>
            <div class="muted" style="color: rgba(255,255,255,0.8);">₱{{ number_format($billing['unpaid']['amount'] ?? 0, 2) }}</div>
        </div>

        <div class="metric card">
            <div class="label">
                <span>Total Billed</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <path d="M12 1v22m11-11H1" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value">₱{{ number_format($billing['billed_total'] ?? 0, 2) }}</div>
            <div class="muted">Total billing amount</div>
        </div>
    </div>

    <!-- User Accounts -->
    <div class="section-title">User Accounts</div>
    <div class="cards">
        <div class="metric card">
            <div class="label">
                <span>Administrators</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
            </div>
            <div class="value">{{ number_format($users['admins'] ?? 0) }}</div>
            <div class="muted">System administrators</div>
        </div>

        <div class="metric card">
            <div class="label">
                <span>Staff</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <path d="M17 20h5v-2a3 3 0 0 0-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 0 1 5.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 0 1 9.288 0M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0zm6 3a2 2 0 1 1-4 0 2 2 0 0 1 4 0zM7 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0z" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value">{{ number_format($users['staff'] ?? 0) }}</div>
            <div class="muted">Support staff members</div>
        </div>

        <div class="metric card">
            <div class="label">
                <span>Meter Readers</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value">{{ number_format($users['meter_readers'] ?? 0) }}</div>
            <div class="muted">Field meter readers</div>
        </div>

        <div class="metric card">
            <div class="label">
                <span>Consumers</span>
                <svg viewBox="0 0 24 24" fill="none" style="width:16px;height:16px;stroke:#6b7280;">
                    <path d="M17 20h5v-2a3 3 0 0 0-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 0 1 5.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 0 1 9.288 0M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0zm6 3a2 2 0 1 1-4 0 2 2 0 0 1 4 0zM7 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0z" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="value">{{ number_format($users['consumers'] ?? 0) }}</div>
            <div class="muted">Registered consumers</div>
        </div>
    </div>

    <!-- Alerts -->
    @if(!empty($alerts['pending_meter_readings']) || !empty($alerts['overdue_bills']))
    <div id="alerts" class="section-title">Alerts & Notifications</div>
    @if($alerts['pending_meter_readings'] ?? 0 > 0)
    <div class="alert alert-warning">
        <strong>Pending Meter Readings:</strong> {{ $alerts['pending_meter_readings'] }} readings awaiting validation.
        <a href="{{ route('meter_readings.index') }}" style="color:#92400e;text-decoration:underline;">Review now</a>
    </div>
    @endif
    @if($alerts['overdue_bills'] ?? 0 > 0)
    <div class="alert alert-warning">
        <strong>Overdue Bills:</strong> {{ $alerts['overdue_bills'] }} bills are past due date.
        <a href="{{ route('billing.index') }}" style="color:#92400e;text-decoration:underline;">View details</a>
    </div>
    @endif
    @endif

    <!-- Recent Activity -->
    <div class="section-title">Recent Activity</div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(400px,1fr)); gap:24px;">
        <!-- Recent Meter Readings -->
        <div class="recent-list">
            <div style="padding:16px 20px; background:#f9fafb; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Latest Meter Readings</h3>
                <span class="muted" style="font-size:12px;">Page {{ (int)($recent['readings_page'] ?? 1) }}</span>
            </div>
            @forelse($recent['readings'] ?? [] as $reading)
            <div class="recent-item">
                <div>
                    <div class="title">{{ $reading->consumer->name ?? 'Unknown' }}</div>
                    <div class="subtitle">{{ $reading->reading_date->format('M d, Y') }} • {{ number_format((float) $reading->volume, 0, '.', '') }} m³</div>
                </div>
                <span class="status status-{{ $reading->status == 'validated' ? 'active' : 'pending' }}">
                    {{ ucfirst($reading->status) }}
                </span>
            </div>
            @empty
            <div class="recent-item">
                <div class="title">No recent readings</div>
                <div class="subtitle">Meter readings will appear here</div>
            </div>
            @endforelse
        </div>

        @php
            $rp = (int)($recent['readings_page'] ?? 1);
            $rpPrev = max(1, $rp - 1);
            $rpNext = $rp + 1;
            $hasPrev = !empty($recent['readings_has_prev']);
            $hasNext = !empty($recent['readings_has_next']);
        @endphp
        @if($hasPrev || $hasNext)
        <nav role="navigation" aria-label="Latest meter readings pagination" style="margin-top:8px;">
            <ul class="pagination" style="display:flex;gap:8px;list-style:none;padding:0;margin:0;">
                <li>
                    @if($hasPrev)
                        <a href="{{ route('dashboard', ['ra_page' => $rpPrev]) }}" rel="prev" data-pjax="1" class="btn btn-sm">Previous</a>
                    @else
                        <span class="btn btn-sm" style="opacity:.5;pointer-events:none;">Previous</span>
                    @endif
                </li>
                <li class="muted" style="display:flex;align-items:center;">Page {{ $rp }}</li>
                <li>
                    @if($hasNext)
                        <a href="{{ route('dashboard', ['ra_page' => $rpNext]) }}" rel="next" data-pjax="1" class="btn btn-sm">Next</a>
                    @else
                        <span class="btn btn-sm" style="opacity:.5;pointer-events:none;">Next</span>
                    @endif
                </li>
            </ul>
        </nav>
        @endif

        <!-- Recent Bills -->
        <div class="recent-list">
            <div style="padding:16px 20px; background:#f9fafb; border-bottom:1px solid #e5e7eb;">
                <h3 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Recent Bills</h3>
            </div>
            @forelse($recent['bills'] ?? [] as $bill)
            @php
                $dueDate = $bill->due_date ? \Illuminate\Support\Carbon::parse($bill->due_date) : null;
                $today = \Illuminate\Support\Carbon::today();
                $isUnpaidish = in_array(($bill->status ?? ''), ['unpaid','partial'], true);
                $isDueOrOverdue = $isUnpaidish && $dueDate && $dueDate->lte($today);
                $isDueToday = $isDueOrOverdue && $dueDate->isSameDay($today);
            @endphp
            <div class="recent-item">
                <div>
                    <div class="title {{ $isDueOrOverdue ? 'due-bill-name' : '' }}">
                        {{ $bill->consumer->name ?? 'Unknown' }}
                        @if($isDueOrOverdue)
                            <span style="margin-left:8px;font-size:11px;padding:2px 6px;border-radius:999px;background:#fee2e2;color:#991b1b;border:1px solid #fecaca;">
                                {{ $isDueToday ? 'Due today' : 'Overdue' }}
                            </span>
                        @endif
                    </div>
                    <div class="subtitle">
                        {{ $bill->billing_month->format('M Y') }} • ₱{{ number_format($bill->amount, 2) }}
                        @if($bill->due_date)
                            <span style="margin-left:6px;color:#6b7280;">Due: {{ \Illuminate\Support\Carbon::parse($bill->due_date)->toFormattedDateString() }}</span>
                        @endif
                    </div>
                </div>
                <span class="status status-{{ $bill->status == 'paid' ? 'paid' : 'unpaid' }}">
                    {{ ucfirst($bill->status) }}
                </span>
            </div>
            @empty
            <div class="recent-item">
                <div class="title">No recent bills</div>
                <div class="subtitle">Generated bills will appear here</div>
            </div>
            @endforelse
        </div>

        <!-- Recent Payments -->
        <div class="recent-list">
            <div style="padding:16px 20px; background:#f9fafb; border-bottom:1px solid #e5e7eb;">
                <h3 style="margin:0; font-size:16px; font-weight:600; color:#111827;">Recent Payments</h3>
            </div>
            @forelse($recent['payments'] ?? [] as $payment)
            <div class="recent-item">
                <div>
                    <div class="title">{{ $payment->bill->consumer->name ?? 'Unknown' }}</div>
                    <div class="subtitle">{{ $payment->paid_at?->format('M d, Y') ?? $payment->created_at->format('M d, Y') }} • ₱{{ number_format($payment->amount, 2) }}</div>
                </div>
                <span class="status status-{{ $payment->status == 'completed' ? 'paid' : 'pending' }}">
                    {{ ucfirst($payment->status) }}
                </span>
            </div>
            @empty
            <div class="recent-item">
                <div class="title">No recent payments</div>
                <div class="subtitle">Payment records will appear here</div>
            </div>
            @endforelse
        </div>
    </div>

    <script>
        // Live Philippine Standard Time clock (Asia/Manila)
        document.addEventListener('DOMContentLoaded', function () {
            const clockEl = document.getElementById('pstClock');
            if (!clockEl) return;

            function tick() {
                const now = new Date();
                const dateStr = new Intl.DateTimeFormat('en-US', {
                    timeZone: 'Asia/Manila',
                    weekday: 'long',
                    month: 'long',
                    day: 'numeric',
                    year: 'numeric'
                }).format(now);
                const timeStr = new Intl.DateTimeFormat('en-US', {
                    timeZone: 'Asia/Manila',
                    hour: 'numeric',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                }).format(now);
                clockEl.textContent = `Philippine Standard Time: ${dateStr}, ${timeStr}`;
            }

            tick();
            setInterval(tick, 1000);
        });
    </script>

    <script id="chart-data" type="application/json">@json($chart)</script>
    <!-- Charts are initialized by admin layout via window.initPageWidgets() -->
@endsection
