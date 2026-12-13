@php
    $steps = [
        ['Sense', 'A PIR sensor detects movement while an ambient light sensor measures how bright the room already is.'],
        ['Decide', 'The ESP32 weighs presence, brightness and the schedule from the real-time clock to decide if the lights should be on.'],
        ['Switch', 'A relay module turns the lights on or off, and the Wi-Fi module reports every change to your web dashboard.'],
    ];

    $features = [
        ['activity', 'Presence detection', 'Lights turn on only when someone is in the room and switch off when they leave.'],
        ['sun', 'Ambient light sensing', 'Skips switching on when daylight is already enough, so you save power.'],
        ['bolt', 'Energy monitoring', 'An INA219 DC monitor tracks bus voltage, current and power; the controller accumulates energy use over time.'],
        ['clock', 'Smart schedules', 'A DS3231 real-time clock keeps accurate time for schedule-based rules.'],
        ['wifi', 'Remote dashboard', 'Check status and usage from any browser over Wi-Fi.'],
        ['power', 'Relay control', 'A relay module safely switches one or several lighting circuits.'],
    ];

    $hardware = [
        ['Controller', 'ESP32', 'Runs the logic that ties every sensor and output together.'],
        ['Sensor', 'Ambient light sensor', 'Measures how bright the room is for smarter switching.'],
        ['Sensor', 'PIR HC-SR501', 'Detects human presence by sensing infrared motion.'],
        ['Metering', 'INA219 DC power monitor', 'Measures bus voltage, current and power over I2C; the controller accumulates energy over time.'],
        ['Timing', 'DS3231 RTC', 'Keeps precise time so schedules stay accurate.'],
        ['Output', '5V relay module', 'Switches the lighting circuits on and off.'],
    ];
@endphp

