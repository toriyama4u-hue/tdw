<x-guest-layout>
    <style>
        /* Admin split-screen panel – right side uses a clean centered white card */
        .admin-form{ display:block; }
        .admin-card{
            background:#ffffff; /* keep the white card surface */
            border:1px solid rgba(17,24,39,0.08);
            border-radius:16px;
            box-shadow:none !important; /* remove any card drop shadow */
            filter:none !important;     /* ensure no filter-based shadow applies */
            padding:24px;
            width:100%;
            max-width:520px;       /* aligns with right panel target width */
            margin:0 auto;         /* horizontally center inside right panel */
        }
        @media (min-width:1024px){
            .admin-card{ padding:28px; }
        }

        /* Header */
        .head{
            display:flex; flex-direction:column; align-items:center; justify-content:center; gap:10px;
            padding-bottom:12px; margin-bottom:12px;
            border-bottom:1px solid #eaeef6;
        }
        .head .logo{
            width:48px; height:48px; border-radius:9999px; object-fit:cover;
            border:1px solid #e5e7eb; box-shadow:0 1px 2px rgba(2,6,23,.08);
        }
        .head .title{
            margin:0; font-size:20px; line-height:1.25; font-weight:800; color:#0f172a;
            letter-spacing:-0.01em; text-align:center;
        }
        .head .sub{
            margin:2px 0 0; color:#64748b; font-size:13px; text-align:center;
        }

        /* Fields */
        .admin-form label{
            color:#0f172a; font-weight:600; font-size:13px; margin-bottom:6px; display:block;
        }
        .admin-form .input-wrap{ position:relative; }
        .admin-form .left-icon{
            position:absolute; left:12px; top:50%; transform:translateY(-50%);
            color:#9aa1b2; display:inline-flex; width:20px; height:20px;
        }
        .admin-form input[type="email"],
        .admin-form input[type="password"]{
            height:46px; border:1.5px solid #d6dbe6; border-radius:12px;
            padding:10px 12px 10px 44px; box-shadow:none;
            color:#0f172a; background:#ffffff !important; width:100%;
            transition: none;
        }
        .admin-form input::placeholder{ color:#9aa1b2; }
        .admin-form input:focus{
            outline:none; border-color:#2563eb; box-shadow:none;
        }

        /* Keep autofilled inputs visually consistent (Chrome/Edge/Safari) */
        .admin-form input:-webkit-autofill,
        .admin-form input:-webkit-autofill:hover,
        .admin-form input:-webkit-autofill:focus,
        .admin-form input:-webkit-autofill:active{
            -webkit-text-fill-color:#0f172a !important;
            -webkit-box-shadow: 0 0 0px 1000px #ffffff inset !important;
            box-shadow: 0 0 0px 1000px #ffffff inset !important;
            caret-color:#0f172a !important;
            transition: background-color 999999s ease-in-out 0s !important; /* suppress yellow flash */
        }
        /* Prevent background bleed on iOS Safari */
        .admin-form input{
            background-clip: padding-box;
        }

        .admin-form #pwToggleWrap{ right:.5rem; }

        /* Row with remember + forgot */
        .admin-form .actions{
            display:flex; align-items:center; justify-content:space-between;
            margin:8px 0 8px;
        }

        /* Primary button */
        .admin-form .btn-login{
            width:100%; height:46px; border-radius:12px; border:0;
            background:linear-gradient(135deg,#2563eb 0%,#1e3a8a 100%); color:#ffffff;
            font-weight:800; letter-spacing:.02em;
            box-shadow:none !important; /* remove button drop shadow so nothing shows behind the card */
        }
        .admin-form .btn-login:hover{ filter:brightness(1.07); }
        .admin-form .footer-link{ display:block; text-align:center; margin-top:6px; color:#6b7280; }
        .admin-form .status{ display:block; }
    </style>

    <div class="admin-form">
        <div class="admin-card">
            <div class="head">
                <img src="{{ asset('images/water district.jpg') }}" alt="Water District" class="logo" />
                <div>
                    <h1 class="title">Admin Sign In</h1>
                    <p class="sub">Use your admin credentials to continue</p>
                </div>
            </div>

                    <!-- Session Status -->
                    <x-auth-session-status class="mb-4 status" :status="session('status')" />
    
                    <form method="POST" action="{{ route('login') }}" class="space-y-6">
                        @csrf

                <!-- Email Address -->
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <div class="input-wrap relative mt-1">
                        <span class="left-icon pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M4 4h16v16H4z" fill="none"></path>
                                <path d="M22 6.5l-10 7-10-7"></path>
                            </svg>
                        </span>
                        <x-text-input id="email"
                                      class="block w-full pl-10"
                                      type="email"
                                      name="email"
                                      :value="old('email')"
                                      placeholder="admin@example.com"
                                      required
                                      autofocus
                                      autocomplete="username" />
                    </div>
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Password -->
                <div>
                    <x-input-label for="password" :value="__('Password')" />
                    <div class="input-wrap relative mt-1">
                        <span class="left-icon pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M12 17a2 2 0 0 0 2-2V9a4 4 0 1 0-8 0v6a2 2 0 0 0 2 2h4z"></path>
                                <path d="M6 11h12v6a4 4 0 0 1-4 4H10a4 4 0 0 1-4-4v-6z" opacity="0"></path>
                            </svg>
                        </span>
                        <x-text-input id="password"
                                      class="peer block w-full pl-10 pr-12"
                                      type="password"
                                      name="password"
                                      placeholder="••••••••"
                                      required
                                      autocomplete="current-password"
                                      autocapitalize="off"
                                      autocorrect="off"
                                      spellcheck="false"
                                      inputmode="text" />
                        <!-- Show/Hide password toggle -->
                        <span id="pwToggleWrap" style="position:absolute; right:.5rem; top:0; bottom:0; display:flex; align-items:center; z-index:10;">
                            <button type="button"
                                    id="togglePassword"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                    aria-controls="password"
                                    class="inline-flex h-8 w-8 items-center justify-center text-gray-500 hover:text-gray-700 focus:outline-none cursor-pointer select-none rounded-full hover:bg-gray-100/70 transition-transform duration-150 active:scale-95">
                                <!-- Eye (show) -->
                                <svg id="icon-eye" class="h-5 w-5 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <!-- Eye Off (hide) -->
                                <svg id="icon-eye-off" class="hidden h-5 w-5 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M3 3l18 18"></path>
                                    <path d="M10.58 10.58A3 3 0 0 0 12 15a3 3 0 0 0 3-3 3 3 0 0 0-.42-1.54"></path>
                                    <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.78 21.78 0 0 1-3.84 5.15"></path>
                                    <path d="M6.18 6.18A21.89 21.89 0 0 0 1 12s4 8 11 8c2.05 0 3.94-.56 5.6-1.52"></path>
                                </svg>
                            </button>
                        </span>
                    </div>
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Remember / Forgot -->
                <div class="actions">
                    <label for="remember_me" class="inline-flex items-center gap-2 select-none cursor-pointer text-gray-700">
                        <input id="remember_me"
                               type="checkbox"
                               class="h-4 w-4 rounded-md border-slate-300 text-indigo-600 focus:ring-indigo-500 focus:ring-offset-0"
                               name="remember"
                               value="1"
                               @checked(old('remember'))>
                        <span class="text-sm text-slate-700">{{ __('Remember me') }}</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a class="text-sm font-medium text-indigo-600 hover:text-indigo-700 hover:underline focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                           href="{{ route('password.request') }}">
                            {{ __('Forgot password?') }}
                        </a>
                    @endif
                </div>

                <!-- Submit -->
                <div class="space-y-3">
                    <button type="submit" class="btn-login">
                        LOG IN
                    </button>

                    <div class="footer-link" style="color: #6b7280; font-size: 13px; text-align: center; padding: 8px; background: #f9fafb; border-radius: 8px; margin-top: 12px;">
                        <strong>🔒 Admin Access Only</strong><br>
                        Contact your system administrator for access credentials.
                    </div>
                </div>
            </form>

            <script>
                (function () {
                    const input = document.getElementById('password');
                    const btn = document.getElementById('togglePassword');
                    const eye = document.getElementById('icon-eye');
                    const eyeOff = document.getElementById('icon-eye-off');
                    const wrap = document.getElementById('pwToggleWrap');

                    if (!btn || !input || !eye || !eyeOff) return;

                    // Ensure the icon state always matches the field type, including on initial render.
                    const syncUI = () => {
                        const hidden = input.type === 'password';

                        if (hidden) {
                            // Password masked: show "eye", hide "eye-off".
                            eye.classList.remove('hidden');
                            eyeOff.classList.add('hidden');
                            eye.setAttribute('aria-hidden', 'false');
                            eyeOff.setAttribute('aria-hidden', 'true');
                            btn.setAttribute('aria-pressed', 'false');
                            btn.setAttribute('aria-label', 'Show password');
                        } else {
                            // Password visible: show "eye-off", hide "eye".
                            eye.classList.add('hidden');
                            eyeOff.classList.remove('hidden');
                            eye.setAttribute('aria-hidden', 'true');
                            eyeOff.setAttribute('aria-hidden', 'false');
                            btn.setAttribute('aria-pressed', 'true');
                            btn.setAttribute('aria-label', 'Hide password');
                        }
                    };

                    // Initialize correct icon state on load (handles any prior mismatch).
                    syncUI();

                    // Keep focus on the password field when interacting with the toggle to avoid focus flicker.
                    const preventFocusLoss = (e) => { e.preventDefault(); };
                    btn.addEventListener('mousedown', preventFocusLoss);
                    btn.addEventListener('pointerdown', preventFocusLoss);
                    btn.addEventListener('touchstart', preventFocusLoss);

                    // On reload or BFCache restore, enforce masked password and sync icons
                    window.addEventListener('pageshow', (ev) => {
                        if (input && input.type !== 'password') input.type = 'password';
                        syncUI();
                        try { console.log('login.pageshow', { type: input.type }); } catch {}
                    });

                    // Debug: indicate script initialized
                    try { console.log('login.toggle.init', { bound: btn.dataset.pwBound || '0' }); } catch {}

                    // Bind only once, even if this script executes multiple times (e.g., HMR/back-forward cache)
                    if (btn.dataset.pwBound !== '1') {
                        btn.dataset.pwBound = '1';

                        btn.addEventListener('click', (e) => {
                            e.preventDefault(); // ensure no accidental form submission
                            e.stopPropagation(); // avoid any parent click handlers

                            const wasFocused = document.activeElement === input;
                            let start = null, end = null;

                            try {
                                start = input.selectionStart;
                                end = input.selectionEnd;
                            } catch {}

                            try { console.log('login.toggle.click:before', { type: input.type, sel: [start, end], focused: wasFocused }); } catch {}

                            const hidden = input.type === 'password';
                            // Preserve value across type switch (edge-case browsers may clear it)
                            const currentValue = input.value;

                            // Toggle visibility
                            input.type = hidden ? 'text' : 'password';

                            // Restore value if the browser cleared it on type change
                            if (input.value !== currentValue) {
                                input.value = currentValue;
                            }

                            // Restore focus and caret position for consistent UX
                            if (wasFocused) {
                                try {
                                    input.focus({ preventScroll: true });
                                } catch {
                                    input.focus();
                                }
                                try {
                                    if (start !== null && end !== null) {
                                        input.setSelectionRange(start, end);
                                    } else {
                                        const len = input.value ? input.value.length : 0;
                                        input.setSelectionRange(len, len);
                                    }
                                } catch {}
                            }

                            try { console.log('login.toggle.click:after', { type: input.type }); } catch {}

                            syncUI();

                            btn.classList.add('scale-110');
                            setTimeout(() => btn.classList.remove('scale-110'), 120);
                        });
                    } else {
                        // Ensure UI matches current state if already bound.
                        syncUI();
                    }
                })();
            </script>
        </div>
    </div>
</x-guest-layout>
