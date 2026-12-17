@props(['title', 'heading', 'sub' => null, 'live' => false, 'map' => false, 'calendar' => false])
@php
    $initials = collect(explode(' ', auth()->user()->name))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->join('');
    $nav = [
        ['Overview',  'dashboard',          'M7 7h10v10H7zM10 3v4M14 3v4M10 17v4M14 17v4M3 10h4M3 14h4M17 10h4M17 14h4'],
        ['Energy',    'dashboard.energy',   'M2 12h8M14 12h8M10 6v12M14 6v12'],
        ['Schedules', 'dashboard.schedules','M2 12h6M16 12h6M8 7v10M16 7v10M10.5 8h3v8h-3z'],
        ['Controls',  'dashboard.controls', 'M4 6h16M8 6a2 2 0 100-4 2 2 0 000 4zM4 12h16M16 12a2 2 0 100-4 2 2 0 000 4zM4 18h16M12 18a2 2 0 100-4 2 2 0 000 4z'],
        ['Activity',  'dashboard.activity', 'M3 5h18v14H3zM5 13h3l2-5 3 8 2-4h4'],
        ['Devices',   'dashboard.devices',  'M12 4a8 8 0 100 16 8 8 0 000-16zM6.3 6.3l11.4 11.4M17.7 6.3L6.3 17.7M2 12h2M20 12h2'],
    ];
    if (auth()->user()->isAdmin()) {
        $nav[] = ['Users', 'dashboard.users', 'M12 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM5 20v-2a4 4 0 014-4h6a4 4 0 014 4v2'];
    }
@endphp
<x-layouts.base :title="$title">
<x-slot:head>
    @if ($map)
        {{-- Leaflet --}}
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
        <script src="{{ asset('js/maps.js') }}" defer></script>
    @endif
    @if ($calendar)
        {{-- FullCalendar --}}
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    @endif
    <style>
        /* ── Sticky-sidebar shell ──────────────────────────────────────────
           On desktop (lg+) the viewport IS the scroll root.
           The sidebar sticks to the left; only the main column scrolls.
           On mobile (< 1024px) a fixed top bar toggles a slide-over
           navigation drawer. */

        html, body { height: 100%; overflow: hidden; }

        /* Mobile: fixed top bar */
        #ls-topbar {
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 40;
            height: var(--topbar-h, 3.25rem);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0 0.75rem;
            background: var(--color-ink);
            border-bottom: 1px solid var(--color-line);
        }

        /* Mobile: backdrop behind slide-over drawer */
        #ls-sidebar-backdrop {
            position: fixed;
            inset: 0;
            z-index: 45;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(2px);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 200ms ease-out, visibility 0s linear 200ms;
        }
        #ls-sidebar-backdrop.is-open {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            transition: opacity 200ms ease-out, visibility 0s linear 0s;
        }

        /* Mobile: off-canvas slide-over sidebar */
        #ls-sidebar {
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 50;
            width: min(16rem, 82vw);
            height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            justify-content: flex-start;
            gap: 1rem;
            padding: 0.75rem;
            background: var(--color-ink);
            border-right: 1px solid var(--color-line);
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            transform: translateX(-100%);
            visibility: hidden;
            transition: transform 200ms ease-out, visibility 0s linear 200ms;
        }
        #ls-sidebar.is-open {
            transform: translateX(0);
            visibility: visible;
            transition: transform 200ms ease-out, visibility 0s linear 0s;
        }

        @media (prefers-reduced-motion: reduce) {
            #ls-sidebar, #ls-sidebar-backdrop { transition: none; }
        }

        /* Mobile: scroll the main past the top bar */
        #ls-main-wrap {
            margin-top: var(--topbar-h, 3.25rem);
            height: calc(100dvh - var(--topbar-h, 3.25rem));
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
        }

        /* Vertical nav list */
        #ls-nav {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 0.25rem;
            margin-top: 0.5rem;
        }

        #ls-user {
            margin-top: auto;
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 0.5rem;
            padding-top: 0.75rem;
            border-top: 1px solid var(--color-line);
        }

        /* Desktop (lg = 1024px): sidebar on the left, full height, sticky */
        @media (min-width: 1024px) {
            html, body { overflow: hidden; }

            #ls-topbar,
            #ls-sidebar-backdrop {
                display: none;
            }

            #ls-sidebar {
                width: 12rem;        /* w-48 */
                transform: none;
                visibility: visible;
                transition: none;
            }

            #ls-nav {
                margin-top: 1rem;
            }

            #ls-user {
                padding-top: 0;
                border-top: none;
            }

            /* Main scrolls independently */
            #ls-main-wrap {
                margin-top: 0;
                margin-left: 12rem;   /* same as sidebar width */
                height: 100dvh;
                overflow-y: auto;
                overflow-x: hidden;
                -webkit-overflow-scrolling: touch;
            }
        }
    </style>
</x-slot:head>