<x-layouts.app title="LightSense | IoT Based Automatic Lighting System">

    {{-- Navigation --}}
    <header class="fixed inset-x-0 top-0 z-40 border-b border-white/10 bg-ink/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 md:px-8">
            <x-logo />

            <nav class="hidden items-center gap-6 text-sm lg:flex" aria-label="Main">
                <a href="#top" class="text-white/60 transition hover:text-white">Home</a>
                <a href="#overview" class="text-white/60 transition hover:text-white">Overview</a>
                <a href="#features" class="text-white/60 transition hover:text-white">Features</a>
                <a href="#hardware" class="text-white/60 transition hover:text-white">Hardware</a>
            </nav>

            <div class="hidden items-center gap-5 lg:flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="text-sm text-white/80 transition hover:text-white">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Get Started</a>
                @endauth
            </div>

            <button type="button" data-menu-toggle="mobile-menu" aria-expanded="false" aria-label="Open menu"
                    class="grid size-10 place-items-center rounded-lg border border-white/15 text-white lg:hidden">
                <x-icon name="menu" class="size-5" />
            </button>
        </div>

        <div id="mobile-menu" class="hidden border-t border-white/10 px-5 pb-5 pt-3 lg:hidden">
            <nav class="flex flex-col text-sm" aria-label="Mobile">
                <a href="#top" class="py-2.5 text-white/70">Home</a>
                <a href="#overview" class="py-2.5 text-white/70">Overview</a>
                <a href="#features" class="py-2.5 text-white/70">Features</a>
                <a href="#hardware" class="py-2.5 text-white/70">Hardware</a>
            </nav>
            <div class="mt-3 flex gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary flex-1">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline flex-1">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary flex-1">Get Started</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        {{-- Hero --}}
        <section id="top" class="flex min-h-screen w-full items-center bg-ink pt-16">
            <div class="mx-auto w-full max-w-6xl px-6 py-20 md:px-12 md:py-32">
                <p class="mb-6 inline-flex rounded-full border border-brand/40 bg-brand/10 px-3 py-1 text-[11px] font-medium text-brand md:hidden">
                    IoT · ESP32 · Energy-aware lighting
                </p>

                <h1 class="text-4xl font-bold leading-[1.05] tracking-tight md:text-6xl">
                    IoT Based Automatic
                    <span class="block text-brand">Light System</span>
                </h1>

                <p class="mt-6 max-w-md text-sm leading-relaxed text-white/65 md:mt-8 md:text-base">
                    LightSense is an automatic light system that reads room brightness and presence, then switches your lights for you.
                </p>

                <div class="mt-10 flex flex-col gap-4 sm:flex-row md:mt-12">
                    <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="btn btn-primary">
                        {{ auth()->check() ? 'Open dashboard' : 'Get Started' }}
                    </a>
                    <a href="#overview" class="btn btn-outline">See how it works</a>
                </div>
            </div>
        </section>

        {{-- Overview --}}
        <section id="overview" class="flex min-h-screen w-full items-center bg-white text-ink">
            <div class="mx-auto w-full max-w-6xl px-6 py-20 md:px-12 md:py-28">
                <p class="eyebrow text-brand-deep">Overview</p>
                <h2 class="mt-4 text-2xl font-bold tracking-tight md:text-3xl">From movement to light in three steps</h2>
                <p class="mt-3 max-w-xl text-sm text-black/55">
                    LightSense reads the room, decides, and acts, with no wall switch needed.
                </p>

                <ol class="mt-12 grid gap-6 md:grid-cols-3 md:gap-8">
                    @foreach ($steps as $i => [$title, $text])
                        <li class="rounded-2xl border border-black/5 bg-paper p-8">
                            <span class="grid size-7 place-items-center rounded-full bg-brand text-xs font-bold text-ink">{{ $i + 1 }}</span>
                            <h3 class="mt-6 text-base font-semibold">{{ $title }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-black/55">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Features --}}
        <section id="features" class="flex min-h-screen w-full items-center bg-night">
            <div class="mx-auto w-full max-w-6xl px-6 py-20 md:px-12 md:py-28">
                <p class="eyebrow text-brand">Features</p>
                <h2 class="mt-4 max-w-md text-2xl font-bold tracking-tight md:max-w-none md:text-3xl">Everything your lighting needs to run itself</h2>
                <p class="mt-3 max-w-xl text-sm text-white/55">
                    Sensing, scheduling and monitoring in a single low-cost system.
                </p>

                <div class="mt-12 grid gap-6 md:grid-cols-3 md:gap-x-10 md:gap-y-12">
                    @foreach ($features as [$icon, $title, $text])
                        <article class="rounded-2xl border border-white/10 bg-white/[0.03] p-6 md:rounded-none md:border-0 md:bg-transparent md:p-0">
                            <span class="grid size-8 place-items-center rounded-lg bg-brand/15 text-brand">
                                <x-icon :name="$icon" class="size-4" />
                            </span>
                            <h3 class="mt-5 text-sm font-semibold">{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-white/55">{{ $text }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Hardware --}}
        <section id="hardware" class="flex min-h-screen w-full items-center bg-white text-ink">
            <div class="mx-auto w-full max-w-6xl px-6 py-20 md:px-12 md:py-28">
                <p class="eyebrow text-brand-deep">Hardware</p>
                <h2 class="mt-4 max-w-xs text-2xl font-bold tracking-tight md:max-w-none md:text-3xl">Built from affordable, proven components</h2>
                <p class="mt-3 max-w-xl text-sm text-black/55">
                    An ESP32-based build that is easy to source, wire and maintain.
                </p>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                    @foreach ($hardware as [$tag, $name, $text])
                        <article class="rounded-xl border border-black/5 bg-paper p-6">
                            <span class="inline-block rounded bg-brand-soft px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider text-brand-deep">{{ $tag }}</span>
                            <h3 class="mt-4 text-sm font-semibold">{{ $name }}</h3>
                            <p class="mt-2 text-xs leading-relaxed text-black/55">{{ $text }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Call to action --}}
        <section class="bg-ink">
            <div class="mx-auto max-w-6xl px-6 py-16 md:px-12 md:py-24">
                <div class="flex flex-col gap-6 rounded-3xl bg-brand p-8 text-ink md:flex-row md:items-center md:justify-between md:p-12">
                    <div>
                        <h2 class="text-xl font-bold tracking-tight md:text-2xl">Ready to stop flipping switches?</h2>
                        <p class="mt-2 text-sm text-ink/65">Set up LightSense and let your lights take care of themselves.</p>
                    </div>
                    <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="btn btn-dark self-start md:self-auto">
                        {{ auth()->check() ? 'Open dashboard' : 'Get Started' }}
                    </a>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="bg-ink">
        <div class="mx-auto flex max-w-6xl flex-col gap-5 px-6 pb-14 pt-6 text-xs text-white/50 md:flex-row md:items-center md:justify-between md:px-12">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:gap-10">
                <x-logo />
                <nav class="flex flex-wrap gap-x-5 gap-y-2 md:gap-6" aria-label="Footer">
                    <a href="#top" class="hover:text-white">Home</a>
                    <a href="#overview" class="hover:text-white">Overview</a>
                    <a href="#features" class="hover:text-white">Features</a>
                    <a href="#hardware" class="hover:text-white">Hardware</a>
                </nav>
            </div>
            <p>&copy; {{ date('Y') }} LightSense. All rights reserved.</p>
        </div>
    </footer>
</x-layouts.app>
