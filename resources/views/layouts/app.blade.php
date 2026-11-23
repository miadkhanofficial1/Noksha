<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Noksha')</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,600;6..96,700&family=Cormorant+Garamond:wght@600;700&family=Courgette&family=Hind+Siliguri:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Satisfy&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        editorial: ['"Bodoni Moda"', '"Cormorant Garamond"', 'serif'],
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            DEFAULT: '#20165c',
                            dark: '#181045',
                            light: '#2c1e7a',
                            purple: '#20165c',
                        },
                        accent: {
                            DEFAULT: '#f47402',
                            hover: '#d96602',
                            tangerine: '#f47402',
                            light: '#ff8a1e',
                        },
                        charcoal: {
                            DEFAULT: '#121826',
                            muted: '#1e293b',
                            soft: '#334155',
                        },
                        noksha: {
                            primary: '#20165c',
                            secondary: '#f47402',
                            accent: '#f47402',
                            dark: '#121826',
                            surface: '#ffffff',
                            light: '#f8fafc',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])

    <style>
        [x-cloak] {
            display: none !important;
        }

        /* ========================================================= */
        /* GLOBAL BUTTON & TAB CONTRAST & HOVER / FOCUS / ACTIVE FIX */
        /* ========================================================= */
        
        /* Primary Buttons: Always keep crisp text-white on hover, active, focus */
        .btn-noksha,
        .btn-primary,
        button.bg-\[\#20165c\],
        a.bg-\[\#20165c\],
        button[class*="bg-[#20165c]"],
        a[class*="bg-[#20165c]"],
        button[class*="bg-brand"],
        a[class*="bg-brand"] {
            color: #ffffff !important;
        }

        .btn-noksha:hover,
        .btn-primary:hover,
        button.bg-\[\#20165c\]:hover,
        a.bg-\[\#20165c\]:hover,
        button[class*="bg-[#20165c]"]:hover,
        a[class*="bg-[#20165c]"]:hover,
        button[class*="bg-brand"]:hover,
        a[class*="bg-brand"]:hover {
            background-color: #170f45 !important;
            color: #ffffff !important;
        }

        .btn-noksha:focus,
        .btn-noksha:focus-visible,
        .btn-primary:focus,
        .btn-primary:focus-visible,
        button.bg-\[\#20165c\]:focus,
        button.bg-\[\#20165c\]:focus-visible,
        a.bg-\[\#20165c\]:focus,
        a.bg-\[\#20165c\]:focus-visible,
        button[class*="bg-[#20165c]"]:focus,
        button[class*="bg-[#20165c]"]:focus-visible,
        a[class*="bg-[#20165c]"]:focus,
        a[class*="bg-[#20165c]"]:focus-visible,
        button[class*="bg-brand"]:focus,
        button[class*="bg-brand"]:focus-visible,
        a[class*="bg-brand"]:focus,
        a[class*="bg-brand"]:focus-visible {
            background-color: #20165c !important;
            color: #ffffff !important;
            outline: none !important;
        }

        .btn-noksha:active,
        .btn-noksha.active,
        .btn-primary:active,
        .btn-primary.active,
        button.bg-\[\#20165c\]:active,
        button.bg-\[\#20165c\].active,
        a.bg-\[\#20165c\]:active,
        a.bg-\[\#20165c\].active,
        button[class*="bg-[#20165c]"]:active,
        button[class*="bg-[#20165c]"].active,
        a[class*="bg-[#20165c]"]:active,
        a[class*="bg-[#20165c]"].active,
        button[class*="bg-brand"]:active,
        button[class*="bg-brand"].active,
        a[class*="bg-brand"]:active,
        a[class*="bg-brand"].active {
            background-color: #170f45 !important;
            color: #ffffff !important;
        }

        .btn-noksha svg,
        .btn-noksha i,
        .btn-primary svg,
        .btn-primary i,
        button[class*="bg-[#20165c]"] svg,
        button[class*="bg-[#20165c]"] i,
        a[class*="bg-[#20165c]"] svg,
        a[class*="bg-[#20165c]"] i {
            color: #ffffff !important;
        }

        /* Dashboard Tab Pills Hover & Active System */
        .dash-tab-btn {
            color: #475569 !important;
            background-color: transparent !important;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            outline: none !important;
        }
        .dash-tab-btn svg,
        .dash-tab-btn i {
            color: inherit !important;
            stroke: currentColor !important;
            transition: color 0.2s ease;
        }
        .dash-tab-btn:hover:not(.active) {
            background-color: #f1f5f9 !important;
            color: #20165c !important;
        }
        .dash-tab-btn:hover:not(.active) svg,
        .dash-tab-btn:hover:not(.active) i {
            color: #20165c !important;
        }
        .dash-tab-btn:focus:not(.active),
        .dash-tab-btn:focus-visible:not(.active) {
            outline: none !important;
            background-color: #f1f5f9 !important;
            color: #20165c !important;
        }
        .dash-tab-btn.active {
            background-color: #20165c !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1) !important;
        }
        .dash-tab-btn.active svg,
        .dash-tab-btn.active i {
            color: #ffffff !important;
            stroke: currentColor !important;
        }
        .dash-tab-btn.active .dash-tab-badge,
        .dash-tab-btn.active span[class*="rounded-full"] {
            background-color: rgba(255, 255, 255, 0.25) !important;
            color: #ffffff !important;
            border-color: transparent !important;
        }
        .dash-tab-btn.active:hover {
            background-color: #170f45 !important;
            color: #ffffff !important;
        }
        .dash-tab-btn.active:hover svg,
        .dash-tab-btn.active:hover i {
            color: #ffffff !important;
        }
        .dash-tab-btn.active:focus,
        .dash-tab-btn.active:focus-visible,
        .dash-tab-btn.active:active {
            background-color: #20165c !important;
            color: #ffffff !important;
            outline: none !important;
            box-shadow: 0 0 0 3px rgba(32, 22, 92, 0.25) !important;
        }
        .dash-tab-btn.active:focus svg,
        .dash-tab-btn.active:focus i,
        .dash-tab-btn.active:active svg,
        .dash-tab-btn.active:active i {
            color: #ffffff !important;
        }

        .lang-switcher-pill {
            background: rgba(108, 76, 241, 0.08);
            border: 1px solid rgba(108, 76, 241, 0.18);
            border-radius: 50rem;
            padding: 0.2rem;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .lang-switcher-btn {
            border-radius: 50rem;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 700;
            text-decoration: none;
            color: #4B5563;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .lang-switcher-btn:hover {
            color: #6C4CF1;
        }

        .lang-switcher-btn.active {
            background: linear-gradient(135deg, #6C4CF1 0%, #5A3DE0 100%);
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(108, 76, 241, 0.35);
        }

        html.dark .lang-switcher-pill {
            background: rgba(99, 102, 241, 0.15);
            border-color: rgba(99, 102, 241, 0.25);
        }

        html.dark .lang-switcher-btn {
            color: #9CA3AF;
        }

        html.dark .lang-switcher-btn:hover {
            color: #A5B4FC;
        }
    </style>
</head>
<body class="bg-[#ffffff] text-[#121826] min-h-screen selection:bg-[#20165c] selection:text-white d-flex flex-column font-sans">

    <!-- INITIAL PRELOADER / SPLASH SCREEN -->
    @include('partials.preloader')

    <!-- HEADER NAVIGATION -->
    @include('layouts.navigation')

    <!-- MAIN CONTENT AREA -->
    <main class="flex-grow-1 bg-[#ffffff]">
        @yield('content')
    </main>

    <!-- FOOTER -->
    @include('layouts.footer')

    <!-- GLOBAL IPHONE DYNAMIC-ISLAND / TEARDROP NOTIFICATION PILL -->
    @php
        $flashType = null;
        $flashMessage = null;

        if (session('success') || session('status')) {
            $flashType = 'success';
            $flashMessage = session('success') ?? session('status');
        } elseif (session('error')) {
            $flashType = 'error';
            $flashMessage = session('error');
        } elseif (session('warning')) {
            $flashType = 'warning';
            $flashMessage = session('warning');
        } elseif (session('info')) {
            $flashType = 'info';
            $flashMessage = session('info');
        }
    @endphp

    <div id="dynamicIslandNotificationContainer" 
         class="fixed top-[72px] left-1/2 -translate-x-1/2 z-50 pointer-events-none flex flex-col items-center">
        @if($flashMessage)
            <div id="dynamicIslandPill" 
                 class="pointer-events-auto bg-[#20165c]/95 backdrop-blur-md text-white border border-white/15 shadow-2xl shadow-[#20165c]/25 rounded-full px-5 py-2.5 flex items-center gap-3 max-w-md w-max transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] transform -translate-y-6 scale-90 opacity-0 select-none"
                 role="alert">
                <!-- Left Status Icon Badge -->
                <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 text-white shadow-sm
                    @if($flashType === 'success') bg-[#10b981] 
                    @elseif($flashType === 'error') bg-rose-500 
                    @else bg-[#f47402] @endif">
                    @if($flashType === 'success')
                        <i class="bi bi-check-lg text-xs font-bold"></i>
                    @elseif($flashType === 'error')
                        <i class="bi bi-x-lg text-[10px] font-bold"></i>
                    @else
                        <i class="bi bi-exclamation-lg text-xs font-bold"></i>
                    @endif
                </div>

                <!-- Message Text -->
                <span class="text-sm font-medium text-white/95 truncate max-w-[280px] sm:max-w-xs md:max-w-sm">
                    {{ $flashMessage }}
                </span>

                <!-- Subtle Dismiss Button -->
                <button type="button" 
                        onclick="dismissDynamicIsland()" 
                        class="text-white/60 hover:text-white transition ml-1 p-0.5 rounded-full hover:bg-white/10 cursor-pointer focus:outline-none flex items-center justify-center" 
                        title="Dismiss">
                    <i class="bi bi-x text-lg leading-none"></i>
                </button>
            </div>
        @endif
    </div>

    <!-- ========================================================= -->
    <!-- ADMIN ANNOUNCEMENT BROADCAST MODAL (Centered Fullscreen)  -->
    <!-- ========================================================= -->
    <div id="broadcastModal"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm d-none"
         style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; display: flex !important; align-items: center; justify-content: center; z-index: 99999; background: rgba(15,23,42,0.6); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); padding: 1rem; opacity: 0; transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1); pointer-events: none;"
         aria-modal="true" role="dialog" aria-labelledby="broadcastModalTitle">
        
        <!-- Modal Card -->
        <div id="broadcastModalCard"
             class="relative w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl text-center"
             style="position: relative; width: 100%; max-width: 32rem; border-radius: 1rem; border: 1px solid #e2e8f0; background-color: #ffffff; padding: 1.75rem 1.5rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1); text-align: center; color: #121826; transform: scale(0.9) translateY(20px); transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1); overflow: hidden;">
            
            <!-- Top Gradient Accent Strip -->
            <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #20165c, #f47402);"></div>

            <!-- Crisp Close Button ('X') in Top-Right Corner -->
            <button id="broadcastModalClose" type="button" aria-label="Close Announcement"
                    class="absolute top-4 right-4 text-slate-400 hover:text-slate-800 cursor-pointer"
                    style="position: absolute; top: 1rem; right: 1rem; color: #94a3b8; background: transparent; border: none; font-size: 1.25rem; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0.25rem; transition: color 0.2s; z-index: 10;"
                    onmouseover="this.style.color='#121826';"
                    onmouseout="this.style.color='#94a3b8';">
                <i class="bi bi-x-lg"></i>
            </button>

            <!-- Megaphone Announcement Badge & Icon -->
            <div class="mb-3">
                <div style="width: 56px; height: 56px; border-radius: 1rem; background: linear-gradient(135deg, #20165c 0%, #2c1e7a 100%); display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; box-shadow: 0 8px 20px rgba(32, 22, 92, 0.25); border: 2px solid rgba(255, 255, 255, 0.2);">
                    <i class="bi bi-megaphone-fill text-white fs-4"></i>
                </div>
                <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1 rounded-pill mb-1"
                     style="background: rgba(32, 22, 92, 0.08); border: 1px solid rgba(32, 22, 92, 0.15);">
                    <i class="bi bi-patch-check-fill text-[#20165c]" style="font-size: 0.8rem; color: #20165c;"></i>
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #20165c;">
                        Platform Announcement
                    </span>
                </div>
                <h3 id="broadcastModalTitle" class="font-extrabold text-[#121826] mt-2 mb-0 px-3"
                    style="font-size: 1.25rem; line-height: 1.35; color: #121826;"></h3>
            </div>

            <!-- Subtle Divider -->
            <div style="height: 1px; background: linear-gradient(90deg, transparent, rgba(32, 22, 92, 0.15), transparent); margin: 1rem 0;"></div>

            <!-- Message Body -->
            <div class="px-2">
                <p id="broadcastModalMessage" class="text-slate-600 text-center mb-0"
                   style="font-size: 0.925rem; line-height: 1.65; color: #475569; white-space: pre-line; word-break: break-word;"></p>
            </div>

            <!-- Footer with Branding & Date -->
            <div class="d-flex align-items-center justify-content-between pt-3 mt-4 border-top"
                 style="border-color: #f1f5f9 !important;">
                <div class="d-flex align-items-center gap-1.5 text-slate-500" style="font-size: 0.75rem; color: #64748b;">
                    <i class="bi bi-clock-history"></i>
                    <span id="broadcastModalDate" class="font-monospace"></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('images/logo.png') }}" alt="Noksha" style="height: 22px; width: auto; object-fit: contain;">
                    <span class="font-bold text-[#121826]" style="font-size: 0.85rem; color: #121826;">Noksha</span>
                </div>
            </div>

            <!-- Dismiss Button -->
            <div class="mt-3">
                <button id="broadcastModalDismiss" type="button"
                        class="w-full py-2.5 rounded-xl font-bold text-white text-xs shadow-md transition-all"
                        style="width: 100%; padding: 0.65rem 1rem; border-radius: 0.75rem; font-weight: 700; font-size: 0.825rem; background: #20165c; border: 1px solid #181045; color: #ffffff; cursor: pointer; box-shadow: 0 4px 15px rgba(32, 22, 92, 0.25);"
                        onmouseover="this.style.background='#181045';"
                        onmouseout="this.style.background='#20165c';">
                    <i class="bi bi-check2-circle me-1"></i> Understood & Dismiss
                </button>
            </div>

            <!-- Canvas for Festive Confetti -->
            <canvas id="broadcastConfettiCanvas"
                    style="position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 1;"></canvas>
        </div>
    </div>

    <!-- GLOBAL UX SCRIPTS & IPHONE DYNAMIC-ISLAND CONTROLLER -->
    <script>
        // iPhone Dynamic Island Notification Controller
        let dynamicIslandTimer = null;

        function initDynamicIsland() {
            const pill = document.getElementById('dynamicIslandPill');
            if (!pill) return;

            // Liquid spring entrance drop-down
            requestAnimationFrame(() => {
                setTimeout(() => {
                    pill.classList.remove('-translate-y-6', 'scale-90', 'opacity-0');
                    pill.classList.add('translate-y-0', 'scale-100', 'opacity-100');
                }, 60);
            });

            // Auto-retract back upward after 5 seconds (5000ms)
            if (dynamicIslandTimer) clearTimeout(dynamicIslandTimer);
            dynamicIslandTimer = setTimeout(() => {
                dismissDynamicIsland();
            }, 5000);
        }

        function dismissDynamicIsland() {
            const pill = document.getElementById('dynamicIslandPill');
            if (!pill) return;
            if (dynamicIslandTimer) clearTimeout(dynamicIslandTimer);

            // Retract back upward into the navbar
            pill.classList.remove('translate-y-0', 'scale-100', 'opacity-100');
            pill.classList.add('-translate-y-6', 'scale-90', 'opacity-0');

            setTimeout(() => {
                if (pill.parentElement) {
                    pill.remove();
                }
            }, 520);
        }

        // Global helper so clientside JS can also trigger Dynamic Island notifications
        window.showTeardropNotification = function(message, type = 'success') {
            let container = document.getElementById('dynamicIslandNotificationContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'dynamicIslandNotificationContainer';
                container.className = 'fixed top-[72px] left-1/2 -translate-x-1/2 z-50 pointer-events-none flex flex-col items-center';
                document.body.appendChild(container);
            }

            const existingPill = document.getElementById('dynamicIslandPill');
            if (existingPill) existingPill.remove();

            const bgBadge = type === 'success' ? 'bg-[#10b981]' : (type === 'error' ? 'bg-rose-500' : 'bg-[#f47402]');
            const iconClass = type === 'success' ? 'bi-check-lg text-xs font-bold' : (type === 'error' ? 'bi-x-lg text-[10px] font-bold' : 'bi-exclamation-lg text-xs font-bold');

            const pill = document.createElement('div');
            pill.id = 'dynamicIslandPill';
            pill.className = 'pointer-events-auto bg-[#20165c]/95 backdrop-blur-md text-white border border-white/15 shadow-2xl shadow-[#20165c]/25 rounded-full px-5 py-2.5 flex items-center gap-3 max-w-md w-max transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] transform -translate-y-6 scale-90 opacity-0 select-none';
            pill.setAttribute('role', 'alert');
            pill.innerHTML = `
                <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 text-white shadow-sm ${bgBadge}">
                    <i class="bi ${iconClass}"></i>
                </div>
                <span class="text-sm font-medium text-white/95 truncate max-w-[280px] sm:max-w-xs md:max-w-sm">${message}</span>
                <button type="button" onclick="dismissDynamicIsland()" class="text-white/60 hover:text-white transition ml-1 p-0.5 rounded-full hover:bg-white/10 cursor-pointer focus:outline-none flex items-center justify-center" title="Dismiss">
                    <i class="bi bi-x text-lg leading-none"></i>
                </button>
            `;
            container.appendChild(pill);
            initDynamicIsland();
        };

        document.addEventListener('DOMContentLoaded', function () {
            // Initialize Dynamic Island on page load
            initDynamicIsland();

            // Form Submit Loading Indicator
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function () {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.disabled && !form.hasAttribute('data-no-loader')) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1.5" role="status" aria-hidden="true"></span> Processing...';
                    }
                });
            });
        });
    </script>

        <!-- ======================================================= -->
    <!-- NOTIFICATION SYSTEM: Badge-clear, AJAX read, Broadcast Modal + Confetti -->
    <!-- ======================================================= -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
    <script>
    (function () {
        'use strict';

        function getCsrf() {
            var m = document.querySelector('meta[name="csrf-token"]');
            return m ? m.getAttribute('content') : '';
        }

        // ── Celebration Confetti: Falling festive streamers & fireworks ──
        function fireCelebrationConfetti() {
            if (typeof confetti === 'undefined') return;

            try {
                // Cannon burst from left & right corners
                confetti({
                    particleCount: 80,
                    angle: 60,
                    spread: 65,
                    origin: { x: 0.1, y: 0.65 },
                    colors: ['#6366F1', '#EC4899', '#F59E0B', '#10B981', '#8B5CF6', '#3B82F6'],
                    zIndex: 100005
                });
                confetti({
                    particleCount: 80,
                    angle: 120,
                    spread: 65,
                    origin: { x: 0.9, y: 0.65 },
                    colors: ['#6366F1', '#EC4899', '#F59E0B', '#10B981', '#8B5CF6', '#3B82F6'],
                    zIndex: 100005
                });

                // Center fireworks star shower after 250ms
                setTimeout(function () {
                    confetti({
                        particleCount: 100,
                        spread: 100,
                        origin: { x: 0.5, y: 0.35 },
                        colors: ['#F59E0B', '#EC4899', '#6366F1', '#10B981', '#FCD34D'],
                        gravity: 0.8,
                        scalar: 1.15,
                        zIndex: 100005
                    });
                }, 250);

                // Celebratory cascade for 2 seconds
                var end = Date.now() + 2000;
                var interval = setInterval(function () {
                    if (Date.now() > end) {
                        return clearInterval(interval);
                    }
                    confetti({
                        particleCount: 25,
                        startVelocity: 30,
                        spread: 360,
                        ticks: 60,
                        origin: { x: Math.random(), y: Math.random() * 0.4 },
                        colors: ['#6366F1', '#EC4899', '#F59E0B', '#34D399', '#A78BFA'],
                        zIndex: 100005
                    });
                }, 250);
            } catch (err) {
                console.error('Confetti error:', err);
            }
        }

        // ── Admin Broadcast Modal Controls ──
        var broadcastModal        = document.getElementById('broadcastModal');
        var broadcastModalCard    = document.getElementById('broadcastModalCard');
        var modalClose            = document.getElementById('broadcastModalClose');
        var modalDismiss          = document.getElementById('broadcastModalDismiss');

        function openBroadcastModal(title, message, date) {
            if (!broadcastModal) return;
            var titleEl = document.getElementById('broadcastModalTitle');
            var msgEl   = document.getElementById('broadcastModalMessage');
            var dateEl  = document.getElementById('broadcastModalDate');

            if (titleEl) titleEl.textContent = title;
            if (msgEl)   msgEl.textContent   = message;
            if (dateEl)  dateEl.textContent  = date;

            broadcastModal.classList.remove('d-none');
            broadcastModal.style.pointerEvents = 'all';

            requestAnimationFrame(function () {
                broadcastModal.style.opacity = '1';
                if (broadcastModalCard) {
                    broadcastModalCard.style.transform = 'scale(1) translateY(0)';
                }
            });

            setTimeout(fireCelebrationConfetti, 150);
        }

        function closeBroadcastModal() {
            if (!broadcastModal) return;
            broadcastModal.style.opacity = '0';
            if (broadcastModalCard) {
                broadcastModalCard.style.transform = 'scale(0.85) translateY(20px)';
            }
            broadcastModal.style.pointerEvents = 'none';
            setTimeout(function () {
                broadcastModal.classList.add('d-none');
            }, 320);
        }

        if (modalClose)   modalClose.addEventListener('click', closeBroadcastModal);
        if (modalDismiss) modalDismiss.addEventListener('click', closeBroadcastModal);
        if (broadcastModal) {
            broadcastModal.addEventListener('click', function (e) {
                if (e.target === broadcastModal) closeBroadcastModal();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeBroadcastModal();
        });

        // ── Individual Notification Click & Read Handler + Live Bell Badge Sync ──
        function handleNotificationItemClick(item, e) {
            var isBroadcast = item.dataset.isBroadcast === 'true';
            var ajaxUrl     = item.dataset.ajaxReadUrl || ('/notifications/' + item.dataset.notifId + '/mark-as-read');
            var redirectUrl = (item.dataset.redirectUrl || '').trim();
            var isUnread    = item.dataset.isUnread === 'true' || item.classList.contains('notif-unread') || item.querySelector('.notif-unread-dot') !== null;

            // 1. Live state update if notification is unread
            if (isUnread) {
                item.dataset.isUnread = 'false';
                item.classList.remove('bg-light', 'notif-unread', 'border-primary');

                // Remove glowing green dot with animation
                var dot = item.querySelector('.notif-unread-dot');
                if (dot) {
                    dot.style.transition = 'all 0.25s ease';
                    dot.style.transform  = 'scale(0)';
                    dot.style.opacity    = '0';
                    setTimeout(function () { dot.remove(); }, 250);
                }

                // Decrement Bell Icon Badge Counter (#notifBadgeCount)
                var bellBadge = document.getElementById('notifBadgeCount');
                if (bellBadge) {
                    var currentBell = parseInt(bellBadge.textContent.trim(), 10) || 0;
                    var newBellCount = Math.max(0, currentBell - 1);
                    if (newBellCount > 0) {
                        bellBadge.textContent = newBellCount;
                        bellBadge.classList.remove('d-none');
                    } else {
                        bellBadge.textContent = '';
                        bellBadge.classList.add('d-none');
                    }
                }

                // Decrement Header Badge inside Dropdown (#notifHeaderBadge)
                var headerBadge = document.getElementById('notifHeaderBadge');
                if (headerBadge) {
                    var currentHeader = parseInt(headerBadge.textContent.trim(), 10) || 0;
                    var newHeaderCount = Math.max(0, currentHeader - 1);
                    if (newHeaderCount > 0) {
                        headerBadge.textContent = newHeaderCount + ' unread';
                        headerBadge.classList.remove('d-none');
                    } else {
                        headerBadge.classList.add('d-none');
                    }
                }

                // Send dedicated lightweight AJAX fetch request to mark as read
                if (ajaxUrl) {
                    fetch(ajaxUrl, {
                        method:  'POST',
                        headers: {
                            'X-CSRF-TOKEN': getCsrf(),
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({})
                    })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data && typeof data.unread_count !== 'undefined') {
                            var serverCount = parseInt(data.unread_count, 10) || 0;
                            if (bellBadge) {
                                if (serverCount > 0) {
                                    bellBadge.textContent = serverCount;
                                    bellBadge.classList.remove('d-none');
                                } else {
                                    bellBadge.textContent = '';
                                    bellBadge.classList.add('d-none');
                                }
                            }
                            if (headerBadge) {
                                if (serverCount > 0) {
                                    headerBadge.textContent = serverCount + ' unread';
                                    headerBadge.classList.remove('d-none');
                                } else {
                                    headerBadge.classList.add('d-none');
                                }
                            }
                        }
                    })
                    .catch(function (err) {
                        console.warn('Mark as read sync error:', err);
                    });
                }
            }

            // 2. Broadcast / Platform Announcement Modal
            if (isBroadcast) {
                if (e) e.preventDefault();
                var bellBtn = document.getElementById('notifBellBtn');
                if (bellBtn && typeof bootstrap !== 'undefined') {
                    var bsDropdown = bootstrap.Dropdown.getInstance(bellBtn);
                    if (bsDropdown) bsDropdown.hide();
                }

                var title   = item.dataset.notifTitle   || 'Platform Announcement';
                var message = item.dataset.notifMessage || '';
                var date    = item.dataset.notifDate    || '';
                openBroadcastModal(title, message, date);
                return;
            }

            // 3. Redirection handling: only redirect if a valid destination URL exists
            var hasValidUrl = redirectUrl && redirectUrl !== '' && redirectUrl !== '#' && redirectUrl !== 'javascript:void(0)' && !redirectUrl.startsWith('javascript:');
            if (hasValidUrl) {
                if (e) e.preventDefault();
                setTimeout(function () {
                    window.location.href = redirectUrl;
                }, 100);
            } else {
                if (e) e.preventDefault();
            }
        }

        // Attach click listeners to all dropdown and page notification items
        document.querySelectorAll('.notif-dropdown-item, .notif-item-wrapper').forEach(function (item) {
            item.addEventListener('click', function (e) {
                handleNotificationItemClick(item, e);
            });
        });
    }());

    /**
     * Universal Password Visibility Toggle
     */
    window.togglePasswordVisibility = function(fieldId, btnOrIconId) {
        var input = document.getElementById(fieldId);
        if (!input) return;
        var icon = null;
        if (typeof btnOrIconId === 'string') {
            icon = document.getElementById(btnOrIconId);
        } else if (btnOrIconId) {
            icon = btnOrIconId.querySelector ? btnOrIconId.querySelector('i') : btnOrIconId;
        }
        if (!icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    };
    </script>
</body>
</html>