{{-- ══ Mobile top bar ═══════════════════════════════════════════════════ --}}
<header id="ls-topbar" class="lg:hidden">
    <x-logo />
    <button id="ls-sidebar-toggle"
            type="button"
            class="grid size-10 shrink-0 place-items-center rounded-sm border border-line text-stone-300 hover:bg-white/5 hover:text-white"
            aria-label="Open navigation"
            aria-controls="ls-sidebar"
            aria-expanded="false">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true">
            <path d="M4 7h16M4 12h16M4 17h16"/>
        </svg>
    </button>
</header>

<div id="ls-sidebar-backdrop" class="lg:hidden" aria-hidden="true"></div>

{{-- ══ Sidebar ══════════════════════════════════════════════════════════ --}}
<aside id="ls-sidebar" aria-label="Site navigation">

    {{-- Logo + mobile close button --}}
    <div class="flex items-center justify-between gap-2">
        <x-logo />
        <button id="ls-sidebar-close"
                type="button"
                class="grid size-9 shrink-0 place-items-center rounded-sm border border-line text-stone-400 hover:bg-white/5 hover:text-white lg:hidden"
                aria-label="Close navigation">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>

    {{-- Nav links --}}
    <nav id="ls-nav" aria-label="Dashboard">
        @foreach ($nav as [$label, $route, $icon])
            @php $active = request()->routeIs($route); @endphp
            <a href="{{ route($route) }}"
               @if($active) aria-current="page" @endif
               class="flex min-h-10 lg:min-h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-sm px-2.5 py-1.5 text-xs
                      {{ $active ? 'bg-brass/15 text-brass font-semibold' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.5" stroke-linecap="square" stroke-linejoin="miter">
                    <path d="{{ $icon }}"/>
                </svg>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    {{-- User + logout --}}
    <div id="ls-user">
        <span class="grid size-6 shrink-0 place-items-center rounded-sm bg-brass text-[10px] font-bold text-black">
            {{ $initials }}
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-[11px] text-stone-200">{{ auth()->user()->name }}</span>
            <span class="block text-[10px] text-stone-400">{{ auth()->user()->role_label }}</span>
        </span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="grid size-9 shrink-0 place-items-center rounded-sm text-stone-400 hover:bg-white/5 hover:text-white"
                    aria-label="Log out">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
                </svg>
            </button>
        </form>
    </div>
</aside>

{{-- ══ Main scroll area ════════════════════════════════════════════════ --}}
<div id="ls-main-wrap">
    <main class="min-w-0 bg-panel p-3 sm:p-5 xl:p-6 min-h-full text-white">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 flex-1">
                <h1 class="break-words text-lg font-bold text-white tracking-tight">{{ $heading }}</h1>
                @if ($sub)
                    <p class="mt-0.5 flex items-start gap-1.5 break-words text-xs text-stone-400">
                        @if ($live) <span class="size-1.5 shrink-0 rounded-full bg-live pulse-live"></span> @endif
                        {{ $sub }}
                    </p>
                @endif
            </div>
            @isset($actions)
                <div class="w-full min-w-0 sm:w-auto sm:max-w-[50%]">{{ $actions }}</div>
            @endisset
        </header>

        {{-- ESP32 Disconnected Banner (shown automatically when GET /api/status fails) --}}
        <div id="esp32-disconnected-banner"
             role="alert"
             class="hidden mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-ember/40 bg-ember/10 px-4 py-3 text-xs text-white">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-ember/20 text-ember">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="font-bold text-white">ESP32 LightSense Master Disconnected</p>
                    <p data-esp32-error class="metric truncate text-[11px] text-stone-300">Unable to reach http://192.168.4.1/api/status — retrying every 1s…</p>
                </div>
            </div>
            <button type="button"
                    onclick="window.LightSenseESP32?.refreshStatus()"
                    class="btn btn-outline !py-1 !px-2.5 !text-[11px] shrink-0">
                Retry now
            </button>
        </div>

        {{ $slot }}
    </main>
</div>

<script>
    (() => {
        const sidebar = document.getElementById('ls-sidebar');
        const backdrop = document.getElementById('ls-sidebar-backdrop');
        const toggleBtn = document.getElementById('ls-sidebar-toggle');
        const closeBtn = document.getElementById('ls-sidebar-close');
        if (!sidebar || !backdrop || !toggleBtn) return;

        const desktopMq = window.matchMedia('(min-width: 1024px)');

        function setSidebar(open) {
            const isOpen = Boolean(open) && !desktopMq.matches;
            sidebar.classList.toggle('is-open', isOpen);
            backdrop.classList.toggle('is-open', isOpen);
            toggleBtn.setAttribute('aria-expanded', String(isOpen));
            toggleBtn.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        }

        toggleBtn.addEventListener('click', () => setSidebar(!sidebar.classList.contains('is-open')));
        closeBtn?.addEventListener('click', () => {
            setSidebar(false);
            toggleBtn.focus();
        });
        backdrop.addEventListener('click', () => setSidebar(false));

        sidebar.querySelectorAll('#ls-nav a').forEach((link) => {
            link.addEventListener('click', () => setSidebar(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
                setSidebar(false);
                toggleBtn.focus();
            }
        });

        desktopMq.addEventListener('change', () => {
            if (desktopMq.matches) setSidebar(false);
        });
    })();
</script>
{{ $scripts ?? '' }}
</x-layouts.base>
