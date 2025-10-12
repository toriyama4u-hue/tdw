<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        @if ((request()->routeIs('login') || request()->routeIs('register')) && !request()->routeIs('consumer.*'))
            <style>
                /* Admin split-screen layout (Login/Register) */
                .admin-split {
                    display: grid;
                    grid-template-columns: 1fr 520px; /* left image | right panel */
                    min-height: 100vh;
                    width: 100%;
                    /* Use the branded image across the whole container so it shows behind the card too */
                    background-image: url('/images/tagoloan Background.jpg');
                    background-size: cover;
                    background-position: 70% center; /* shift artwork toward the right to remove plain white behind card */
                    background-repeat: no-repeat;
                    background-color: #ffffff; /* fallback */
                }
                .admin-left-bg {
                    /* Background now applied to .admin-split (container). Keep this column transparent. */
                    background: transparent;
                }
                .admin-right-panel {
                    background: transparent; /* remove white panel behind the card */
                    border-left: none;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: clamp(24px, 4vw, 48px);
                }
                .admin-panel-inner {
                    width: 100%;
                    max-width: 520px; /* target ~520px content width */
                }
                /* Mobile/tablet: prioritize the white panel, hide the image */
                @media (max-width: 1024px) {
                    .admin-split {
                        grid-template-columns: 1fr;
                    }
                    .admin-left-bg {
                        display: none;
                    }
                    .admin-right-panel {
                        border-left: none;
                    }
                    .admin-panel-inner {
                        max-width: 520px;
                        width: min(100%, 560px);
                    }
                }
            </style>
        @endif
        @if (request()->routeIs('consumer.login') || request()->routeIs('consumer.register'))
            <style>
                .consumer-login-bg{
                    background-image: url('/images/waterbackground.jpg');
                    background-size: cover;
                    background-position: center;
                    background-repeat: no-repeat;
                    background-attachment: fixed; /* keep background stable to avoid blur on scroll */
                }
                .consumer-login-card{
                    background:#ffffff;
                    border:1px solid rgba(99,102,241,0.15);
                    box-shadow: 0 10px 25px rgba(0,0,0,.15);
                    border-radius: .75rem;
                }
                .consumer-login-card label{ color:#111827; }
                .consumer-login-card a{ color:#1e40af; }
                .consumer-login-card a:hover{ color:#1d4ed8; }
                .consumer-login-card .text-gray-600{ color:#334155; }

                .consumer-login-card input,
                .consumer-login-card select,
                .consumer-login-card textarea{
                    background-color:#ffffff !important;
                    border:1px solid #cbd5e1;
                    color:#111827;
                    border-radius:.5rem;
                    box-shadow: 0 1px 2px rgba(0,0,0,.04);
                }
                .consumer-login-card input::placeholder{ color:#64748b; }
                .consumer-login-card input:focus,
                .consumer-login-card select:focus,
                .consumer-login-card textarea:focus{
                    outline:none;
                    border-color:#6366f1;
                    box-shadow: 0 0 0 4px rgba(99,102,241,.15);
                }
            </style>
        @endif
        @if (request()->routeIs('consumer.register'))
            <style>
                /* Lock page background; allow only the registration card to scroll to prevent background blur */
                .consumer-auth-root {
                    height: 100vh;
                    overflow: hidden;
                }
                .consumer-auth-card-scroll {
                    max-height: calc(100vh - 160px); /* leave space for header/logo area */
                    overflow: auto;
                    -webkit-overflow-scrolling: touch; /* smooth iOS scroll */
                }
            </style>
        @endif
    </head>
    <body class="font-sans text-gray-900 antialiased">
        @php
            // Apply background on Admin login/register and Consumer login/register
            $isAdminAuth = (request()->routeIs('login') || request()->routeIs('register')) && !request()->routeIs('consumer.*');
            $isConsumerAuth = request()->routeIs('consumer.login') || request()->routeIs('consumer.register');
        @endphp
        @if ($isAdminAuth)
            <div class="admin-split">
                <div class="admin-left-bg" role="presentation" aria-hidden="true"></div>
                <div class="admin-right-panel">
                    <div class="admin-panel-inner">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        @else
            <div class="relative min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-8 lg:pt-10 {{ $isConsumerAuth ? 'consumer-login-bg' : 'bg-gray-100' }}{{ request()->routeIs('consumer.register') ? ' consumer-auth-root' : '' }}">
                @if ($isConsumerAuth)
                    <div class="flex items-center gap-3">
                        @if (request()->routeIs('consumer.login'))
                            <img src="{{ asset('images/water2.gif') }}" alt="Water animation" class="w-20 h-20 object-contain" />
                        @elseif (request()->routeIs('consumer.register'))
                            <img src="{{ asset('images/water.gif') }}" alt="Water animation" class="w-20 h-20 object-contain" />
                        @endif
                        <img src="{{ asset('images/water district.jpg') }}" alt="Water District" class="w-20 h-20 rounded-full shadow ring-2 ring-white/70 object-cover" />
                    </div>
                @endif

                <div class="w-full {{ $isConsumerAuth ? 'sm:max-w-lg' : 'sm:max-w-md' }} mt-6 px-6 py-6 {{ $isConsumerAuth ? 'consumer-login-card' : 'bg-white shadow-md' }} {{ request()->routeIs('consumer.register') ? 'consumer-auth-card-scroll' : 'overflow-hidden' }} sm:rounded-lg">
                    {{ $slot }}
                </div>
            </div>
        @endif
    </body>
</html>

