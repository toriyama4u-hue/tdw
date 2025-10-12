<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        :root {
            --sidebar-w: 280px;
            --bg: #ffffff;
            --surface: #ffffff;
            --surface-elevated: #ffffff;
            --border: #e5e7eb;
            --muted: #9ca3af;
            --text: #1f2937;
            --text-strong: #111827;
            --primary: #6366f1;
            --primary-hover: #5856eb;
            --primary-100: #eef2ff;
            --primary-200: #c7d2fe;
            --surface-2: #f8fafc;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0;
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, 'Helvetica Neue', Arial, 'Apple Color Emoji','Segoe UI Emoji','Segoe UI Symbol', 'Noto Color Emoji';
            color: var(--text);
            background: var(--bg);
        }
        .layout {
            min-height: 100vh;
        }
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            z-index: 50;
            width: var(--sidebar-w);
            height: 100dvh;
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: 16px 12px;
            overflow-y: hidden;
            display: flex;
            flex-direction: column;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px;
        }
        .logo {
            width: 44px;
            height: 44px;
            border-radius: 9999px;
            object-fit: cover;
            border: 1px solid #d1d5db;
            box-shadow: var(--shadow-1);
        }
        .brand-title {
            font-weight: 600;
            color: var(--text-strong);
        }
        .brand-subtitle {
            font-size: 12px;
            color: var(--muted);
        }
        .nav {
            margin-top: 8px;
            /* flex removed so sidebar stays compact when content is short */
            overflow-y: auto;
            overscroll-behavior: contain; /* independent scroll; prevent body scroll chaining */
        }
        .nav-section {
            margin: 16px 8px 8px;
            font-size: 11px;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .nav-list {
            list-style: none;
            margin: 0;
            padding: 0 6px;
        }
        .nav-link {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            color: #374151;
            text-decoration: none;
            border: 1px solid transparent;
        }
        .nav-link:hover {
            background: #f8fafc;
            border-color: var(--border);
        }
        .nav-link[aria-current="page"] {
            background: var(--primary-100);
            border-color: var(--primary-200);
        }
        /* Left accent bar for current page */
        .nav-link[aria-current="page"]::before {
            content: "";
            position: absolute;
            left: 0; top: 8px;
            width: 3px;
            height: calc(100% - 16px);
            background: var(--primary);
            border-radius: 2px;
        }
        /* Visible focus ring for keyboard users */
        .nav-link:focus-visible {
            outline: 2px solid var(--primary-200);
            outline-offset: 1px;
            border-radius: 8px;
        }
        .icon {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            stroke-width: 1.75;
        }
        .content {
            margin-left: var(--sidebar-w);
            padding: 24px;
            min-height: 100vh;
            overscroll-behavior: contain; /* independent scroll of main content */
        }
        .separator {
            height: 1px;
            background: var(--border);
            margin: 12px 6px;
        }
        .sidebar-footer {
            position: static;
            background: var(--surface);
            padding: 8px 6px 10px;
            border-top: 1px solid var(--border);
        }
    /* Mobile off-canvas sidebar and topbar */
    .topbar {
        display: none;
        position: fixed;
        left: 0; right: 0; top: 0;
        height: 56px;
        background: var(--surface);
        border-bottom: 1px solid var(--border);
        align-items: center;
        gap: 12px;
        padding: 0 12px;
        z-index: 51;
    }
    .topbar-title { font-weight: 600; color: var(--text-strong); }
    .icon-btn {
        appearance: none;
        background: var(--surface);
        border: 1px solid var(--border);
        color: var(--text);
        border-radius: 8px;
        padding: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: var(--shadow-1);
        cursor: pointer;
    }
    .icon-btn:hover { background: var(--surface-2); }
    
    /* Prevent background scroll when nav is open */
    body.nav-open { overflow: hidden; }
    /* Fullscreen backdrop for mobile drawer */
    .backdrop {
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,.4);
        opacity: 0;
        pointer-events: none;
        transition: opacity .25s ease;
        z-index: 49;
    }
    body.nav-open .backdrop { opacity: 1; pointer-events: auto; }

    @media (max-width: 767.98px) {
        .topbar { display: flex; }
        /* Use margin-left to slide the sidebar without breaking position: sticky in footer */
        .sidebar { margin-left: calc(-1 * var(--sidebar-w)); transition: margin-left .25s ease; }
        body.nav-open .sidebar { margin-left: 0; }
        .content { margin-left: 0; padding-top: 56px; }
    }

    /* Collapsed rail (desktop/medium) */
    @media (min-width: 768px) {
        body.sidebar-collapsed .sidebar { width: 72px; }
        body.sidebar-collapsed .content { margin-left: 72px; }
        body.sidebar-collapsed .brand .logo { width: 36px; height: 36px; }
        body.sidebar-collapsed .brand-title,
        body.sidebar-collapsed .brand-subtitle { display: none; }
        body.sidebar-collapsed .nav-link { justify-content: center; padding: 10px; }
        /* Hide nav text labels but keep icons visible; targets span following the icon */
        body.sidebar-collapsed .nav .nav-link .icon + span { display: none; }
        /* Hide footer labels in collapsed rail too */
        body.sidebar-collapsed .sidebar-footer .nav-link .icon + span { display: none; }
        body.sidebar-collapsed .sidebar-footer .nav-section { display: none; }
    }
