@php
    $online = $device?->isOnline() ?? false;
    $isStaff = auth()->user()->isStaff() || auth()->user()->isAdmin();
@endphp
<x-layouts.dashboard title="Overview" :heading="$room['name']" :sub="$sub" :live="$online">
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
            @if ($devices->count() > 1)
                <form method="GET" action="{{ route('dashboard') }}">
                    <select name="device" onchange="this.form.submit()" class="metric w-full max-w-full rounded-lg border border-line bg-panel-2 px-3 py-1.5 text-xs text-white focus:border-brand focus:outline-none sm:w-auto" aria-label="Choose a room node">
                        @foreach ($devices as $d)
                            <option value="{{ $d->id }}" @selected($device && $d->id === $device->id)>{{ $d->location }} - {{ $d->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            @if ($isStaff && $devices->isNotEmpty())
                <button type="button"
                        onclick="document.getElementById('emergency-shutdown-dialog').showModal()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-ember px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-ember-dark focus:outline-none">
                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 2v8M18.36 6.64a9 9 0 11-12.73 0"/>
                    </svg>
                    Emergency Shutdown
                </button>
            @endif
        </div>
    </x-slot:actions>

    {{-- Readouts: Telemetry & occupancy metric panels --}}
    <section class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-line bg-panel-2 p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Presence</p>
            <p id="ov-presence" class="metric mt-2 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl">{{ $room['presence'] }}</p>
            <p id="ov-last-movement" class="metric mt-3 text-[11px] text-stone-400">Last movement: {{ $room['last_movement'] }}</p>
        </div>

        <div class="rounded-xl border border-line bg-panel-2 p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Room brightness</p>
            <p class="metric mt-2 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl">
                <span id="ov-lux">{{ $room['brightness_lux'] }}</span><span class="ml-1 text-sm font-normal text-stone-400">lux</span>
            </p>
            <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-white/10">
                <div id="ov-lux-bar" class="h-full rounded-full bg-brand" style="width: {{ $room['brightness_pct'] }}%"></div>
            </div>
        </div>

        <div class="rounded-xl border border-line bg-panel-2 p-4">
            <p class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-stone-400">
                Power now
                <span id="ov-online-dot" class="size-2 rounded-full {{ $online ? 'bg-live pulse-live' : 'bg-white/20' }}"></span>
            </p>
            <p id="ov-power" class="metric mt-2 break-words text-2xl font-bold tracking-tight {{ $online ? 'text-brand pulse-live' : 'text-stone-300' }} sm:text-3xl">
                <span id="ov-power-val">{{ $room['power_w'] }}</span><span class="ml-1 text-sm font-normal text-stone-400">W</span>
            </p>
            <p class="metric mt-3 text-[11px] text-stone-400">Bus voltage: <span id="ov-voltage" class="text-white">{{ $room['voltage'] }} V</span></p>
        </div>

        <div class="rounded-xl border border-line bg-panel-2 p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Energy today</p>
            <p class="metric mt-2 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl">
                <span id="ov-today-kwh">{{ $room['today_kwh'] }}</span><span class="ml-1 text-sm font-normal text-stone-400">kWh</span>
            </p>
            <p class="metric mt-3 text-[11px] text-stone-400">This month: <span id="ov-month-kwh" class="text-white">{{ $room['month_kwh'] }} kWh</span></p>
        </div>
    </section>

    {{-- Power telemetry chart + System & Sensor telemetry card --}}
    <section class="mt-4 grid gap-4 lg:grid-cols-[1.7fr_1fr]">
        <div class="rounded-xl border border-line bg-panel-2 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-white">Power telemetry</h2>
                    <p class="text-xs text-stone-400">Live node consumption</p>
                </div>
                <span class="metric text-xs text-stone-400">Latest readings</span>
            </div>
            <svg viewBox="0 0 400 120" class="mt-4 h-40 w-full" preserveAspectRatio="none" role="img" aria-label="Power use chart">
                @foreach ([10, 34, 58, 82, 106] as $y)
                    <line x1="0" x2="400" y1="{{ $y }}" y2="{{ $y }}" stroke="#2c2d33" stroke-width="1"/>
                @endforeach
                <polyline fill="none" stroke="#f5a524" stroke-width="2.5" points="{{ $chartPoints }}"/>
            </svg>
            <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                @foreach ([
                    ['Bus voltage', '<span id="ov-voltage2">'.$room['voltage'].' V</span>'],
                    ['Current', '<span id="ov-current">'.number_format($room['current'], 3).' A</span>'],
                    ['Energy this month', '<span id="ov-month-kwh2">'.$room['month_kwh'].' kWh</span>']
                ] as [$k, $v])
                    <div class="rounded-lg border border-line/40 bg-ink/60 p-3">
                        <p class="text-[10px] uppercase tracking-wider text-stone-400">{{ $k }}</p>
                        <p class="metric mt-1 text-sm font-semibold text-white">{!! $v !!}</p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Sensor & Energy Overview --}}
        <div class="rounded-xl border border-line bg-panel-2 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-white">Sensor & Node Telemetry</h2>
                    <span class="metric rounded-md bg-brand/15 px-2 py-0.5 text-[10px] font-bold text-brand">
                        INA219
                    </span>
                </div>

                <div class="mt-5 space-y-3.5">
                    <div class="flex items-center justify-between text-xs border-b border-line/60 pb-2.5">
                        <span class="text-stone-400">Active Location</span>
                        <span class="metric font-semibold text-white">
                            {{ $room['name'] }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs border-b border-line/60 pb-2.5">
                        <span class="text-stone-400">Node Connectivity</span>
                        <span class="metric font-semibold {{ $online ? 'text-brand' : 'text-stone-500' }}">
                            {{ $online ? 'Online' : 'Offline' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs border-b border-line/60 pb-2.5">
                        <span class="text-stone-400">Sensor Module</span>
                        <span class="metric font-semibold text-white">
                            INA219 (Current/Voltage)
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-stone-400">Ambient Sensor</span>
                        <span class="metric font-semibold text-white">
                            {{ $room['brightness_lux'] }} lux
                        </span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-line">
                <a href="{{ route('dashboard.energy') }}" class="btn btn-outline w-full !py-2 !text-xs text-center flex items-center justify-center gap-1.5">
                    View Energy Analytics &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- Sensors & Hardware Status --}}
    @php
        $sensorStatus = !$device ? 'Not paired' : ($online ? ($room['hasData'] ? 'Active' : 'Waiting') : 'Offline');
        $sensorPillClass = !$device || !$online
            ? 'bg-white/10 text-stone-400'
            : ($room['hasData'] ? 'bg-brand/15 text-brand' : 'bg-white/10 text-stone-300');
        $espStatus = !$device ? 'Not paired' : ($online ? 'Online' : 'Offline');
        $espPillClass = $online ? 'bg-brand/15 text-brand' : 'bg-white/10 text-stone-400';
        $rtcStatus = !$device ? 'Not paired' : ($online ? 'Synced' : 'Standby');
        $rtcPillClass = $online ? 'bg-brand/15 text-brand' : 'bg-white/10 text-stone-400';
        $modeSummary = $room['mode'] === 'manual'
            ? 'Manual (' . ($room['manual_on'] ? 'ON' : 'OFF') . ')'
            : 'Automatic';
    @endphp
    <section class="mt-4 rounded-xl border border-line bg-panel-2 p-5" aria-label="Sensors and Hardware Status">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-white">Sensors &amp; Hardware Status</h2>
                <p class="text-xs text-stone-400">Live module health for PIR, ambient light, power sensor, ESP32, and RTC</p>
            </div>
            <span id="hw-node-badge" class="metric inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[10px] font-bold {{ $espPillClass }}">
                <span class="size-1.5 rounded-full {{ $online ? 'bg-brand pulse-live' : 'bg-stone-500' }}"></span>
                {{ $device ? ($online ? 'Node Online' : 'Node Offline') : 'No Node' }}
            </span>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            {{-- PIR Motion Sensor --}}
            <div class="rounded-lg border border-line/60 bg-ink/60 p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">PIR Sensor</span>
                    <span id="hw-pir-pill" class="metric rounded px-1.5 py-0.5 text-[10px] font-bold {{ $sensorPillClass }}">{{ $sensorStatus }}</span>
                </div>
                <p id="hw-pir-state" class="metric mt-2 text-base font-bold text-white">{{ $room['presence'] }}</p>
                <p id="hw-pir-detail" class="metric mt-1 text-[11px] text-stone-400">Last motion: {{ $room['last_movement'] }}</p>
            </div>

            {{-- Ambient Light Sensor --}}
            <div class="rounded-lg border border-line/60 bg-ink/60 p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Ambient Light</span>
                    <span id="hw-lux-pill" class="metric rounded px-1.5 py-0.5 text-[10px] font-bold {{ $sensorPillClass }}">{{ $sensorStatus }}</span>
                </div>
                <p class="metric mt-2 text-base font-bold text-white"><span id="hw-lux-val">{{ $room['brightness_lux'] }}</span> <span class="text-xs font-normal text-stone-400">lux</span></p>
                <p id="hw-lux-detail" class="metric mt-1 text-[11px] text-stone-400">Threshold: {{ $room['threshold_lux'] }} lux</p>
            </div>

            {{-- INA219 Power Sensor --}}
            <div class="rounded-lg border border-line/60 bg-ink/60 p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">INA219 Sensor</span>
                    <span id="hw-ina-pill" class="metric rounded px-1.5 py-0.5 text-[10px] font-bold {{ $sensorPillClass }}">{{ $sensorStatus }}</span>
                </div>
                <p id="hw-ina-val" class="metric mt-2 text-base font-bold text-white">{{ $room['voltage'] }} V</p>
                <p id="hw-ina-detail" class="metric mt-1 text-[11px] text-stone-400">{{ $room['power_w'] }} W · {{ number_format($room['current'], 3) }} A</p>
            </div>

            {{-- ESP32 Controller --}}
            <div class="rounded-lg border border-line/60 bg-ink/60 p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">ESP32 Module</span>
                    <span id="hw-esp-pill" class="metric rounded px-1.5 py-0.5 text-[10px] font-bold {{ $espPillClass }}">{{ $espStatus }}</span>
                </div>
                <p class="metric mt-2 truncate text-base font-bold text-white">{{ $device?->name ?? 'Unassigned' }}</p>
                <p id="hw-esp-detail" class="metric mt-1 text-[11px] text-stone-400">Mode: {{ $modeSummary }}</p>
            </div>

            {{-- RTC Module --}}
            <div class="rounded-lg border border-line/60 bg-ink/60 p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">RTC Module</span>
                    <span id="hw-rtc-pill" class="metric rounded px-1.5 py-0.5 text-[10px] font-bold {{ $rtcPillClass }}">{{ $rtcStatus }}</span>
                </div>
                <p id="hw-rtc-time" class="metric mt-2 text-base font-bold text-white">{{ $room['rtc_time'] }}</p>
                <p id="hw-rtc-detail" class="metric mt-1 text-[11px] text-stone-400">Last sync: {{ $room['last_seen'] }}</p>
            </div>
        </div>
    </section>

    {{-- Schedules + activity --}}
    <section class="mt-4 grid gap-4 lg:grid-cols-[1.7fr_1fr]">
        <div class="rounded-xl border border-line bg-panel-2 p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-white">Active Schedules</h2>
                <a href="{{ route('dashboard.schedules') }}" class="text-xs font-semibold text-brand hover:underline">Manage all &rarr;</a>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($schedules as $schedule)
                    <div class="flex items-center justify-between border-b border-line/60 pb-3 last:border-0 last:pb-0">
                        <div>
                            <p class="text-xs font-semibold text-white">{{ $schedule->name }}</p>
                            <p class="metric text-[11px] text-stone-400">{{ $schedule->summary }}</p>
                        </div>
                        <x-schedule-switch :schedule="$schedule" />
                    </div>
                @empty
                    <p class="text-xs text-stone-400">No schedules set yet. <a href="{{ route('dashboard.schedules') }}" class="font-semibold text-brand">Create a schedule</a>.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-line bg-panel-2 p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-white">Recent Activity</h2>
                <a href="{{ route('dashboard.activity') }}" class="text-xs font-semibold text-brand hover:underline">View all &rarr;</a>
            </div>
            <ul class="mt-4 space-y-2.5">
                @forelse ($activity as [$text, $time])
                    <li class="flex flex-wrap justify-between gap-x-3 gap-y-1 text-xs text-stone-300">
                        <span class="min-w-0 flex-1 break-words">{{ $text }}</span>
                        <span class="metric shrink-0 text-stone-400">{{ $time }}</span>
                    </li>
                @empty
                    <li class="text-xs text-stone-400">No recent activity recorded yet.</li>
                @endforelse
            </ul>
        </div>
    </section>

@if (!$device)
    <section class="mt-6 rounded-xl border border-dashed border-line bg-panel-2/50 p-10 text-center">
        <div class="mx-auto mb-5 flex size-16 items-center justify-center rounded-full bg-brand/10 text-brand">
            <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M9 18h6M12 2a7 7 0 014.9 11.9L16 15H8l-.9-1.1A7 7 0 0112 2z"/>
            </svg>
        </div>
        <h2 class="text-base font-bold text-white">Get started with LightSense</h2>
        <p class="mt-2 text-xs leading-relaxed text-stone-400 max-w-sm mx-auto">
            No lighting nodes have been connected yet. Follow these steps to begin monitoring.
        </p>
        <ol class="mt-6 mx-auto max-w-xs text-left space-y-3 text-xs text-stone-300">
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-brand text-black text-[10px] font-bold">1</span>
                <span>Go to <a href="{{ route('dashboard.devices') }}" class="font-semibold text-brand hover:underline">Devices</a> and register your first ESP32 node.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-white/10 text-stone-300 text-[10px] font-bold">2</span>
                <span>Copy the generated secret API key shown after registration.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-white/10 text-stone-300 text-[10px] font-bold">3</span>
                <span>Flash the key to your ESP32 firmware. It will begin sending readings automatically.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-white/10 text-stone-300 text-[10px] font-bold">4</span>
                <span>Return here — the Overview will populate with live sensor data within seconds.</span>
            </li>
        </ol>
        <a href="{{ route('dashboard.devices') }}" class="mt-7 inline-flex items-center gap-1.5 btn btn-primary text-xs">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            Go to Devices
        </a>
    </section>
@endif

@if ($isStaff && $devices->isNotEmpty())
    <dialog id="emergency-shutdown-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-ember/40 bg-panel-2 p-6 text-white shadow-2xl">
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ember/15 text-ember">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-white">Emergency Shutdown</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-stone-300">
                    This will immediately switch <span class="font-semibold text-white">all {{ $devices->count() }} lighting node(s)</span> to <span class="font-semibold text-ember">Manual OFF</span>. Sensors and active schedules will be overridden until restored from the Control Panel.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('dashboard.emergency-shutdown') }}" class="mt-6 flex flex-wrap justify-end gap-2">
            @csrf
            <button type="button"
                    onclick="document.getElementById('emergency-shutdown-dialog').close()"
                    class="btn btn-outline btn-sm">
                Cancel
            </button>
            <button type="submit"
                    class="btn btn-sm bg-ember text-white hover:bg-ember-dark">
                Confirm Shutdown
            </button>
        </form>
    </dialog>
