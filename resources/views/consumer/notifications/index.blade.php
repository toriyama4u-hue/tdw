@extends('layouts.Consumer')

@section('title', 'Notifications')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-semibold text-gray-900">Notifications</h1>
    <p class="text-sm text-gray-600">Billing reminders, usage alerts, and recent updates</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="card">
        <div class="text-sm text-gray-500">This Month Consumption</div>
        <div class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format((float) ($currentConsumption ?? 0), 0) }} m³</div>
        <div class="mt-1 text-xs text-gray-500">Sum of readings this month</div>
    </div>
    <div class="card">
        <div class="text-sm text-gray-500">Last Month Consumption</div>
        <div class="mt-2 text-2xl font-semibold text-gray-900">{{ number_format((float) ($previousConsumption ?? 0), 0) }} m³</div>
        <div class="mt-1 text-xs text-gray-500">Sum of readings last month</div>
    </div>
</div>

<div class="card p-0">
    <div class="px-4 py-3 border-b border-gray-100">
        <h2 class="text-base font-semibold text-gray-900">Recent Notifications</h2>
    </div>

    <ul id="notif-list" role="list" class="divide-y divide-gray-100">
        @forelse ($notifications as $n)
            <li class="px-4 py-4" @if(($n['type'] ?? null) === 'admin_announcement') data-type="admin_announcement" data-annid="{{ $n['id'] ?? '' }}" @endif>
                <div class="flex items-start gap-3">
                    @php
                        $badge = match($n['severity'] ?? 'info') {
                            'error' => 'bg-red-50 text-red-700',
                            'warning' => 'bg-amber-50 text-amber-700',
                            'success' => 'bg-green-50 text-green-700',
                            default => 'bg-blue-50 text-blue-700',
                        };
                    @endphp
                    <span class="inline-flex h-6 items-center rounded px-2 text-xs font-medium {{ $badge }}">
                        {{ ucfirst($n['severity'] ?? 'info') }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-medium text-gray-900">{{ $n['title'] ?? 'Notification' }}</h3>
                            <span class="ml-3 shrink-0 text-xs text-gray-500">
                                {{ \Illuminate\Support\Carbon::parse($n['date'] ?? now())->toFormattedDateString() }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-gray-700">{{ $n['message'] ?? '' }}</p>
                    </div>
                </div>
            </li>
        @empty
            <li class="px-4 py-8 text-center text-gray-500" data-placeholder="empty">
                No notifications at the moment.
            </li>
        @endforelse
    </ul>
</div>
@php
    $lastAdminDate = collect($notifications ?? [])
        ->filter(fn($n) => ($n['type'] ?? null) === 'admin_announcement')
        ->map(fn($n) => $n['date'] ?? null)
        ->filter()
        ->max();
    $base = $lastAdminDate ? \Illuminate\Support\Carbon::parse($lastAdminDate) : now();
    if ($base->gt(now())) { $base = now(); } // clamp to now so future-dated items (e.g., bill due dates) don't block polling
    $sinceIso = $base->toIso8601String();
@endphp
<span id="consumerNotifSince" data-since="{{ $sinceIso }}" style="display:none"></span>
<script>
(function(){
    const list = document.getElementById('notif-list');
    if (!list) return;

    // Seed de-dup set with preloaded admin announcement ids
    const seenAdminIds = new Set(
        Array.from(list.querySelectorAll('li[data-type="admin_announcement"][data-annid]'))
             .map(li => String(li.getAttribute('data-annid')))
             .filter(Boolean)
    );

    // Start from page-load time; only append newly published items
    const sinceEl = document.getElementById('consumerNotifSince');
    let since = sinceEl && sinceEl.getAttribute('data-since')
        ? new Date(sinceEl.getAttribute('data-since')).toISOString()
        : new Date(Date.now() - 60000).toISOString(); // fallback: last 60s

    // Numeric id cursor for admin announcements
    let sinceId = 0;
    try {
        const ids = Array.from(seenAdminIds).map(Number).filter(n => Number.isFinite(n) && n > 0);
        if (ids.length) sinceId = Math.max(...ids);
    } catch (e) {}

    const sevClass = (sev) => {
        switch ((sev || 'info').toLowerCase()) {
            case 'error': return 'bg-red-50 text-red-700';
            case 'warning': return 'bg-amber-50 text-amber-700';
            case 'success': return 'bg-green-50 text-green-700';
            default: return 'bg-blue-50 text-blue-700';
        }
    };

    function esc(str) {
        const div = document.createElement('div');
        div.textContent = String(str ?? '');
        return div.innerHTML;
    }

    async function poll() {
        try {
            console.debug('[NotifPoll] GET /consumer/notifications/feed', { since, sinceId });
            const url = "{{ route('consumer.notifications.feed') }}" + "?since=" + encodeURIComponent(since) + "&since_id=" + encodeURIComponent(sinceId) + "&_=" + Date.now();
            const res = await fetch(url, { headers: { 'Accept': 'application/json' }});
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const payload = await res.json();
            const items = Array.isArray(payload.data) ? payload.data : [];
            console.debug('[NotifPoll] items', items.length, items);
            if (items.length) {
                // Oldest first so final order is newest on top after prepends
                items.sort((a,b) => new Date(a.date) - new Date(b.date));
 
                // Remove "No notifications" placeholder if present
                const ph = list.querySelector('li[data-placeholder="empty"]') || list.querySelector('li.text-center');
                if (ph) { try { ph.remove(); } catch(e) { if (ph.parentNode) ph.parentNode.removeChild(ph); } }
 
                items.forEach(n => {
                    // de-dup admin announcements by id, and advance sinceId cursor
                    if ((n.type || '') === 'admin_announcement' && typeof n.id !== 'undefined') {
                        const key = String(n.id);
                        const idNum = Number(n.id);
                        if (Number.isFinite(idNum) && idNum > sinceId) sinceId = idNum;
                        if (seenAdminIds.has(key)) return;
                        // mark as seen so we don't insert duplicates on subsequent polls
                        seenAdminIds.add(key);
                    }
                    const d = new Date(n.date || Date.now());
                    const dateStr = d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
                    const li = document.createElement('li');
                    li.className = 'px-4 py-4';
                    // set data attributes for debugging and future scans
                    if ((n.type || '') === 'admin_announcement' && typeof n.id !== 'undefined') {
                        li.dataset.type = 'admin_announcement';
                        li.dataset.annid = String(n.id);
                    }
                    li.innerHTML = `
                        <div class="flex items-start gap-3">
                            <span class="inline-flex h-6 items-center rounded px-2 text-xs font-medium ${sevClass(n.severity)}">
                                ${esc((n.severity || 'info').charAt(0).toUpperCase() + (n.severity || 'info').slice(1))}
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-medium text-gray-900">${esc(n.title || 'Notification')}</h3>
                                    <span class="ml-3 shrink-0 text-xs text-gray-500">${esc(dateStr)}</span>
                                </div>
                                <p class="mt-1 text-sm text-gray-700">${esc(n.message || '')}</p>
                            </div>
                        </div>
                    `;
                    // Prepend newest content
                    console.debug('[NotifPoll] insert item', { id: n.id, type: n.type, date: n.date });
                    list.insertBefore(li, list.firstElementChild);
                });

                const latest = items[items.length - 1];
                if (latest && latest.date) {
                    const t = new Date(latest.date).getTime();
                    // Bump by 1ms to avoid equality edge-case when server uses ">=" filters
                    since = new Date(t + 1).toISOString();
                    console.debug('[NotifPoll] advanced since', since);
                }
            }
        } catch (e) {
            console.warn('[NotifPoll] fetch failed', e);
            // silent fail, retry later
        } finally {
            setTimeout(poll, 5000); // 10s polling
        }
    }

    setTimeout(poll, 5000);
})();
</script>
@endsection