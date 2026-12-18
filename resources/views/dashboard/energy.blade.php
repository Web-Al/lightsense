@php
    $max = max(array_column($week, 1)) ?: 1;
@endphp
<x-layouts.dashboard title="Energy Consumption" :heading="$isOverall ? 'Overall Energy Consumption' : 'Energy: ' . $selectedDevice->location" :sub="$sub">

    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
            <span id="esp32-status-pill"
                  class="metric inline-flex items-center gap-1.5 rounded-md border border-line bg-panel-2 px-2.5 py-1 text-[10px] font-bold text-stone-400">
                <span data-esp32-dot class="size-1.5 rounded-full bg-stone-500"></span>
                <span data-esp32-label>ESP32 Connecting…</span>
            </span>
            @if ($devices->count() > 1)
                <form method="GET" action="{{ route('dashboard.energy') }}">
                    <select name="device" onchange="this.form.submit()" class="metric w-full max-w-full rounded-lg border border-line bg-panel-2 px-3 py-1.5 text-xs text-white focus:border-brand focus:outline-none sm:w-auto" aria-label="Energy Scope">
                        <option value="" @selected($isOverall)>⚡ Overall System (All Nodes)</option>
                        @foreach ($devices as $d)
                            <option value="{{ $d->id }}" @selected(!$isOverall && $selectedDevice->id === $d->id)>{{ $d->location }} - {{ $d->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    </x-slot:actions>

    {{-- Overall Energy Summary Cards --}}
    <section data-esp32-poll class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-3.5 sm:p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Today Energy</p>
            <p class="metric mt-2 break-words text-xl font-bold tracking-tight text-white sm:text-3xl">
                <span id="en-today-wh">{{ number_format($todayKwh * 1000, 2) }}</span> <span class="text-sm font-normal text-stone-400">Wh</span>
            </p>
        </div>
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-3.5 sm:p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Today Cost (PHP)</p>
            <p class="metric mt-2 break-words text-xl font-bold tracking-tight text-brand sm:text-3xl">
                <span id="en-today-cost">₱0.00</span> <span class="text-sm font-normal text-stone-400">PHP</span>
            </p>
        </div>
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-3.5 sm:p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">This Month Cost</p>
            <p class="metric mt-2 break-words text-xl font-bold tracking-tight text-white sm:text-3xl">
                <span id="en-month-cost">₱{{ number_format($monthCost, 2) }}</span> <span class="text-sm font-normal text-stone-400">PHP</span>
            </p>
        </div>
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-3.5 sm:p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Total Cost (Meter)</p>
            <p class="metric mt-2 break-words text-xl font-bold tracking-tight text-white sm:text-3xl">
                <span id="en-total-cost">₱0.00</span> <span class="text-sm font-normal text-stone-400">total</span>
            </p>
        </div>
    </section>
    <p class="metric mt-2 text-xs text-stone-400">
        Cost calculated at <span id="en-rate-label" class="text-brand font-semibold">₱{{ number_format($rate, 2) }}</span> per kWh.
        @if ($isOverall)
            Synced live with ESP32 LightSense Master (<span class="text-stone-300">Reverb WebSocket</span>).
        @endif
    </p>

    {{-- Daily Bar Chart + Live Telemetry --}}
    <section class="mt-4 grid gap-4 lg:grid-cols-[1.7fr_1fr]">
        {{-- Daily Energy Chart --}}
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5 flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold text-white">
                            {{ $isOverall ? 'Overall Daily Electricity Consumption' : 'Daily Electricity Consumption' }}
                        </h2>
                        <p class="text-xs text-stone-400">Past 7 days energy use</p>
                    </div>
                    <span class="metric shrink-0 text-xs text-stone-400">Past 7 days</span>
                </div>

                <div id="en-bar-chart" class="mt-6 flex h-48 items-end gap-1.5 sm:gap-4" role="img" aria-label="Bar chart of kilowatt-hours used in the last 7 days">
                    @foreach ($week as [$day, $kwh])
                        <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                            <span class="metric text-[10px] sm:text-[11px] {{ $loop->last ? 'text-brand font-bold' : 'text-stone-400' }}">
                                {{ number_format($kwh, 3) }}
                            </span>
                            {{-- Past days muted, today highlighted in bright amber --}}
                            <div class="w-full rounded-t-md transition-all duration-300 {{ $loop->last ? 'bg-brand shadow-sm shadow-brand/40' : 'bg-white/15 hover:bg-white/25' }}"
                                 style="height: {{ max(6, round(($kwh / $max) * 100)) }}%"></div>
                            <span class="metric text-[11px] sm:text-xs {{ $loop->last ? 'font-bold text-white' : 'text-stone-400' }}">{{ $day }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <p id="en-chart-caption" class="mt-4 text-xs text-stone-400">Daily kilowatt-hours (kWh). Today's consumption is highlighted in amber.</p>
        </div>

        {{-- Live Readings & Sensor Info --}}
        <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-white">
                        Live System Telemetry
                    </h2>
                    <span class="size-2 rounded-full bg-live pulse-live"></span>
                </div>
                <dl class="mt-4 divide-y divide-line/60 text-xs">
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">Active power</dt>
                        <dd id="en-live-power" class="metric font-bold text-brand">{{ number_format($live['power'], 2) }} W</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">Bus voltage</dt>
                        <dd id="en-live-voltage" class="metric font-semibold text-white">{{ number_format($live['voltage'], 2) }} V</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">Current draw</dt>
                        <dd id="en-live-current" class="metric font-semibold text-white">{{ number_format($live['current'], 3) }} A</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">Mode / Node 2</dt>
                        <dd id="en-live-nodes" class="metric font-semibold text-white">{{ $live['nodes'] }}</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">RTC Time</dt>
                        <dd id="en-live-rtc" class="metric font-bold text-brand">{{ $live['sensor'] }}</dd>
                    </div>
                </dl>
            </div>
            @if (auth()->user()->isStaff())
                <div class="mt-4 pt-3 border-t border-line/60 flex flex-wrap items-end gap-2">
                    <div class="min-w-0 flex-1">
                        <label for="en-rate-input" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-stone-400">Tariff (₱/kWh)</label>
                        <input id="en-rate-input" type="number" step="0.01" min="0" placeholder="15.59"
                               class="metric w-full rounded-lg border border-line bg-ink px-2.5 py-1.5 text-xs text-white focus:border-brand focus:outline-none">
                    </div>
                    <button type="button" id="en-rate-save-btn" class="btn btn-primary !py-1.5 !px-3 !text-xs">Save</button>
                    <button type="button" id="en-meter-reset-btn" class="btn btn-outline !py-1.5 !px-2.5 !text-xs text-ember border-ember/40 hover:bg-ember/10">Reset</button>
                </div>
            @endif
        </div>
    </section>

    {{-- Historical Energy Table (GET /api/logs) --}}
    <section class="mt-4 min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 pb-3 mb-4">
            <div>
                <h2 class="text-sm font-bold text-white">Historical Energy Logs</h2>
                <p class="text-xs text-stone-400">Daily records from <span class="metric text-stone-200">ESP32 Master (/api/logs)</span></p>
            </div>
            <button type="button" id="en-logs-refresh-btn" class="btn btn-outline !py-1 !px-2.5 !text-[11px]">
                Refresh Logs
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-line/60 text-[10px] font-bold text-stone-400 uppercase tracking-wider">
                        <th class="py-2.5 pr-3">Date</th>
                        <th class="py-2.5 px-3 text-right">Energy (Wh)</th>
                        <th class="py-2.5 px-3 text-right">Energy (kWh)</th>
                        <th class="py-2.5 px-3 text-right">Rate (₱/kWh)</th>
                        <th class="py-2.5 pl-3 text-right">Cost (PHP)</th>
                    </tr>
                </thead>
                <tbody id="en-logs-tbody" class="divide-y divide-line/40">
                    <tr>
                        <td colspan="5" class="py-4 text-center text-xs text-stone-400">Waiting for ESP32 energy logs…</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Per-Node Energy Breakdown --}}
    @if ($devices->count() > 0)
        <section class="mt-4 rounded-xl border border-line bg-panel-2 p-5">
            <div class="flex items-center justify-between border-b border-line/60 pb-3 mb-4">
                <div>
                    <h2 class="text-sm font-bold text-white">
                        Node Energy Breakdown ({{ $devices->count() }} Lighting {{ Str::plural('Node', $devices->count()) }})
                    </h2>
                    <p class="text-xs text-stone-400">Individual room contribution to total system power</p>
                </div>
                <span class="text-xs text-stone-400">Real-time aggregation</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-line/60 text-[10px] font-bold text-stone-400 uppercase tracking-wider">
                            <th class="py-2.5 pr-3">Room / Node</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Today</th>
                            <th class="py-2.5 px-3">This Month</th>
                            <th class="py-2.5 px-3">Power Now</th>
                            <th class="py-2.5 px-3 w-44">System Share</th>
                            <th class="py-2.5 pl-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/40">
                        @foreach ($deviceBreakdown as $row)
                            @php $dev = $row['device']; @endphp
                            <tr class="hover:bg-white/5 transition">
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-white">{{ $dev->location }}</div>
                                    <div class="text-[11px] text-stone-400">{{ $dev->name }}@if ($dev->area), {{ $dev->area }}@endif</div>
                                </td>
                                <td class="py-3 px-3">
                                    @if ($row['online'])
                                        <span class="metric inline-flex items-center gap-1 rounded-md bg-brand/15 px-2 py-0.5 text-[10px] font-bold text-brand">
                                            <span class="size-1.5 rounded-full bg-brand pulse-live"></span> Online
                                        </span>
                                    @else
                                        <span class="metric inline-flex items-center gap-1 rounded-md bg-white/10 px-2 py-0.5 text-[10px] text-stone-400">
                                            Offline
                                        </span>
                                    @endif
                                </td>
                                <td class="metric py-3 px-3 font-semibold text-white">{{ number_format($row['todayKwh'], 2) }} kWh</td>
                                <td class="metric py-3 px-3 font-bold text-white">{{ number_format($row['monthKwh'], 2) }} kWh</td>
                                <td class="metric py-3 px-3 font-semibold {{ $row['power'] > 0 ? 'text-brand' : 'text-stone-400' }}">{{ number_format($row['power'], 1) }} W</td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 flex-1 rounded-full bg-white/10 overflow-hidden">
                                            <div class="h-full bg-brand rounded-full" style="width: {{ $row['sharePct'] }}%"></div>
                                        </div>
                                        <span class="metric text-[11px] text-stone-300 w-10 text-right">{{ $row['sharePct'] }}%</span>
                                    </div>
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    @if (auth()->user()->isStaff())
                                        <a href="{{ route('dashboard.controls') }}" class="btn btn-outline !py-1 !px-2.5 !text-[11px]">
                                            Control &rarr;
                                        </a>
                                    @else
                                        <span class="metric text-[11px] text-stone-500">View only</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <x-slot:scripts>
<script>
(function () {
    'use strict';

    const toast = (type, msg) => window.LightSenseToast?.show({ type, message: msg });
    let editingRate = false;
    let cachedLogs = [];
    let liveTodayEntry = null;

    const setText = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    };

    function getLocalDateString(date = new Date()) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function mergeLogsWithLiveToday(rows) {
        const byDate = new Map();
        for (const r of rows) {
            if (r && r.date) {
                byDate.set(String(r.date).slice(0, 10), {
                    date: String(r.date).slice(0, 10),
                    wh: Number(r.wh) || 0,
                    kwh: Number(r.kwh) || 0,
                    ratePhp: Number(r.ratePhp) || 0,
                    costPhp: Number(r.costPhp) || 0,
                });
            }
        }
        if (liveTodayEntry && liveTodayEntry.date) {
            byDate.set(liveTodayEntry.date, liveTodayEntry);
        }
        return Array.from(byDate.values());
    }

    function renderLogsAndChart(rows) {
        const tbody = document.getElementById('en-logs-tbody');
        const chart = document.getElementById('en-bar-chart');
        const caption = document.getElementById('en-chart-caption');
        const api = window.LightSenseESP32;
        const fmtPhp = api ? api.formatPhp : (v) => `₱${Number(v || 0).toFixed(2)}`;

        const merged = mergeLogsWithLiveToday(rows);
        const byDate = new Map(merged.map((r) => [r.date, r]));

        if (tbody) {
            const sortedDesc = [...merged].sort((a, b) => b.date.localeCompare(a.date));
            if (!sortedDesc.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-xs text-stone-400">No historical energy logs recorded yet. Data will appear automatically as ESP32 telemetry arrives.</td></tr>';
            } else {
                tbody.innerHTML = sortedDesc.map((r) => `
                    <tr class="hover:bg-white/5 transition">
                        <td class="metric py-2.5 pr-3 font-semibold text-white">${escapeHtml(r.date)}</td>
                        <td class="metric py-2.5 px-3 text-right text-stone-200">${Number(r.wh).toFixed(2)} Wh</td>
                        <td class="metric py-2.5 px-3 text-right text-stone-200">${Number(r.kwh).toFixed(4)} kWh</td>
                        <td class="metric py-2.5 px-3 text-right text-stone-400">${fmtPhp(r.ratePhp)}</td>
                        <td class="metric py-2.5 pl-3 text-right font-bold text-brand">${fmtPhp(r.costPhp)}</td>
                    </tr>
                `).join('');
            }
        }

        if (chart) {
            const days = [];
            const now = new Date();
            for (let i = 6; i >= 0; i--) {
                const dt = new Date(now.getFullYear(), now.getMonth(), now.getDate() - i);
                const dateStr = getLocalDateString(dt);
                const entry = byDate.get(dateStr);
                days.push({
                    date: dateStr,
                    label: dt.toLocaleDateString('en-US', { weekday: 'short' }),
                    kwh: entry ? (Number(entry.kwh) || 0) : 0,
                });
            }

            const hasAnyEnergy = days.some((d) => d.kwh > 0);
            const rawMaxKwh = Math.max(0, ...days.map((d) => d.kwh));
            const useWh = hasAnyEnergy && rawMaxKwh < 0.1;
            const maxVal = useWh
                ? Math.max(0.01, ...days.map((d) => d.kwh * 1000))
                : Math.max(0.001, rawMaxKwh);

            chart.innerHTML = days.map((d, i) => {
                const isLast = i === days.length - 1;
                const val = useWh ? (d.kwh * 1000) : d.kwh;
                const pct = val > 0 ? Math.max(6, Math.round((val / maxVal) * 100)) : 6;
                const displayVal = useWh ? val.toFixed(2) : val.toFixed(3);
                const unit = useWh ? 'Wh' : 'kWh';
                return `
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2" title="${escapeHtml(d.date)}: ${displayVal} ${unit}">
                        <span class="metric text-[10px] sm:text-[11px] ${isLast ? 'text-brand font-bold' : 'text-stone-400'}">${displayVal}</span>
                        <div class="w-full rounded-t-md transition-all duration-300 ${isLast ? 'bg-brand shadow-sm shadow-brand/40' : 'bg-white/15 hover:bg-white/25'}" style="height: ${pct}%"></div>
                        <span class="metric text-[11px] sm:text-xs ${isLast ? 'font-bold text-white' : 'text-stone-400'}">${escapeHtml(d.label)}</span>
                    </div>
                `;
            }).join('');

            if (caption) {
                if (!hasAnyEnergy) {
                    caption.textContent = 'No energy consumption recorded in the past 7 days yet. Waiting for ESP32 telemetry.';
                } else if (useWh) {
                    caption.textContent = "Daily watt-hours (Wh) over the past 7 days. Today's consumption is highlighted in amber.";
                } else {
                    caption.textContent = "Daily kilowatt-hours (kWh) over the past 7 days. Today's consumption is highlighted in amber.";
                }
            }
        }
    }

    function bindStatus(d) {
        const api = window.LightSenseESP32;
        const fmtPhp = api ? api.formatPhp : (v) => `₱${Number(v || 0).toFixed(2)}`;
        const modeLabel = d.modeName || (api?.MODE_LABELS[d.mode] ?? `Mode ${d.mode}`);

        setText('en-today-wh', Number(d.meter.todayWh).toFixed(2));
        setText('en-today-cost', fmtPhp(d.meter.todayCostPhp));
        setText('en-month-cost', fmtPhp(d.meter.monthCostPhp));
        setText('en-total-cost', fmtPhp(d.meter.totalCostPhp));
        setText('en-rate-label', fmtPhp(d.meter.ratePhp));

        setText('en-live-power', `${Number(d.power).toFixed(1)} mW`);
        setText('en-live-voltage', `${Number(d.voltage).toFixed(2)} V`);
        setText('en-live-current', `${Number(d.current).toFixed(1)} mA`);
        setText('en-live-nodes', `${modeLabel} · N2 ${d.node2Online ? 'On' : 'Off'}`);
        setText('en-live-rtc', d.rtcTime);

        const rateInput = document.getElementById('en-rate-input');
        if (rateInput && !editingRate) {
            rateInput.value = Number(d.meter.ratePhp).toFixed(2);
        }

        const todayWh = Number(d.meter?.todayWh ?? 0);
        const todayKwh = todayWh / 1000;
        const ratePhp = Number(d.meter?.ratePhp ?? 0);
        const todayCostPhp = Number(d.meter?.todayCostPhp ?? (todayKwh * ratePhp));
        liveTodayEntry = {
            date: getLocalDateString(),
            wh: todayWh,
            kwh: todayKwh,
            ratePhp,
            costPhp: todayCostPhp,
        };
        renderLogsAndChart(cachedLogs);
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

    async function loadLogs() {
        const tbody = document.getElementById('en-logs-tbody');
        const api = window.LightSenseESP32;
        if (!api || !tbody) return;

        try {
            const rows = await api.fetchLogs();
            cachedLogs = rows;
            renderLogsAndChart(cachedLogs);
        } catch (err) {
            if (liveTodayEntry) {
                renderLogsAndChart(cachedLogs);
                return;
            }
            tbody.innerHTML = `<tr><td colspan="5" class="py-4 text-center text-xs text-ember">Could not load energy logs (${escapeHtml(err?.message || 'network error')}).</td></tr>`;
        }
    }

    const rateInput = document.getElementById('en-rate-input');
    if (rateInput) {
        rateInput.addEventListener('focus', () => { editingRate = true; });
        rateInput.addEventListener('blur', () => { editingRate = false; });
    }

    document.getElementById('en-rate-save-btn')?.addEventListener('click', async () => {
        const val = parseFloat(rateInput?.value ?? '');
        if (!Number.isFinite(val) || val < 0) {
            toast('error', 'Enter a valid PHP tariff rate (e.g. 15.59).');
            return;
        }
        try {
            await window.LightSenseESP32.sendControl({ ratePhp: val });
            toast('success', `PHP tariff updated to ₱${val.toFixed(2)}/kWh`);
        } catch (err) {
            toast('error', `Could not update tariff: ${err.message}`);
        }
    });

    document.getElementById('en-meter-reset-btn')?.addEventListener('click', async () => {
        if (!window.confirm('Reset the ESP32 PHP electricity meter?')) return;
        try {
            await window.LightSenseESP32.sendControl({ resetMeter: true });
            toast('success', 'Electricity meter reset.');
            loadLogs();
        } catch (err) {
            toast('error', `Could not reset meter: ${err.message}`);
        }
    });

    document.getElementById('en-logs-refresh-btn')?.addEventListener('click', loadLogs);

    document.addEventListener('DOMContentLoaded', () => {
        if (window.LightSenseESP32) {
            window.LightSenseESP32.onStatus(bindStatus);
            loadLogs();
        }
    });
})();
</script>
    </x-slot:scripts>
</x-layouts.dashboard>
