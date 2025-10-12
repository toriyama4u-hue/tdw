@extends('layouts.admin')

@section('content')
    <style>
        /* Toast animation */
        @keyframes toast-in { from { transform: translateY(16px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        @keyframes toast-out { to { transform: translateY(16px); opacity: 0; } }
        .toast {
            position: fixed; right: 24px; bottom: 24px; z-index: 60;
            background: #111827; color: #fff; border-radius: 10px; padding: 12px 14px;
            display: none; align-items: center; gap: 10px; box-shadow: 0 8px 24px rgba(0,0,0,.25);
        }
        .toast.show { display: inline-flex; animation: toast-in .25s ease both; }
        .toast.hide { animation: toast-out .25s ease forwards; }
        .dot { width:10px;height:10px;border-radius:999px;display:inline-block;margin-right:6px; }
        .dot-info{ background:#3b82f6; } .dot-warning{ background:#f59e0b; }
        .dot-error{ background:#ef4444; } .dot-success{ background:#10b981; }
        .hint { font-size:12px;color:#6b7280;margin-top:4px; }
        .legend { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
        .preview-card { background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px; }
        .preview-title { font-weight:600;color:#111827;margin:0; }
        .preview-date { color:#6b7280;font-size:12px; }
        .badge{
          font-size:12px; padding:2px 8px; border-radius: 999px; display:inline-block;
        }
        .badge-success{ background:#ecfdf5; color:#065f46; }
        .badge-danger{ background:#fee2e2; color:#991b1b; }
        .badge-warning{ background:#fef3c7; color:#92400e; }
        .badge-muted{ background:#f3f4f6; color:#374151; }
    </style>

    <div class="toolbar">
        <div>
            <h1 class="page-title">Announcements</h1>
            <div class="help">Publish updates that appear in Consumer portal Notifications.</div>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-ghost">← Back to Dashboard</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error">
            <div style="font-weight:600;margin-bottom:6px;">There were some problems with your input:</div>
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li style="margin:2px 0;">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('status'))
        <span id="flash-status" data-message="{{ session('status') }}" style="display:none"></span>
    @endif

    <div class="grid grid-2" style="align-items:start;">
        <!-- Create form -->
        <div class="card">
            <div class="card-header">Create Announcement</div>
            <div class="card-body">
                <div class="legend" style="margin-bottom:10px;">
                    <span class="help">Severity legend:</span>
                    <span class="badge badge-muted">Info</span>
                    <span class="badge badge-warning">Warning</span>
                    <span class="badge badge-danger">Error</span>
                    <span class="badge badge-success">Success</span>
                </div>

                <form method="POST" action="{{ route('announcements.store') }}" id="announceForm" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div>
                            <label for="title" class="form-label">Title</label>
                            <input id="title" name="title" type="text" class="input"
                                   value="{{ old('title') }}" required
                                   placeholder="e.g. Scheduled Maintenance on Sept 25, 10PM–12AM">
                            <div class="help">Short headline. Shown prominently to consumers.</div>
                        </div>
                        <div style="grid-column:1 / -1;">
                            <label for="message" class="form-label">Message</label>
                            <textarea id="message" name="message" class="textarea" rows="6" required
                                      placeholder="Provide context, affected areas, and expected resolution time...">{{ old('message') }}</textarea>
                            <div class="help">Use clear, concise language. Line breaks are preserved.</div>
                        </div>
                        <div>
                            <label for="severity" class="form-label">Severity</label>
                            @php $sev = old('severity', 'info'); @endphp
                            <select id="severity" name="severity" class="select">
                                <option value="info" {{ $sev === 'info' ? 'selected' : '' }}>Info</option>
                                <option value="warning" {{ $sev === 'warning' ? 'selected' : '' }}>Warning</option>
                                <option value="error" {{ $sev === 'error' ? 'selected' : '' }}>Error</option>
                                <option value="success" {{ $sev === 'success' ? 'selected' : '' }}>Success</option>
                            </select>
                            <div class="help">Determines badge color and emphasis.</div>
                        </div>
                        <div>
                            <label for="published_at" class="form-label">Publish At</label>
                            <div style="display:flex; gap:8px; align-items:center;">
                                <input id="published_at" name="published_at" type="datetime-local" class="input"
                                       value="{{ old('published_at') }}">
                                <button type="button" class="btn btn-sm btn-ghost" id="btnNow">Now</button>
                                <button type="button" class="btn btn-sm btn-ghost" id="btnClearPub">Clear</button>
                            </div>
                            <div class="help">Leave blank to publish immediately.</div>
                        </div>
                        <div>
                            <label for="expires_at" class="form-label">Expires At</label>
                            <div style="display:flex; gap:8px; align-items:center;">
                                <input id="expires_at" name="expires_at" type="datetime-local" class="input"
                                       value="{{ old('expires_at') }}">
                                <button type="button" class="btn btn-sm btn-ghost" id="btnClearExp">Clear</button>
                            </div>
                            <div class="help">Optional. After this time, it no longer appears to consumers.</div>
                        </div>
                    </div>

                    <div class="stack" style="margin-top:14px;">
                        <button type="submit" class="btn btn-primary">
                            Publish Announcement
                        </button>
                        <button type="reset" class="btn">Reset</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Live Preview + Recent list -->
        <div class="grid" style="gap:16px;">
            <div class="card">
                <div class="card-header">Live Preview (Consumer view)</div>
                <div class="card-body">
                    <div class="preview-card" id="preview">
                        <div style="display:flex; align-items:center; gap:10px; margin-bottom:6px;">
                            <span id="pSev" class="badge badge-muted">Info</span>
                            <h3 id="pTitle" class="preview-title">Your announcement title</h3>
                            <span class="preview-date" id="pDate" style="margin-left:auto;">{{ now()->toDayDateTimeString() }}</span>
                        </div>
                        <div id="pMsg" style="color:#374151; white-space:pre-line;">
                            Write your message. This is how consumers will see it.
                        </div>
                    </div>
                    <div class="help" style="margin-top:8px;">Preview updates as you type. Date reflects publish time (or now).</div>
                </div>
            </div>

            <div class="card" style="padding:0;">
                <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                    <span>Recent Announcements</span>
                    <a href="{{ route('announcements.index') }}" class="link" style="color:#6b7280;">Refresh</a>
                </div>
                <div class="card-body" style="padding:0;">
                    @forelse ($announcements as $a)
                        @php
                            $badgeClass = match($a->severity ?? 'info') {
                                'error' => 'badge badge-danger',
                                'warning' => 'badge badge-warning',
                                'success' => 'badge badge-success',
                                default => 'badge badge-muted',
                            };
                        @endphp
                        <div style="padding:12px 16px; border-bottom:1px solid #f3f4f6;">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span class="{{ $badgeClass }}">{{ ucfirst($a->severity ?? 'info') }}</span>
                                <div style="font-weight:600;color:#111827;">{{ $a->title }}</div>
                                <div style="margin-left:auto;color:#6b7280;font-size:12px;">
                                    {{ optional($a->published_at)->toDayDateTimeString() ?? 'Now' }}
                                    @if($a->expires_at)
                                        · expires {{ optional($a->expires_at)->toDayDateTimeString() }}
                                    @endif
                                </div>
                            </div>
                            <div style="color:#374151;font-size:14px;margin-top:6px;white-space:pre-line;">{{ $a->message }}</div>
                        </div>
                    @empty
                        <div style="padding:16px;color:#6b7280;text-align:center;">No announcements yet.</div>
                    @endforelse

                    @if(method_exists($announcements, 'links'))
                        <div style="padding:12px 16px;">
                            {{ $announcements->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Toast -->
    <div id="publishToast" class="toast" role="status" aria-live="polite" aria-atomic="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" style="stroke:#10b981;stroke-width:2;">
            <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span id="toastText">Announcement published.</span>
    </div>

    <script>
        (function(){
            const $ = (sel) => document.querySelector(sel);

            // Quick setters for schedule
            const nowLocal = () => {
                const d = new Date();
                d.setSeconds(0,0);
                const pad = (n) => String(n).padStart(2,'0');
                return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
            };
            const pub = $('#published_at'), exp = $('#expires_at');
            const btnNow = $('#btnNow'), btnClearPub = $('#btnClearPub'), btnClearExp = $('#btnClearExp');
            if (btnNow && pub) btnNow.addEventListener('click', () => pub.value = nowLocal());
            if (btnClearPub && pub) btnClearPub.addEventListener('click', () => pub.value = '');
            if (btnClearExp && exp) btnClearExp.addEventListener('click', () => exp.value = '');

            // Live preview bindings
            const title = $('#title'), msg = $('#message'), sev = $('#severity');
            const pTitle = $('#pTitle'), pMsg = $('#pMsg'), pSev = $('#pSev'), pDate = $('#pDate');

            const applySev = (v) => {
                pSev.className = 'badge ' + ({
                    error: 'badge-danger',
                    warning: 'badge-warning',
                    success: 'badge-success',
                    info: 'badge-muted'
                }[String(v||'info').toLowerCase()] || 'badge-muted');
                pSev.textContent = (String(v||'info')[0]||'I').toUpperCase() + String(v||'info').slice(1);
            };

            const update = () => {
                pTitle.textContent = title && title.value ? title.value : 'Your announcement title';
                pMsg.textContent = msg && msg.value ? msg.value : 'Write your message. This is how consumers will see it.';
                applySev(sev ? sev.value : 'info');
                try {
                    const dt = pub && pub.value ? new Date(pub.value) : new Date();
                    pDate.textContent = dt.toLocaleString();
                } catch { pDate.textContent = new Date().toLocaleString(); }
            };

            ['input','change'].forEach(evt => {
                if (title) title.addEventListener(evt, update);
                if (msg) msg.addEventListener(evt, update);
                if (sev) sev.addEventListener(evt, update);
                if (pub) pub.addEventListener(evt, update);
            });
            update();

            // Toast after publish
            const flash = $('#flash-status');
            const toast = $('#publishToast');
            const toastText = $('#toastText');
            if (flash && toast) {
                const msg = flash.getAttribute('data-message') || 'Announcement published.';
                toastText.textContent = msg;
                toast.classList.add('show');
                setTimeout(() => { toast.classList.add('hide'); }, 2200);
                setTimeout(() => { toast.classList.remove('show','hide'); toast.style.display = 'none'; }, 2600);
            }
        })();
    </script>
@endsection