@extends('layouts.admin')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Notifications</h1>
        <a href="{{ route('dashboard') }}" style="color:#6b7280;text-decoration:none;">← Back to Dashboard</a>
    </div>

    <style>
        .sev-dot{display:inline-block;width:10px;height:10px;border-radius:999px}
        .sev-dot[data-severity="high"]{background:#ef4444}
        .sev-dot[data-severity="medium"]{background:#f59e0b}
        .sev-dot[data-severity="low"]{background:#10b981}
    </style>

    <div style="display:flex;gap:12px;align-items:center;margin-bottom:12px;">
        <div style="font-size:14px;color:#6b7280;">Session acknowledgements hide items temporarily.</div>
        @if(($items ?? collect())->count() > 0)
        <form method="POST" action="{{ route('notifications.ack_all') }}">
            @csrf
            @foreach($items as $__i)
                <input type="hidden" name="keys[]" value="{{ $__i['key'] }}">
            @endforeach
            <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:pointer;">
                Mark All as Read
            </button>
        </form>
        @endif
    </div>

    @if(session('status'))
        <div style="background:#ecfeff;border:1px solid #67e8f9;color:#0c4a6e;padding:10px 12px;border-radius:8px;margin-bottom:12px;">
            {{ session('status') }}
        </div>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:12px;">
        @forelse($items as $n)
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                    <span class="sev-dot" data-severity="{{ $n['severity'] }}" aria-hidden="true"></span>
                    <div style="font-weight:600;color:#111827;">{{ $n['title'] }}</div>
                    @if(($n['count'] ?? 0) > 0)
                        <span style="margin-left:auto;background:#111827;color:#fff;border-radius:999px;padding:2px 8px;font-size:12px;">
                            {{ $n['count'] }}
                        </span>
                    @endif
                </div>
                <div style="color:#374151;font-size:14px;margin-bottom:10px;">
                    {{ $n['message'] }}
                </div>
                <div style="display:flex;gap:8px;">
                    @if(!empty($n['link']))
                        <a href="{{ $n['link'] }}" style="display:inline-flex;align-items:center;gap:6px;background:#f9fafb;border:1px solid #e5e7eb;color:#111827;padding:8px 12px;border-radius:8px;text-decoration:none;">
                            View
                        </a>
                    @endif
                    <form method="POST" action="{{ route('notifications.ack') }}">
                        @csrf
                        <input type="hidden" name="key" value="{{ $n['key'] }}">
                        <button type="submit" style="background:#4f46e5;color:#fff;border:none;padding:8px 12px;border-radius:8px;cursor:pointer;">
                            Mark as Read
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:24px;text-align:center;color:#6b7280;">
                No notifications at the moment.
            </div>
        @endforelse
    </div>
@endsection