@endif

<x-slot:scripts>
<script>
(function () {
    'use strict';

    const DEVICE_ID = {{ $device?->id ?? 'null' }};
    if (!DEVICE_ID) return; // no device, nothing to poll

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    function setText(id, val) {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    }
    function setHtml(id, val) {
        const el = document.getElementById(id);
        if (el) el.innerHTML = val;
    }

    async function refreshOverview() {
        try {
            const res = await fetch(`/dashboard/overview/status?device=${DEVICE_ID}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }
            });
            if (!res.ok) return;
            const d = await res.json();
            if (!d) return;

            // Presence card
            setText('ov-presence', d.presence);
            setText('ov-last-movement', 'Last movement: ' + d.last_movement);

            // Brightness card
            setText('ov-lux', d.brightness_lux);
            const bar = document.getElementById('ov-lux-bar');
            if (bar) bar.style.width = d.brightness_pct + '%';

            // Power card
            setText('ov-power-val', d.power_w);
            const dot = document.getElementById('ov-online-dot');
            if (dot) {
                dot.className = 'size-2 rounded-full ' + (d.online ? 'bg-live pulse-live' : 'bg-white/20');
            }
            const powerEl = document.getElementById('ov-power');
            if (powerEl) {
                powerEl.className = 'metric mt-2 break-words text-2xl font-bold tracking-tight sm:text-3xl ' + (d.online ? 'text-brand pulse-live' : 'text-stone-300');
            }

            // Energy card
            setText('ov-today-kwh', d.today_kwh);
            setText('ov-month-kwh', d.month_kwh + ' kWh');

            // Telemetry sub-cards
            setText('ov-voltage', d.voltage + ' V');
            setHtml('ov-voltage2', d.voltage + ' V');
            setHtml('ov-current', d.current.toFixed(3) + ' A');
            setHtml('ov-month-kwh2', d.month_kwh + ' kWh');

            // Sensors & Hardware Status
            const sensorStatus = d.online ? (d.has_data ? 'Active' : 'Waiting') : 'Offline';
            const sensorClass = !d.online
                ? 'metric rounded px-1.5 py-0.5 text-[10px] font-bold bg-white/10 text-stone-400'
                : (d.has_data
                    ? 'metric rounded px-1.5 py-0.5 text-[10px] font-bold bg-brand/15 text-brand'
                    : 'metric rounded px-1.5 py-0.5 text-[10px] font-bold bg-white/10 text-stone-300');

            ['hw-pir-pill', 'hw-lux-pill', 'hw-ina-pill'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.textContent = sensorStatus;
                    el.className = sensorClass;
                }
            });

            setText('hw-pir-state', d.presence);
            setText('hw-pir-detail', 'Last motion: ' + d.last_movement);
            setText('hw-lux-val', d.brightness_lux);
            setText('hw-lux-detail', 'Threshold: ' + d.threshold_lux + ' lux');
            setText('hw-ina-val', d.voltage + ' V');
            setText('hw-ina-detail', d.power_w + ' W · ' + d.current.toFixed(3) + ' A');

            const espPill = document.getElementById('hw-esp-pill');
            if (espPill) {
                espPill.textContent = d.online ? 'Online' : 'Offline';
                espPill.className = 'metric rounded px-1.5 py-0.5 text-[10px] font-bold ' + (d.online ? 'bg-brand/15 text-brand' : 'bg-white/10 text-stone-400');
            }
            const modeLabel = d.mode === 'manual' ? ('Manual (' + (d.manual_on ? 'ON' : 'OFF') + ')') : 'Automatic';
            setText('hw-esp-detail', 'Mode: ' + modeLabel);

            const rtcPill = document.getElementById('hw-rtc-pill');
            if (rtcPill) {
                rtcPill.textContent = d.online ? 'Synced' : 'Standby';
                rtcPill.className = 'metric rounded px-1.5 py-0.5 text-[10px] font-bold ' + (d.online ? 'bg-brand/15 text-brand' : 'bg-white/10 text-stone-400');
            }
            setText('hw-rtc-time', d.rtc_time);
            setText('hw-rtc-detail', 'Last sync: ' + d.last_seen);

            const nodeBadge = document.getElementById('hw-node-badge');
            if (nodeBadge) {
                nodeBadge.className = 'metric inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[10px] font-bold ' + (d.online ? 'bg-brand/15 text-brand' : 'bg-white/10 text-stone-400');
                nodeBadge.innerHTML = '<span class="size-1.5 rounded-full ' + (d.online ? 'bg-brand pulse-live' : 'bg-stone-500') + '"></span>' + (d.online ? 'Node Online' : 'Node Offline');
            }

        } catch (_) { /* silent on network error */ }
    }

    // Poll every 15 s (same as Control Panel)
    refreshOverview();
    setInterval(refreshOverview, 15_000);
})();
</script>
</x-slot:scripts>
</x-layouts.dashboard>