/* ========== Design System (CRUD) ========== */
:root{
  --radius: 8px;
  --radius-sm: 6px;
  --radius-pill: 999px;
  --focus: 0 0 0 3px rgba(99, 102, 241, .25);
}

/* Typography helpers */
.page-title{ margin:0; font-size:22px; line-height:28px; font-weight:600; color: var(--text-strong); }
.muted{ color: var(--muted); }
.help{ font-size:12px; color: var(--muted); }

/* Layout helpers */
.toolbar{ display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; flex-wrap:wrap; }
.stack{ display:flex; gap:8px; flex-wrap:wrap; }
.grid{ display:grid; gap:12px; }
.grid-2{ grid-template-columns:repeat(2, minmax(0,1fr)); }
.grid-3{ grid-template-columns:repeat(3, minmax(0,1fr)); }

/* Card */
.card{
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  box-shadow: var(--shadow-1);
}
.card-header{
  padding: 12px 16px;
  border-bottom: 1px solid var(--border);
  font-weight: 600; color: var(--text-strong);
}
.card-body{ padding: 16px; }

/* Form */
.form-grid{
  display:grid;
  grid-template-columns: repeat(auto-fit, minmax(260px,1fr));
  gap: 16px;
}
.form-label{
  display:block; font-size:12px; font-weight:600; color:#374151; margin-bottom:6px;
}
.input, .select, .textarea{
  width:100%; padding:10px 12px; background:#fff;
  border:1px solid #d1d5db; border-radius: var(--radius);
  color: var(--text);
}
.textarea{ min-height: 120px; resize: vertical; }
.input:focus, .select:focus, .textarea:focus{
  outline: none; border-color: var(--primary-200); box-shadow: var(--focus);
}
.invalid{ border-color:#fca5a5 !important; }
.invalid + .error{ color:#b91c1c; font-size:12px; margin-top:4px; }

/* Buttons */
.btn{
  appearance:none; border:1px solid transparent; border-radius: var(--radius);
  padding: 8px 14px; line-height:1; cursor:pointer; text-decoration:none;
  display:inline-flex; align-items:center; gap:8px; font-weight:500;
  background: var(--surface); color: var(--text); border-color: var(--border);
}
.btn:hover{ background: var(--surface-2); }
.btn:focus-visible{ outline: none; box-shadow: var(--focus); }

.btn-primary{ background: var(--primary); color:#fff; border-color: var(--primary); }
.btn-secondary{ background:#111827; color:#fff; border-color:#111827; }
.btn-success{ background:#10b981; color:#fff; border-color:#10b981; }
.btn-danger{ background:#ef4444; color:#fff; border-color:#ef4444; }
.btn-warning{ background:#f59e0b; color:#111827; border-color:#f59e0b; }
.btn-ghost{ background: #f3f4f6; color:#111827; border-color: var(--border); }
/* Simple hover states — do not fade colors or highlight text */
.btn:hover{ background: inherit; }
.btn-primary:hover{ background: var(--primary); }
.btn-secondary:hover{ background: #111827; }
.btn-ghost:hover{ background: #f3f4f6; }
.btn-sm{ padding:6px 10px; border-radius: var(--radius-sm); font-size: 13px; }

/* Badges */
.badge{
  font-size:12px; padding:2px 8px; border-radius: var(--radius-pill); display:inline-block;
}
.badge-success{ background:#ecfdf5; color:#065f46; }
.badge-danger{ background:#fee2e2; color:#991b1b; }
.badge-warning{ background:#fef3c7; color:#92400e; }
.badge-muted{ background:#f3f4f6; color:#374151; }

/* Alerts */
.alert{ padding:10px 12px; border-radius: var(--radius); margin-bottom:12px; border:1px solid; }
.alert-success{ background:#ecfeff; border-color:#67e8f9; color:#0c4a6e; }
.alert-error{ background:#fef2f2; border-color:#fecaca; color:#7f1d1d; }
.alert-warning{ background:#fff7ed; border-color:#fdba74; color:#7c2d12; }
.alert-info{ background:#eff6ff; border-color:#bfdbfe; color:#1e3a8a; }

/* CRUD banner animations */
@keyframes banner-slide-in { from { transform: translateY(-8px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
@keyframes banner-slide-out { to { transform: translateY(-8px); opacity: 0; } }
.banner { animation: banner-slide-in .25s ease both; }
.banner.hide { animation: banner-slide-out .2s ease forwards; }

/* Tables */
.table{ width:100%; border-collapse: collapse; }
.table thead{ background: var(--surface-2); }
.table th, .table td{
  padding:12px; text-align:left; border-bottom: 1px solid #f3f4f6; font-size:14px; color:#374151;
}
.table th{ font-size:12px; font-weight:600; color:#374151; border-bottom: 1px solid var(--border); }
.table-actions{ display:flex; gap:8px; flex-wrap:wrap; }

/* Links */
.link{ color: inherit; text-decoration:none; }
.link:hover{ text-decoration: none; }
    </style>
</head>
<body>
    <div class="topbar" role="banner">
        <button id="navOpen" class="icon-btn" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">
            <svg class="icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" stroke-linejoin="round"></path>
            </svg>
        </button>
        <div class="topbar-title">Menu</div>
    </div>
    <div id="navBackdrop" class="backdrop" aria-hidden="true"></div>
    <div class="layout">
        <aside id="sidebar" class="sidebar" role="navigation" aria-label="Sidebar" tabindex="-1">
            <div class="brand">
                <img class="logo" src="{{ asset('images/water district.jpg') }}" alt="Water District" />
                <div>
                    <div class="brand-title">Tagoloan Water District</div>
                    <div class="brand-subtitle">Admin Portal</div>
                </div>
                <button id="collapseToggle" class="icon-btn" type="button" aria-label="Toggle sidebar collapse" title="Toggle sidebar">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M14 7l-5 5 5 5" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </button>
            </div>
            <div class="separator"></div>
            {{-- Notification counts are provided via View Composer (AppServiceProvider) --}}
            <nav class="nav" aria-label="Sidebar">
                <ul class="nav-list">
                    <li>
                        <a href="{{ route('dashboard') }}" class="nav-link" aria-current="{{ request()->routeIs('dashboard') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M3 11.5l9-8 9 8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M9 21v-6a3 3 0 0 1 6 0v6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('records.index') }}" class="nav-link" aria-current="{{ request()->routeIs('records.index') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M4 7h16v12H4z" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M9 7V5h6v2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Records</span>
                        </a>
                    </li>
                </ul>
                <div class="nav-section">Records</div>
                <ul class="nav-list">
                    <li>
                        <a href="{{ route('consumers.index') }}" class="nav-link" aria-current="{{ request()->routeIs('consumers.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.5" />
                                <path d="M5 19a7 7 0 0 1 14 0" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Consumers</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('billing.index') }}" class="nav-link" aria-current="{{ request()->routeIs('billing.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M8 4h7l5 5v11H8z" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M15 4v5h5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Bills</span>
                        </a>
                    </li>
                    @can('manage-consumers')
                    <li>
                        <a href="{{ route('admin.payments.select_consumer') }}" class="nav-link" aria-current="{{ request()->routeIs('admin.payments.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M12 2v20m10-10H2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M17 7l-5-5-5 5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Process Payment</span>
                        </a>
                    </li>
                    @endcan
                    <li>
                        <a href="{{ route('meter_readings.index') }}" class="nav-link" aria-current="{{ request()->routeIs('meter_readings.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7v5l3 3" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Meter Readings</span>
                        </a>
                    </li>
                    @php($hasApprovals = \Illuminate\Support\Facades\Route::has('approvals.readings.index'))
                    @if ($hasApprovals)
                    @can('manage-consumers')
                    <li>
                        <a href="{{ route('approvals.readings.index') }}" class="nav-link" aria-current="{{ request()->routeIs('approvals.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M4 7h8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Approvals</span>
                        </a>
                    </li>
                    @endcan
                    @endif
                    <li>
                        <a href="{{ route('water_meters.index') }}" class="nav-link" aria-current="{{ request()->routeIs('water_meters.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M12 3c4 5 6 7 6 10a6 6 0 1 1-12 0c0-3 2-5 6-10z" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Water Meters</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('meter-readers.index') }}" class="nav-link" aria-current="{{ request()->routeIs('meter-readers.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.5" />
                                <path d="M5 19a7 7 0 0 1 14 0" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Meter Readers</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('users.index') }}" class="nav-link" aria-current="{{ request()->routeIs('users.index') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M4 7h16v12H4z" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M9 7V5h6v2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Staff</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('records.barangays') }}" class="nav-link" aria-current="{{ request()->routeIs('records.barangays') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M12 21s-7-4.5-7-10a7 7 0 1 1 14 0c0 5.5-7 10-7 10z" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="12" cy="11" r="2.5" />
                            </svg>
                            <span>Barangays</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('announcements.index') }}" class="nav-link" aria-current="{{ request()->routeIs('announcements.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <path d="M3 11h2l3-5h8l3 5h2v5H3z" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M7 16a5 5 0 0 0 10 0" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Announcements</span>
                        </a>
                    </li>
                </ul>
            </nav>
            <div class="sidebar-footer">
                <div class="nav-section">Account</div>
                <ul class="nav-list">
                    <li>
                        <a href="{{ route('profile.edit') }}" class="nav-link" aria-current="{{ request()->routeIs('profile.*') ? 'page' : null }}">
                            <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                <circle cx="12" cy="8.5" r="3.5" />
                                <path d="M4 20a8 8 0 0 1 16 0" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Profile</span>
                        </a>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-link" style="width:100%; text-align:left; background:none;">
                                <svg viewBox="0 0 24 24" fill="none" class="icon" aria-hidden="true">
                                    <path d="M13 8l4 4-4 4" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M9 12h8" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M9 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Log Out</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </aside>
        <main class="content">
            @if (!empty($bannerText ?? null))
                <div id="crudBanner" class="alert {{ $bannerClass ?? 'alert-info' }} banner" role="status" aria-live="polite" aria-atomic="true" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" style="stroke:currentColor;opacity:.9;">
                            <path d="M12 8v5m0 3v.01" stroke-linecap="round" stroke-width="2"/>
                        </svg>
                        <span style="font-weight:600;color:#111827;">{{ $bannerText }}</span>
                    </div>
                    <button type="button" id="crudBannerClose" class="btn btn-sm btn-ghost" aria-label="Dismiss">Dismiss</button>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
    <script>
    (function(){
      const body = document.body;
      const sidebar = document.getElementById('sidebar');
      const openBtn = document.getElementById('navOpen');
      const collapseToggle = document.getElementById('collapseToggle');
      const backdrop = document.getElementById('navBackdrop');
      const nav = document.querySelector('.nav');

      // Page widget initializer (e.g., Dashboard Trends) for PJAX loads
      async function loadScriptOnce(src) {
        return new Promise((resolve, reject) => {
          // If script already present, resolve immediately
          const existing = Array.from(document.getElementsByTagName('script'))
            .find(s => (s.src || '').includes(src));
          if (existing) {
            if (typeof window.Chart !== 'undefined' || existing.getAttribute('data-loaded') === '1') {
              resolve();
              return;
            }
            existing.addEventListener('load', () => resolve());
            existing.addEventListener('error', reject);
            return;
          }
          const s = document.createElement('script');
          s.src = src.startsWith('http') ? src : ('https://' + src);
          s.async = true;
          s.setAttribute('data-loaded', '0');
          s.onload = () => { s.setAttribute('data-loaded', '1'); resolve(); };
          s.onerror = reject;
          document.head.appendChild(s);
        });
      }

      window.initPageWidgets = async function() {
        try {
          const dataEl = document.getElementById('chart-data');
          const container = document.querySelector('.chart-container');
          if (!dataEl || !container) return;

          // Parse JSON payload
          let chartData = {};
          try {
            chartData = JSON.parse(dataEl.textContent || '{}');
          } catch (e) {
            chartData = { labels: [], consumption: [], billed: [], paid: [] };
          }

          // Ensure Chart.js available (pin to UMD build; fallback across CDNs)
          async function ensureChartJS() {
            if (typeof window.Chart !== 'undefined') return;
            const sources = [
              'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
              'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js',
              'https://unpkg.com/chart.js@4.4.1/dist/chart.umd.min.js'
            ];
            for (const src of sources) {
              try {
                await loadScriptOnce(src);
                if (typeof window.Chart !== 'undefined') return;
              } catch (_) {}
            }
          }
          await ensureChartJS();
          if (typeof window.Chart === 'undefined') {
            console.error('Chart.js failed to load; skipping Trends rendering.');
            return;
          }

          // Clear and render charts
          container.innerHTML = '';

          // Consumption line chart
          const consumptionCanvas = document.createElement('canvas');
          consumptionCanvas.width = 400;
          consumptionCanvas.height = 200;
          container.appendChild(consumptionCanvas);

          const cctx = consumptionCanvas.getContext('2d');
          new Chart(cctx, {
            type: 'line',
            data: {
              labels: chartData.labels,
              datasets: [{
                label: 'Consumption (m³)',
                data: chartData.consumption,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
              }]
            },
            options: {
              responsive: true,
              plugins: {
                title: { display: true, text: 'Monthly Water Consumption' }
              },
              scales: { y: { beginAtZero: true } }
            }
          });

          // Billing bar chart
          const billingCanvas = document.createElement('canvas');
          billingCanvas.width = 400;
          billingCanvas.height = 200;
          container.appendChild(billingCanvas);

          const bctx = billingCanvas.getContext('2d');
          new Chart(bctx, {
            type: 'bar',
            data: {
              labels: chartData.labels,
              datasets: [{
                label: 'Billed Amount (₱)',
                data: chartData.billed,
                backgroundColor: '#10b981',
                borderColor: '#059669',
                borderWidth: 1
              }, {
                label: 'Paid Amount (₱)',
                data: chartData.paid,
                backgroundColor: '#f59e0b',
                borderColor: '#d97706',
                borderWidth: 1
              }]
            },
            options: {
              responsive: true,
              plugins: {
                title: { display: true, text: 'Monthly Billing & Payments' }
              },
              scales: { y: { beginAtZero: true } }
            }
          });
        } catch (e) {
          // no-op
        }
      };

      if (openBtn) {
        openBtn.addEventListener('click', () => {
          const open = body.classList.toggle('nav-open');
          openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
          if (open && sidebar) { sidebar.focus(); }
        });
      }

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && body.classList.contains('nav-open')) {
          body.classList.remove('nav-open');
          if (openBtn) { openBtn.setAttribute('aria-expanded', 'false'); openBtn.focus(); }
        }
      });

      // Close drawer when backdrop is clicked
      if (backdrop) {
        backdrop.addEventListener('click', () => {
          body.classList.remove('nav-open');
          if (openBtn) { openBtn.setAttribute('aria-expanded', 'false'); openBtn.focus(); }
        });
      }

      function getFocusable(container) {
        const selectors = 'a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])';
        return Array.from(container.querySelectorAll(selectors)).filter(el => el.offsetParent !== null);
      }
      document.addEventListener('keydown', (e) => {
        if (e.key !== 'Tab') return;
        if (!body.classList.contains('nav-open') || !sidebar) return;
        const f = getFocusable(sidebar);
        if (f.length === 0) return;
        const first = f[0];
        const last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault(); last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault(); first.focus();
        }
      });

      // Adjust nav padding to avoid overlap with sticky footer
      function sizeNav() {
        const sidebarEl = document.getElementById('sidebar');
        const brandEl = sidebarEl ? sidebarEl.querySelector('.brand') : null;
        const sepEl = sidebarEl ? sidebarEl.querySelector('.separator') : document.querySelector('.separator');
        const footer = document.querySelector('.sidebar-footer');
        if (!nav || !sidebarEl || !brandEl || !footer) return;
        const cs = getComputedStyle(sidebarEl);
        const padTop = parseInt(cs.paddingTop, 10) || 0;
        const padBottom = parseInt(cs.paddingBottom, 10) || 0;
        const sepH = sepEl ? sepEl.offsetHeight : 0;
        const available = window.innerHeight - brandEl.offsetHeight - sepH - footer.offsetHeight - padTop - padBottom - 4;
        nav.style.maxHeight = Math.max(0, available) + 'px';
        nav.style.paddingBottom = '0';
        nav.style.overflowY = 'auto';
      }
      sizeNav();
      window.addEventListener('load', sizeNav);
      window.addEventListener('resize', sizeNav);

      // Initialize collapsed state from localStorage (desktop/medium)
      try {
        const col = localStorage.getItem('sidebar-collapsed') === '1';
        document.body.classList.toggle('sidebar-collapsed', col);
        if (collapseToggle) collapseToggle.setAttribute('aria-pressed', col ? 'true' : 'false');
      } catch {}

      if (collapseToggle) {
        collapseToggle.addEventListener('click', () => {
          const now = !document.body.classList.contains('sidebar-collapsed');
          document.body.classList.toggle('sidebar-collapsed', now);
          try { localStorage.setItem('sidebar-collapsed', now ? '1' : '0'); } catch {}
          collapseToggle.setAttribute('aria-pressed', now ? 'true' : 'false');
          sizeNav();
        });
      }

      const links = Array.from(document.querySelectorAll('a.nav-link'));
      // Ensure aria-current on server-active links for accessibility (if server emitted .active)
      links.forEach(l => { if (l.classList.contains('active')) l.setAttribute('aria-current', 'page'); });
      // Ensure only one aria-current="page" exists
      const serverActives = Array.from(document.querySelectorAll('a.nav-link[aria-current="page"]'));
      if (serverActives.length > 1) {
        // Keep the last occurrence (prefer child link over parent)
        serverActives.slice(0, -1).forEach(el => el.removeAttribute('aria-current'));
      }
      document.addEventListener('keydown', (e) => {
        if (!['ArrowDown','ArrowUp'].includes(e.key)) return;
        const idx = links.indexOf(document.activeElement);
        if (idx === -1) return;
        e.preventDefault();
        const nextIdx = e.key === 'ArrowDown' ? (idx + 1) % links.length : (idx - 1 + links.length) % links.length;
        links[nextIdx].focus();
      });

      function saveSidebarScroll(){
        if (!nav) return;
        try { localStorage.setItem('sidebar-scroll', String(nav.scrollTop || 0)); } catch {}
      }
      function restoreSidebarScroll(){
        if (!nav) return;
        try {
          const s = parseInt(localStorage.getItem('sidebar-scroll') || '0', 10);
          if (!Number.isNaN(s)) {
            requestAnimationFrame(() => { nav.scrollTop = s; });
          }
        } catch {}
      }
      function ensureActiveVisible(){
        if (!nav) return;
        const active = document.querySelector('a.nav-link[aria-current="page"]');
        if (!active) return;
        const cTop = nav.scrollTop;
        const cBottom = cTop + nav.clientHeight;
        const aTop = active.offsetTop;
        const aBottom = aTop + active.offsetHeight;
        if (aTop < cTop) nav.scrollTop = Math.max(0, aTop - 8);
        else if (aBottom > cBottom) nav.scrollTop = aBottom - nav.clientHeight + 8;
      }

      async function pjaxNavigate(url, clicked){
        saveSidebarScroll();
        try {
          const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }});
          const html = await res.text();
          const parser = new DOMParser();
          const doc = parser.parseFromString(html, 'text/html');
          const newMain = doc.querySelector('main.content');
          const newTitle = (doc.querySelector('title') || {}).textContent || document.title;
          if (!newMain) throw new Error('PJAX target not found');
          const main = document.querySelector('main.content');
          if (main) {
            main.innerHTML = newMain.innerHTML;
            document.title = newTitle;
            history.pushState({ pjax: true }, '', url);

            // Re-execute scripts in global scope (so onclick handlers like openBillDetails are available).
            try {
              Array.from(main.querySelectorAll('script')).forEach((scr) => {
                const type = (scr.getAttribute('type') || '').trim();
                // Skip non-JS types such as application/json
                if (type && type !== '' && type !== 'text/javascript') return;

                const clone = document.createElement('script');
                if (scr.src) {
                  clone.src = scr.src;
                } else if (scr.textContent && scr.textContent.trim().length) {
                  clone.text = scr.textContent;
                }
                // Preserve standard attrs if needed
                if (type) clone.type = type || 'text/javascript';
                document.body.appendChild(clone);
                // Cleanup the cloned script after execution
                setTimeout(() => { try { clone.remove(); } catch (_) {} }, 0);
              });
            } catch (_) {}

            // Re-initialize AlpineJS on the newly injected DOM so modals and listeners (x-on:open-modal) become active
            try {
              if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                window.Alpine.initTree(main);
              }
            } catch (_) {}
          }
          // Active state in sidebar
          links.forEach(l => l.removeAttribute('aria-current'));
          if (clicked) clicked.setAttribute('aria-current','page');
          try { localStorage.setItem('active-nav-href', clicked?.getAttribute('href') || url); } catch {}
          // Close mobile drawer if open
          if (body.classList.contains('nav-open')) {
            body.classList.remove('nav-open');
            if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
          }
          restoreSidebarScroll();
          ensureActiveVisible();
          if (typeof window.initPageWidgets === 'function') {
            try { window.initPageWidgets(); } catch (e) {}
          }
        } catch {
          window.location.assign(url);
        }
      }

      // Restore sidebar scroll on load and persist on unload
      restoreSidebarScroll();
      window.addEventListener('beforeunload', saveSidebarScroll);

      links.forEach(a => {
        a.addEventListener('click', (ev) => {
          if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || a.target === '_blank') return;
          ev.preventDefault();
          pjaxNavigate(a.href, a);
        });
      });

      // PJAX-enable pagination links via delegated handler on the document (works after PJAX replaces main)
      try {
        if (!window.__pjaxPaginationBound) {
          document.addEventListener('click', (ev) => {
            const link = ev.target && ev.target.closest ? ev.target.closest('a') : null;
            if (!link) return;

            // Only handle pagination clicks that are inside the main content area
            const inMain = !!link.closest('main.content');
            if (!inMain) return;

            // Detect Laravel pagination patterns (Tailwind/Bootstrap/custom)
            const inTailwindNav = !!link.closest('nav[role="navigation"]');
            const inBootstrapUl = !!link.closest('ul.pagination');
            const relPaginated = (link.rel === 'next' || link.rel === 'prev');
            const dataPjax = (link.getAttribute('data-pjax') === '1');
            const ariaPaginated = /pagination/i.test(String(link.getAttribute('aria-label') || ''));
            const href = String(link.href || '');
            const queryPaginated = /[?&](page|ra_page|rb_page|rp|p)=\d+/i.test(href);
 
            const isPagination = inTailwindNav || inBootstrapUl || relPaginated || dataPjax || ariaPaginated || queryPaginated;
            if (!isPagination) return;

            if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || link.target === '_blank') return;
            ev.preventDefault();
            pjaxNavigate(link.href);
          }, true);
          window.__pjaxPaginationBound = true;
        }
      } catch (_) {}

      window.addEventListener('popstate', (ev) => {
        if (ev.state && ev.state.pjax) {
          const href = location.href;
          const match = Array.from(links).find(x => (x.href || '') === href);
          pjaxNavigate(href, match || undefined);
        }
      });

      if (!document.querySelector('.nav-link[aria-current="page"]')) {
        try {
          const href = localStorage.getItem('active-nav-href');
          if (href) {
            const a = links.find(x => (x.getAttribute('href') || '') === href || (x.getAttribute('href') || '').endsWith(href));
            if (a) a.setAttribute('aria-current', 'page');
          }
        } catch {}
      }
      // Ensure the active item is visible on initial load
      requestAnimationFrame(ensureActiveVisible);
      
      // Initialize Dashboard Trends on first load
      try { if (typeof window.initPageWidgets === "function") { window.initPageWidgets(); } } catch (e) {}

      // CRUD banner auto-dismiss + close
      const crudBanner = document.getElementById('crudBanner');
      const crudBannerClose = document.getElementById('crudBannerClose');
      if (crudBanner) {
        const closeNow = () => {
          crudBanner.classList.add('hide');
          setTimeout(() => {
            try { crudBanner.remove(); } catch (e) { crudBanner.style.display = 'none'; }
          }, 220);
        };
        if (crudBannerClose) {
          crudBannerClose.addEventListener('click', (e) => {
            e.preventDefault();
            closeNow();
          });
        }
        // auto-hide after 3.5s
        setTimeout(closeNow, 3500);
      }
    })();
    </script>
</body>
</html>
