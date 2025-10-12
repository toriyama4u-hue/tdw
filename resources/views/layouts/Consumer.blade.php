<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Consumer Portal')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .focus-ring:focus {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }
        .nav-link[aria-current="page"] {
            background-color: #eef2ff; /* indigo-50 */
            color: #3730a3;            /* indigo-800 */
            font-weight: 600;
        }
        .backdrop {
            position: fixed;
            inset: 0;
            background: rgba(17,24,39,0.45);
        }
    </style>
</head>
<body class="min-h-screen bg-gray-50 text-gray-800 antialiased">
    <!-- Mobile Backdrop -->
    <div id="sidebar-backdrop" class="hidden md:hidden backdrop z-40"></div>

    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 translate-x-[-110%] md:translate-x-0 bg-white border-r border-gray-200 flex flex-col transition-transform duration-200 ease-in-out">
            <!-- Brand -->
            <div class="h-16 flex items-center gap-3 px-4 border-b border-gray-100">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded bg-indigo-600 text-white font-bold">CW</span>
                <span class="text-lg font-semibold text-gray-900">Consumer Water</span>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Sidebar">
                @php
                    $nav = [
                        ['route' => 'consumer.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12h18M3 6h18M3 18h18'],
                        ['route' => 'consumer.bills.index', 'label' => 'My Bills', 'icon' => 'M4 6h16M4 10h16M4 14h16M4 18h10'],
                        ['route' => 'consumer.usage.index', 'label' => 'My Usage', 'icon' => 'M4 16l4-4 4 4 8-8'],
                        ['route' => 'consumer.notifications.index', 'label' => 'Notifications', 'icon' => 'M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9m-6 13a2 2 0 002-2H10a2 2 0 002 2z'],
                    ];
                @endphp

                <ul role="list" class="space-y-1">
                    @foreach ($nav as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <li>
                            <a href="{{ route($item['route']) }}"
                               class="nav-link group flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900 focus-ring"
                               aria-current="{{ $active ? 'page' : 'false' }}">
                                <svg class="h-5 w-5 shrink-0 {{ $active ? 'text-indigo-700' : 'text-gray-400 group-hover:text-gray-600' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="{{ $item['icon'] }}"></path>
                                </svg>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <!-- Sidebar footer -->
            <div class="p-4 border-t border-gray-100">
                <form method="POST" action="{{ route('consumer.logout') }}">
                    @csrf
                    <button type="submit" class="w-full inline-flex items-center justify-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700 focus-ring">
                        Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex-1 flex flex-col ml-0 md:ml-72">
            <!-- Top bar -->
            <header class="h-16 sticky top-0 z-30 bg-white border-b border-gray-200 flex items-center justify-between px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <!-- Mobile open button -->
                    <button id="btn-open-sidebar" class="md:hidden inline-flex items-center justify-center rounded-md p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus-ring" aria-controls="sidebar" aria-expanded="false">
                        <span class="sr-only">Open sidebar</span>
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <h1 class="text-base sm:text-lg font-semibold text-gray-900">@yield('title', 'Dashboard')</h1>
                </div>

                @php
                    /** @var \App\Models\User|null $u */
                    $u = auth('consumer')->user();
                    $photo = $u ? (string) ($u->getAttribute('profile_photo_url') ?? '') : '';
                    $display = $u ? (string) ($u->getAttribute('display_name') ?? $u->getAttribute('name') ?? 'Account') : 'Account';
                    $initial = strtoupper(mb_substr($display, 0, 1));
                @endphp

                <div class="flex items-center gap-4">
                    <!-- Notification Bell -->
                    <div id="notifContainer" class="relative">
                        <button id="notifBell" type="button" class="relative inline-flex items-center justify-center rounded-md p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus-ring" aria-label="Notifications" aria-expanded="false" aria-controls="notifDropdown">
                            <svg id="notifBellIcon" class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <!-- Ping + Badge -->
                            <span id="notifPing" class="pointer-events-none absolute -top-0.5 -right-0.5 h-3 w-3 rounded-full bg-red-400 opacity-75 hidden animate-ping"></span>
                            <span id="notifBadge" class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 inline-flex items-center justify-center rounded-full bg-red-600 text-white text-[10px] font-semibold leading-none hidden">0</span>
                        </button>
                        <div id="notifDropdown" class="absolute right-0 mt-2 w-80 max-w-[90vw] rounded-md border border-gray-200 bg-white shadow-lg p-2 hidden">
                            <div class="flex items-center justify-between px-1 pb-1">
                                <div class="text-sm font-medium text-gray-900">New announcements</div>
                                <a href="{{ route('consumer.notifications.index') }}" class="text-xs text-indigo-700 hover:underline">Open all</a>
                            </div>
                            <div id="notifList" class="max-h-80 overflow-auto divide-y divide-gray-100"></div>
                        </div>
                    </div>

                    <!-- Account dropdown (desktop) -->
                    <div class="hidden md:flex items-center gap-4">
                        <details class="relative group">
                            <summary class="list-none flex items-center gap-2 cursor-pointer focus-ring">
                                @if($photo !== '')
                                    <img src="{{ $photo }}" alt="Avatar" class="h-8 w-8 rounded-full object-cover border border-gray-200">
                                @else
                                    <span class="h-8 w-8 rounded-full bg-indigo-600 text-white text-sm font-semibold inline-flex items-center justify-center">{{ $initial }}</span>
                                @endif
                                <span class="text-sm font-medium text-gray-800">{{ $display }}</span>
                                <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.24 4.24a.75.75 0 01-1.06 0L5.21 8.29a.75.75 0 01.02-1.08z" clip-rule="evenodd"/>
                                </svg>
                            </summary>
                            <div class="absolute right-0 mt-2 w-44 rounded-md border border-gray-200 bg-white shadow-md py-1 z-50">
                                <a href="{{ route('consumer.profile.edit') }}" class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">Profile</a>
                                <form method="POST" action="{{ route('consumer.logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left block px-3 py-2 text-sm text-red-600 hover:bg-red-50">Logout</button>
                                </form>
                            </div>
                        </details>
                    </div>
                </div>

                <!-- Mobile logout -->
                <div class="md:hidden">
                    <form method="POST" action="{{ route('consumer.logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700 focus-ring">
                            Logout
                        </button>
                    </form>
                </div>
            </header>

            <!-- Page content -->
            <main class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl w-full mx-auto">
                @if (session('success'))
                    <div class="mb-4 rounded-md bg-green-50 p-4 text-green-700">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-md bg-red-50 p-4 text-red-700">{{ session('error') }}</div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        // BFCache guard: if the page is restored from back/forward cache after logout, force a clean reload
        window.addEventListener('pageshow', function (e) {
            try {
                const nav = performance && performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
                const restored = (e.persisted === true) || (!!nav && nav[0] && nav[0].type === 'back_forward');
                if (restored) {
                    window.location.replace(window.location.href);
                }
            } catch {}
        });

        (function () {
            const sidebar = document.getElementById('sidebar');
            const openBtn  = document.getElementById('btn-open-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');

            function openSidebar() {
                sidebar.classList.remove('translate-x-[-110%]');
                backdrop.classList.remove('hidden');
                openBtn?.setAttribute('aria-expanded', 'true');
                document.body.style.overflow = 'hidden';
            }
            function closeSidebar() {
                sidebar.classList.add('translate-x-[-110%]');
                backdrop.classList.add('hidden');
                openBtn?.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            }

            openBtn?.addEventListener('click', () => {
                const expanded = openBtn.getAttribute('aria-expanded') === 'true';
                expanded ? closeSidebar() : openSidebar();
            });
            backdrop?.addEventListener('click', closeSidebar);
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeSidebar();
                    // Close notif dropdown on escape
                    closeDropdown();
                }
            });

            // Ensure single aria-current="page"
            const links = document.querySelectorAll('.nav-link');
            let found = false;
            links.forEach(el => {
                const isCurrent = el.getAttribute('aria-current') === 'page';
                if (isCurrent && !found) {
                    found = true;
                } else if (isCurrent && found) {
                    el.setAttribute('aria-current', 'false');
                }
            });

            // Notification Bell: polling admin announcements feed
            const bell = document.getElementById('notifBell');
            const bellIcon = document.getElementById('notifBellIcon');
            const badge = document.getElementById('notifBadge');
            const ping = document.getElementById('notifPing');
            const dropdown = document.getElementById('notifDropdown');
            const list = document.getElementById('notifList');

            const LS_SINCE_KEY = 'consumer.announce.since';
            const LS_SINCEID_KEY = 'consumer.announce.sinceId';

            function nowIso() {
                const d = new Date();
                return d.toISOString();
            }

            function getSince() {
                try {
                    const v = localStorage.getItem(LS_SINCE_KEY);
                    if (v) return new Date(v).toISOString();
                } catch {}
                // Default: last 60s to capture recent publish
                return new Date(Date.now() - 60_000).toISOString();
            }

            function getSinceId() {
                try {
                    const v = parseInt(localStorage.getItem(LS_SINCEID_KEY) || '0', 10);
                    return Number.isFinite(v) && v > 0 ? v : 0;
                } catch {}
                return 0;
            }

            function setSinceAndId(iso, id) {
                try {
                    if (iso) localStorage.setItem(LS_SINCE_KEY, iso);
                    if (Number.isFinite(id)) localStorage.setItem(LS_SINCEID_KEY, String(id));
                } catch {}
            }

            let pendingItems = [];

            async function poll() {
                try {
                    const since = getSince();
                    const sinceId = getSinceId();
                    const url = "{{ route('consumer.notifications.feed') }}" + "?since=" + encodeURIComponent(since) + "&since_id=" + encodeURIComponent(sinceId) + "&_=" + Date.now();
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const payload = await res.json();
                    const items = Array.isArray(payload.data) ? payload.data : [];
                    // Only admin announcements
                    const adminOnly = items.filter(n => (n.type || '') === 'admin_announcement');
                    if (adminOnly.length) {
                        // Merge into pendingItems (de-dup by id)
                        const seen = new Set(pendingItems.map(x => String(x.id)));
                        adminOnly.forEach(n => {
                            const k = String(n.id ?? '');
                            if (k && !seen.has(k)) {
                                pendingItems.push(n);
                                seen.add(k);
                            }
                        });
                        // Update badge + animation
                        badge.textContent = String(pendingItems.length);
                        badge.classList.remove('hidden');
                        ping.classList.remove('hidden');
                        // subtle bounce burst
                        bellIcon.classList.add('animate-bounce');
                        setTimeout(() => bellIcon.classList.remove('animate-bounce'), 1800);
                        // Refresh dropdown list if open
                        if (!dropdown.classList.contains('hidden')) renderList();
                    }
                } catch (e) {
                    // silent
                } finally {
                    setTimeout(poll, 8000);
                }
            }

            function renderList() {
                if (!list) return;
                if (pendingItems.length === 0) {
                    list.innerHTML = '<div class="p-3 text-sm text-gray-500">No new announcements.</div>';
                    return;
                }
                // Newest first
                const sorted = [...pendingItems].sort((a,b) => new Date(b.date||0) - new Date(a.date||0)).slice(0, 10);
                list.innerHTML = sorted.map(n => {
                    const d = new Date(n.date || Date.now());
                    const dateStr = d.toLocaleString();
                    const sevClass = ({
                        error: 'bg-red-50 text-red-700',
                        warning: 'bg-amber-50 text-amber-700',
                        success: 'bg-green-50 text-green-700',
                        info: 'bg-blue-50 text-blue-700'
                    })[(n.severity||'info').toLowerCase()] || 'bg-blue-50 text-blue-700';
                    const esc = (s) => {
                        const div = document.createElement('div');
                        div.textContent = String(s ?? '');
                        return div.innerHTML;
                    };
                    return `
                        <div class="p-2">
                            <div class="flex items-start gap-2">
                                <span class="inline-flex h-5 items-center rounded px-2 text-[11px] font-medium ${sevClass}">
                                    ${esc((n.severity||'info').charAt(0).toUpperCase() + (n.severity||'info').slice(1))}
                                </span>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <div class="text-sm font-medium text-gray-900 truncate">${esc(n.title || 'Announcement')}</div>
                                        <div class="ml-2 shrink-0 text-[11px] text-gray-500">${esc(dateStr)}</div>
                                    </div>
                                    <div class="mt-0.5 text-sm text-gray-700 line-clamp-3">${esc(n.message || '')}</div>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            function openDropdown() {
                dropdown.classList.remove('hidden');
                bell.setAttribute('aria-expanded', 'true');
                renderList();
            }

            function closeDropdown() {
                dropdown.classList.add('hidden');
                bell.setAttribute('aria-expanded', 'false');
            }

            bell?.addEventListener('click', (e) => {
                e.stopPropagation();
                const open = bell.getAttribute('aria-expanded') === 'true';
                if (open) {
                    closeDropdown();
                } else {
                    openDropdown();
                    // Mark seen: advance since to latest date, sinceId to max id
                    if (pendingItems.length) {
                        const latest = pendingItems.reduce((acc, n) => {
                            const t = new Date(n.date || Date.now()).getTime();
                            return Math.max(acc, t);
                        }, 0);
                        const maxId = pendingItems.reduce((acc, n) => {
                            const idNum = Number(n.id || 0);
                            return Number.isFinite(idNum) ? Math.max(acc, idNum) : acc;
                        }, getSinceId());
                        const newSince = new Date(latest + 1).toISOString();
                        setSinceAndId(newSince, maxId);
                        // Clear UI indicators
                        pendingItems = [];
                        badge.classList.add('hidden');
                        ping.classList.add('hidden');
                        renderList();
                    }
                }
            });

            // Close dropdown on outside click
            document.addEventListener('click', (e) => {
                if (!dropdown || dropdown.classList.contains('hidden')) return;
                const container = document.getElementById('notifContainer');
                if (container && !container.contains(e.target)) {
                    closeDropdown();
                }
            });

            // Kick off polling
            setTimeout(poll, 4000);
        })();
    </script>
</body>
</html>
