@php
    $online = $device?->isOnline() ?? false;
    $isStaff = auth()->user()->isStaff() || auth()->user()->isAdmin();
@endphp
<x-layouts.dashboard title="Overview" :heading="$room['name']" :sub="$sub" :live="$online">
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
            <span id="esp32-status-pill"
                  class="metric inline-flex items-center gap-1.5 rounded-md border border-line bg-panel-2 px-2.5 py-1 text-[10px] font-bold text-stone-400">
                <span data-esp32-dot class="size-1.5 rounded-full bg-stone-500"></span>
                <span data-esp32-label>ESP32 Connecting…</span>
            </span>
            @if ($devices->count() > 1)
                <form method="GET" action="{{ route('dashboard') }}">
                    <select name="device" onchange="this.form.submit()" class="metric w-full max-w-full rounded-lg border border-line bg-panel-2 px-3 py-1.5 text-xs text-white focus:border-brand focus:outline-none sm:w-auto" aria-label="Choose a room node">
                        @foreach ($devices as $d)
                            <option value="{{ $d->id }}" @selected($device && $d->id === $device->id)>{{ $d->location }} - {{ $d->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            @if ($isStaff)
                <button type="button"
                        id="esp32-emergency-toggle-btn"
                        onclick="document.getElementById('emergency-shutdown-dialog').showModal()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-ember px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-ember-dark focus:outline-none">
                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 2v8M18.36 6.64a9 9 0 11-12.73 0"/>
                    </svg>
                    <span id="esp32-emergency-btn-label">Emergency Shutdown</span>
                </button>
            @endif
        </div>
    </x-slot:actions>

    {{-- Readouts: Telemetry & occupancy metric panels --}}
    <section data-esp32-poll class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-3.5 sm:p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Presence</p>
            <p id="ov-presence" class="metric mt-2 break-words text-xl font-bold tracking-tight text-white sm:text-3xl">{{ $room['presence'] }}</p>
            <p id="ov-last-movement" class="metric mt-3 break-words text-[11px] text-stone-400">Last movement: {{ $room['last_movement'] }}</p>
        </div>

        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-3.5 sm:p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Room brightness</p>
            <p class="metric mt-2 break-words text-xl font-bold tracking-tight text-white sm:text-3xl">
                <span id="ov-lux">{{ $room['brightness_lux'] }}</span><span class="ml-1 text-sm font-normal text-stone-400">lux</span>
            </p>
            <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-white/10">
                <div id="ov-lux-bar" class="h-full rounded-full bg-brand" style="width: {{ $room['brightness_pct'] }}%"></div>
            </div>
        </div>

        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-3.5 sm:p-4">
            <p class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-stone-400">
                Power now
                <span id="ov-online-dot" class="size-2 shrink-0 rounded-full {{ $online ? 'bg-live pulse-live' : 'bg-white/20' }}"></span>
            </p>
            <p id="ov-power" class="metric mt-2 break-words text-xl font-bold tracking-tight {{ $online ? 'text-brand pulse-live' : 'text-stone-300' }} sm:text-3xl">
                <span id="ov-power-val">{{ $room['power_w'] }}</span><span id="ov-power-unit" class="ml-1 text-sm font-normal text-stone-400">mW</span>
            </p>
            <p class="metric mt-3 break-words text-[11px] text-stone-400">Bus voltage: <span id="ov-voltage" class="text-white">{{ $room['voltage'] }} V</span></p>
        </div>

        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-3.5 sm:p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Energy today</p>
            <p class="metric mt-2 break-words text-xl font-bold tracking-tight text-white sm:text-3xl">
                <span id="ov-today-kwh">{{ $room['today_kwh'] }}</span><span id="ov-today-unit" class="ml-1 text-sm font-normal text-stone-400">Wh</span>
            </p>
            <p class="metric mt-3 break-words text-[11px] text-stone-400">Today cost: <span id="ov-today-cost" class="text-brand">₱0.00</span> · Month: <span id="ov-month-kwh" class="text-white">₱0.00</span></p>
        </div>
    </section>

    {{-- Power telemetry chart + System & Sensor telemetry card --}}
    <section class="mt-4 grid gap-4 lg:grid-cols-[1.7fr_1fr]">
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5">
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
                <polyline id="ov-power-polyline" fill="none" stroke="#f5a524" stroke-width="2.5" points="{{ $chartPoints }}"/>
            </svg>
            <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                @foreach ([
                    ['Bus voltage', '<span id="ov-voltage2">'.$room['voltage'].' V</span>'],
                    ['Current', '<span id="ov-current">'.number_format($room['current'], 3).' mA</span>'],
                    ['PHP Meter (Total)', '<span id="ov-month-kwh2">₱0.00</span>']
                ] as [$k, $v])
                    <div class="rounded-lg border border-line/40 bg-ink/60 p-3">
                        <p class="text-[10px] uppercase tracking-wider text-stone-400">{{ $k }}</p>
                        <p class="metric mt-1 text-sm font-semibold text-white">{!! $v !!}</p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Sensor & Energy Overview --}}
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-white">Sensor &amp; Node Telemetry</h2>
                    <span id="ov-mode-badge" class="metric rounded-md bg-brand/15 px-2 py-0.5 text-[10px] font-bold text-brand">
                        INA219
                    </span>
                </div>

                <div class="mt-5 space-y-3">
                    <div class="flex items-center justify-between text-xs border-b border-line/60 pb-2">
                        <span class="text-stone-400">System Mode</span>
                        <span id="ov-mode-name" class="metric font-semibold text-brand">
                            —
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs border-b border-line/60 pb-2">
                        <span class="text-stone-400">Node 2 Status</span>
                        <span id="ov-node2-status" class="metric font-semibold {{ $online ? 'text-brand' : 'text-stone-500' }}">
                            {{ $online ? 'Online' : 'Offline' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs border-b border-line/60 pb-2">
                        <span class="text-stone-400">Bulb 1 / Bulb 2</span>
                        <span id="ov-bulbs-summary" class="metric font-semibold text-white">
                            0% / 0%
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs border-b border-line/60 pb-2">
                        <span class="text-stone-400">PHP Tariff Rate</span>
                        <span id="ov-rate-php" class="metric font-semibold text-white">
                            ₱0.00 / kWh
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-stone-400">Ambient Sensor</span>
                        <span id="ov-ambient-summary" class="metric font-semibold text-white">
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
    <section class="mt-4 min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5" aria-label="Sensors and Hardware Status">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-white">Sensors &amp; Hardware Status</h2>
                <p class="text-xs text-stone-400">Live module health for PIR, ambient light, power sensor, ESP32, and RTC</p>
            </div>
            <span id="hw-node-badge" class="metric inline-flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1 text-[10px] font-bold {{ $espPillClass }}">
                <span class="size-1.5 rounded-full {{ $online ? 'bg-brand pulse-live' : 'bg-stone-500' }}"></span>
                {{ $device ? ($online ? 'Node Online' : 'Node Offline') : 'No Node' }}
            </span>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            {{-- PIR Motion Sensor --}}
            <div class="min-w-0 rounded-lg border border-line/60 bg-ink/60 p-3.5">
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

            {{-- INA219 DC Power Monitor --}}
            <div class="rounded-lg border border-line/60 bg-ink/60 p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">INA219 Monitor</span>
                    <span id="hw-ina219-pill" class="metric rounded px-1.5 py-0.5 text-[10px] font-bold {{ $sensorPillClass }}">{{ $sensorStatus }}</span>
                </div>
                <p id="hw-ina219-val" class="metric mt-2 text-base font-bold text-white">{{ $room['voltage'] }} V</p>
                <p id="hw-ina219-detail" class="metric mt-1 text-[11px] text-stone-400">{{ $room['power_w'] }} W · {{ number_format($room['current'], 3) }} A</p>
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
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-white">Active Schedules</h2>
                <a href="{{ route('dashboard.schedules') }}" class="shrink-0 text-xs font-semibold text-brand hover:underline">{{ $isStaff ? 'Manage all' : 'View all' }} &rarr;</a>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($schedules as $schedule)
                    <div class="flex items-center justify-between gap-3 border-b border-line/60 pb-3 last:border-0 last:pb-0">
                        <div class="min-w-0 flex-1">
                            <p class="break-words [overflow-wrap:anywhere] text-xs font-semibold text-white">{{ $schedule->name }}</p>
                            <p class="metric mt-0.5 break-words [overflow-wrap:anywhere] text-[11px] text-stone-400">{{ $schedule->summary }}</p>
                        </div>
                        <div class="shrink-0">
                            <x-schedule-switch :schedule="$schedule" />
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-stone-400">No schedules set yet.@if ($isStaff) <a href="{{ route('dashboard.schedules') }}" class="font-semibold text-brand">Create a schedule</a>.@endif</p>
                @endforelse
            </div>
        </div>

        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-white">Recent Activity</h2>
                <a href="{{ route('dashboard.activity') }}" class="shrink-0 text-xs font-semibold text-brand hover:underline">View all &rarr;</a>
            </div>
            <ul class="mt-4 space-y-2.5">
                @forelse ($activity as [$text, $time])
                    <li class="flex flex-wrap justify-between gap-x-3 gap-y-1 text-xs text-stone-300">
                        <span class="min-w-0 flex-1 break-words [overflow-wrap:anywhere]">{{ $text }}</span>
                        <span class="metric shrink-0 text-stone-400">{{ $time }}</span>
                    </li>
                @empty
                    <li class="text-xs text-stone-400">No recent activity recorded yet.</li>
                @endforelse
            </ul>
        </div>
    </section>

    @if ($isStaff)
        <dialog id="emergency-shutdown-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-ember/40 bg-panel-2 p-6 text-white shadow-2xl">
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ember/15 text-ember">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h3 id="esp32-emergency-dialog-title" class="text-base font-bold text-white">Emergency Shutdown</h3>
                    <p id="esp32-emergency-dialog-body" class="mt-1.5 text-xs leading-relaxed text-stone-300">
                        This will send <span class="metric font-semibold text-ember">{"emergency": true}</span> to the ESP32 Master over <span class="metric text-white">Reverb WebSocket</span>, immediately turning off outputs until reset.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2">
                <button type="button"
                        onclick="document.getElementById('emergency-shutdown-dialog').close()"
                        class="btn btn-outline btn-sm">
                    Cancel
                </button>
                <button type="button"
                        id="esp32-emergency-confirm-btn"
                        class="btn btn-sm bg-ember text-white hover:bg-ember-dark">
                    Confirm Shutdown
                </button>
            </div>
        </dialog>
    @endif

<x-slot:scripts>
<script>
(function () {
    'use strict';

    const toast = (type, msg) => window.LightSenseToast?.show({ type, message: msg });
    const powerHistory = [];
    const MAX_POINTS = 24;
    let currentEmergency = false;

    function setText(id, val) {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    }

    function updatePowerChart(powerMw) {
        powerHistory.push(Number(powerMw) || 0);
        if (powerHistory.length > MAX_POINTS) powerHistory.shift();

        const poly = document.getElementById('ov-power-polyline');
        if (!poly) return;
        if (powerHistory.length < 2) {
            poly.setAttribute('points', '0,106 400,106');
            return;
        }
        const max = Math.max(100, ...powerHistory);
        const step = 400 / (powerHistory.length - 1);
        const pts = powerHistory
            .map((p, i) => `${(i * step).toFixed(1)},${(106 - (p / max) * 96).toFixed(1)}`)
            .join(' ');
        poly.setAttribute('points', pts);
    }

    @if ($isStaff)
    function renderEmergencyState(emergency) {
        currentEmergency = Boolean(emergency);
        const btn = document.getElementById('esp32-emergency-toggle-btn');
        const btnLabel = document.getElementById('esp32-emergency-btn-label');
        const dialogTitle = document.getElementById('esp32-emergency-dialog-title');
        const dialogBody = document.getElementById('esp32-emergency-dialog-body');
        const confirmBtn = document.getElementById('esp32-emergency-confirm-btn');

        if (currentEmergency) {
            if (btn) btn.className = 'inline-flex items-center gap-1.5 rounded-lg bg-brand px-3 py-1.5 text-xs font-bold text-black shadow-xs transition hover:brightness-105 focus:outline-none';
            if (btnLabel) btnLabel.textContent = 'Reset Emergency Stop';
            if (dialogTitle) dialogTitle.textContent = 'Reset Emergency Stop';
            if (dialogBody) dialogBody.innerHTML = 'Emergency stop is currently <span class="font-semibold text-ember">ACTIVE</span>. Confirming will send <span class="metric font-semibold text-brand">{"emergency": false}</span> to resume normal operation.';
            if (confirmBtn) {
                confirmBtn.textContent = 'Reset Emergency';
                confirmBtn.className = 'btn btn-sm btn-primary';
            }
        } else {
            if (btn) btn.className = 'inline-flex items-center gap-1.5 rounded-lg bg-ember px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-ember-dark focus:outline-none';
            if (btnLabel) btnLabel.textContent = 'Emergency Shutdown';
            if (dialogTitle) dialogTitle.textContent = 'Emergency Shutdown';
            if (dialogBody) dialogBody.innerHTML = 'This will send <span class="metric font-semibold text-ember">{"emergency": true}</span> to the ESP32 Master over <span class="metric text-white">Reverb WebSocket</span>, immediately turning off outputs until reset.';
            if (confirmBtn) {
                confirmBtn.textContent = 'Confirm Shutdown';
                confirmBtn.className = 'btn btn-sm bg-ember text-white hover:bg-ember-dark';
            }
        }
    }
    @endif

    function bindStatus(d) {
        const api = window.LightSenseESP32;
        const fmtPhp = api ? api.formatPhp : (v) => `₱${Number(v || 0).toFixed(2)}`;

        // Presence / motion
        const presenceText = d.motion ? 'Occupied' : 'Empty';
        setText('ov-presence', presenceText);
        setText('ov-last-movement', d.motion ? 'Motion detected now' : 'No motion detected');

        // Ambient brightness (lux)
        const luxVal = Number(d.lux).toFixed(1);
        setText('ov-lux', luxVal);
        setText('ov-ambient-summary', `${luxVal} lux`);
        const luxPct = Math.min(100, Math.max(0, Math.round((Number(d.lux) / 1000) * 100)));
        const bar = document.getElementById('ov-lux-bar');
        if (bar) bar.style.width = `${luxPct}%`;

        // Power (mW), Voltage (V), Current (mA)
        setText('ov-power-val', Number(d.power).toFixed(1));
        setText('ov-power-unit', 'mW');
        setText('ov-voltage', `${Number(d.voltage).toFixed(2)} V`);
        setText('ov-voltage2', `${Number(d.voltage).toFixed(2)} V`);
        setText('ov-current', `${Number(d.current).toFixed(1)} mA`);
        updatePowerChart(d.power);

        const dot = document.getElementById('ov-online-dot');
        if (dot) dot.className = 'size-2 rounded-full ' + (d.emergency ? 'bg-ember' : 'bg-live pulse-live');
        const powerEl = document.getElementById('ov-power');
        if (powerEl) {
            powerEl.className = 'metric mt-2 break-words text-2xl font-bold tracking-tight sm:text-3xl ' +
                (d.emergency ? 'text-ember' : 'text-brand pulse-live');
        }

        // PHP Electricity Meter
        setText('ov-today-kwh', Number(d.meter.todayWh).toFixed(2));
        setText('ov-today-unit', 'Wh');
        setText('ov-today-cost', fmtPhp(d.meter.todayCostPhp));
        setText('ov-month-kwh', fmtPhp(d.meter.monthCostPhp));
        setText('ov-month-kwh2', fmtPhp(d.meter.totalCostPhp));
        setText('ov-rate-php', `${fmtPhp(d.meter.ratePhp)} / kWh`);

        // System & Mode + Bulbs
        const modeLabel = d.modeName || (api?.MODE_LABELS[d.mode] ?? `Mode ${d.mode}`);
        setText('ov-mode-name', d.emergency ? `${modeLabel} (EMERGENCY)` : modeLabel);
        setText('ov-mode-badge', d.emergency ? 'EMERGENCY' : modeLabel.toUpperCase());
        const modeBadge = document.getElementById('ov-mode-badge');
        if (modeBadge) {
            modeBadge.className = 'metric rounded-md px-2 py-0.5 text-[10px] font-bold ' +
                (d.emergency ? 'bg-ember/20 text-ember' : 'bg-brand/15 text-brand');
        }

        const node2El = document.getElementById('ov-node2-status');
        if (node2El) {
            node2El.textContent = d.node2Online ? 'Online' : 'Offline';
            node2El.className = 'metric font-semibold ' + (d.node2Online ? 'text-brand' : 'text-stone-500');
        }
        setText('ov-bulbs-summary', `${d.b1}% / ${d.b2}%`);

        // Hardware Status cards
        const activeClass = 'metric rounded px-1.5 py-0.5 text-[10px] font-bold bg-brand/15 text-brand';
        const idleClass = 'metric rounded px-1.5 py-0.5 text-[10px] font-bold bg-white/10 text-stone-400';
        const alertClass = 'metric rounded px-1.5 py-0.5 text-[10px] font-bold bg-ember/20 text-ember';

        ['hw-pir-pill', 'hw-lux-pill', 'hw-ina219-pill'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) {
                el.textContent = 'Active';
                el.className = activeClass;
            }
        });

        setText('hw-pir-state', presenceText);
        setText('hw-pir-detail', d.motion ? 'Sensor triggered' : 'Standby');
        setText('hw-lux-val', luxVal);
        setText('hw-lux-detail', `Bulbs: B1 ${d.b1}% · B2 ${d.b2}%`);
        setText('hw-ina219-val', `${Number(d.voltage).toFixed(2)} V`);
        setText('hw-ina219-detail', `${Number(d.power).toFixed(1)} mW · ${Number(d.current).toFixed(1)} mA`);

        const espPill = document.getElementById('hw-esp-pill');
        if (espPill) {
            espPill.textContent = d.emergency ? 'E-Stop' : 'Online';
            espPill.className = d.emergency ? alertClass : activeClass;
        }
        setText('hw-esp-detail', `Mode: ${modeLabel} (${d.mode})`);

        const rtcPill = document.getElementById('hw-rtc-pill');
        if (rtcPill) {
            rtcPill.textContent = d.node2Online ? 'Node2 OK' : 'Synced';
            rtcPill.className = d.node2Online ? activeClass : idleClass;
        }
        setText('hw-rtc-time', d.rtcTime);
        setText('hw-rtc-detail', `Node 2: ${d.node2Online ? 'Online' : 'Offline'}`);

        const nodeBadge = document.getElementById('hw-node-badge');
        if (nodeBadge) {
            nodeBadge.className = 'metric inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[10px] font-bold ' +
                (d.emergency ? 'bg-ember/20 text-ember' : 'bg-brand/15 text-brand');
            nodeBadge.innerHTML = '<span class="size-1.5 rounded-full ' +
                (d.emergency ? 'bg-ember' : 'bg-brand pulse-live') + '"></span>' +
                (d.emergency ? 'Emergency Stop Active' : `Master Online · ${modeLabel}`);
        }

        @if ($isStaff)
        renderEmergencyState(d.emergency);
        @endif
    }

    @if ($isStaff)
    document.getElementById('esp32-emergency-confirm-btn')?.addEventListener('click', async () => {
        const dialog = document.getElementById('emergency-shutdown-dialog');
        const nextState = !currentEmergency;
        try {
            await window.LightSenseESP32.sendControl({ emergency: nextState });
            dialog?.close();
            toast(nextState ? 'warning' : 'success', nextState ? 'Emergency stop activated on ESP32.' : 'Emergency stop reset.');
        } catch (err) {
            toast('error', `Could not send emergency command: ${err.message}`);
        }
    });
    @endif

    document.addEventListener('DOMContentLoaded', () => {
        if (window.LightSenseESP32) {
            window.LightSenseESP32.onStatus(bindStatus);
            window.LightSenseESP32.onConnectionChange((isConnected) => {
                if (!isConnected) {
                    const nodeBadge = document.getElementById('hw-node-badge');
                    if (nodeBadge) {
                        nodeBadge.className = 'metric inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-[10px] font-bold bg-ember/15 text-ember';
                        nodeBadge.innerHTML = '<span class="size-1.5 rounded-full bg-ember"></span>Master Disconnected';
                    }
                }
            });
        }
    });
})();
</script>
</x-slot:scripts>
</x-layouts.dashboard>
