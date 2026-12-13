@php
    $isStaff = auth()->user()->isStaff() || auth()->user()->isAdmin();
    $isAdmin = auth()->user()->isAdmin();
@endphp
<x-layouts.dashboard title="Control Panel" heading="Control Panel"
    sub="Manage each light individually — mode, brightness threshold, and manual override"
    :live="true">

    <x-slot:actions>
        {{-- Live-refresh badge --}}
        <span id="refresh-badge"
              class="metric flex items-center gap-1.5 rounded-sm border border-line bg-panel px-2.5 py-1 text-[10px] text-stone-500">
            <span class="size-1.5 rounded-full bg-live pulse-live"></span>
            Auto-refresh every 15 s
        </span>
    </x-slot:actions>

    @if ($devices->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-line bg-panel-2/50 p-10 text-center">
            <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-white/5 text-stone-400">
                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M9 18h6M12 2a7 7 0 014.9 11.9L16 15H8l-.9-1.1A7 7 0 0112 2z"/>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-white">No lighting nodes yet</h3>
            <p class="mt-1.5 text-xs leading-relaxed text-stone-400 max-w-xs mx-auto">
                Register your first ESP32 node on the Devices page, then copy the generated API key to your firmware.
            </p>
            @if ($isAdmin)
                <a href="{{ route('dashboard.devices') }}" class="mt-5 inline-flex items-center gap-1.5 btn btn-primary text-xs">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Add First Node
                </a>
            @else
                <p class="mt-4 text-xs text-stone-500">Ask an administrator to add a lighting node on the Devices page.</p>
            @endif
        </div>
    @else
        @foreach ($groups as $areaName => $areaDevices)
            {{-- Area group header --}}
            <section class="mt-5 first:mt-4">
                <h2 class="eyebrow mb-2 text-[10px] tracking-widest uppercase">{{ $areaName }}</h2>

                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($areaDevices as $device)
                        @php $r = $device->latestReading; $online = $device->isOnline(); @endphp

                        <article
                            class="control-card rounded-xl border border-line bg-panel-2 flex flex-col overflow-hidden shadow-xs"
                            data-device-id="{{ $device->id }}"
                            data-mode="{{ $device->mode }}"
                            data-manual-on="{{ $device->manual_on ? '1' : '0' }}"
                            data-lux-threshold="{{ $device->lux_threshold }}">

                            {{-- Card header --}}
                            <div class="flex items-start justify-between gap-2 border-b border-line px-4 pt-4 pb-3">
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-bold text-white">{{ $device->location }}</h3>
                                    <p class="truncate text-[11px] text-stone-400">{{ $device->name }}</p>
                                </div>

                                {{-- Online / Offline pill --}}
                                @if ($online)
                                    <span class="online-pill metric flex shrink-0 items-center gap-1 rounded-md bg-brand/15 px-2 py-0.5 text-[10px] font-bold text-brand">
                                        <span class="size-1.5 rounded-full bg-brand pulse-live"></span>Online
                                    </span>
                                @else
                                    <span class="online-pill metric flex shrink-0 items-center gap-1 rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-semibold text-stone-400">
                                        <span class="size-1.5 rounded-full bg-stone-500"></span>{{ $device->last_seen_at ? 'Offline' : 'No data' }}
                                    </span>
                                @endif
                            </div>

                            {{-- Live readings --}}
                            <dl class="live-readings grid grid-cols-4 gap-px border-b border-line bg-line">
                                @php
                                    $cells = [
                                        ['LUX',     $r ? $r->lux . ' lx' : '—',  ''],
                                        ['PRESENCE', $r ? ($r->presence ? 'Yes' : 'No') : '—', ''],
                                        ['LIGHTS',   $r ? ($r->lights_on ? 'On' : 'Off') : '—', $r && $r->lights_on ? 'text-brand' : ''],
                                        ['POWER',    $r ? ($r->power ?? 0) . ' W' : '—', ''],
                                    ];
                                @endphp
                                @foreach ($cells as [$k, $v, $cls])
                                    <div class="bg-ink/70 px-2.5 py-2.5">
                                        <dt class="metric text-[9px] font-bold text-stone-400 uppercase tracking-wider">{{ $k }}</dt>
                                        <dd class="metric text-xs font-semibold text-white {{ $cls }}" data-cell="{{ strtolower($k) }}">{{ $v }}</dd>
                                    </div>
                                @endforeach
                            </dl>

                            {{-- Last updated --}}
                            <p class="last-updated border-b border-line px-4 py-2 text-[10px] text-stone-400">
                                {{ $r ? 'Updated ' . $r->recorded_at->diffForHumans() : 'No readings yet' }}
                            </p>

                            {{-- Controls (staff / admin only) --}}
                            @if ($isStaff)
                                <div class="flex flex-col gap-4 p-4">

                                    {{-- Mode toggle --}}
                                    <div>
                                        <p class="mb-2 text-[10px] font-bold text-stone-400 uppercase tracking-wider">Mode</p>
                                        <div class="mode-toggle inline-flex rounded-lg border border-line overflow-hidden text-xs font-semibold">
                                            <button type="button"
                                                    data-mode-btn="automatic"
                                                    class="mode-btn px-3 py-1.5 transition {{ $device->mode === 'automatic' ? 'bg-brand text-black font-bold' : 'bg-panel-2 text-stone-300 hover:text-white hover:bg-white/5' }}">
                                                Automatic
                                            </button>
                                            <button type="button"
                                                    data-mode-btn="manual"
                                                    class="mode-btn px-3 py-1.5 border-l border-line transition {{ $device->mode === 'manual' ? 'bg-brand text-black font-bold' : 'bg-panel-2 text-stone-300 hover:text-white hover:bg-white/5' }}">
                                                Manual
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Manual on/off — only interactive in manual mode --}}
                                    <div>
                                        <p class="mb-2 text-[10px] font-bold text-stone-400 uppercase tracking-wider">Light</p>
                                        <div class="flex items-center gap-3">
                                            <button type="button"
                                                    data-light-btn="on"
                                                    class="light-btn btn {{ $device->manual_on ? 'btn-primary' : 'btn-outline' }} py-1.5 text-xs
                                                           {{ $device->mode !== 'manual' ? 'opacity-40 cursor-not-allowed' : '' }}"
                                                    {{ $device->mode !== 'manual' ? 'disabled' : '' }}>
                                                <svg class="mr-1.5 size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M9 18h6M12 2a7 7 0 014.9 11.9L16 15H8l-.9-1.1A7 7 0 0112 2z"/>
                                                </svg>
                                                Turn On
                                            </button>
                                            <button type="button"
                                                    data-light-btn="off"
                                                    class="light-btn btn {{ !$device->manual_on ? 'btn-dark' : 'btn-outline' }} py-1.5 text-xs
                                                           {{ $device->mode !== 'manual' ? 'opacity-40 cursor-not-allowed' : '' }}"
                                                    {{ $device->mode !== 'manual' ? 'disabled' : '' }}>
                                                <svg class="mr-1.5 size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M12 2v2M12 20v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M2 12h2M20 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
                                                </svg>
                                                Turn Off
                                            </button>

                                            {{-- Live status dot --}}
                                            <span class="light-status-label metric flex items-center gap-1.5 text-xs font-semibold
                                                         {{ $r && $r->lights_on ? 'text-brand' : 'text-stone-400' }}">
                                                <span class="size-1.5 rounded-full {{ $r && $r->lights_on ? 'bg-brand pulse-live' : 'bg-white/20' }}"></span>
                                                {{ $r ? ($r->lights_on ? 'On' : 'Off') : '—' }}
                                            </span>
                                        </div>
                                        <p class="manual-mode-hint mt-1.5 text-[10px] text-stone-400 {{ $device->mode === 'manual' ? 'hidden' : '' }}">Switch to Manual mode to control the light directly.</p>
                                    </div>

                                    {{-- Lux threshold slider --}}
                                    <div>
                                        <div class="flex items-center justify-between mb-2">
                                            <p class="text-[10px] font-bold text-stone-400 uppercase tracking-wider">Auto-on below</p>
                                            <div class="flex items-center gap-1.5">
                                                <span class="lux-label metric text-xs font-bold text-brand">{{ $device->lux_threshold }} lx</span>
                                                <span class="lux-context metric rounded-md bg-white/10 px-1.5 py-0.5 text-[9px] text-stone-400"></span>
                                            </div>
                                        </div>
                                        <input
                                            type="range"
                                            min="0" max="2000" step="10"
                                            value="{{ $device->lux_threshold }}"
                                            class="lux-slider w-full accent-brand cursor-pointer"
                                            aria-label="Lux threshold">
                                        <div class="mt-1.5 flex justify-between text-[9px] text-stone-500 metric">
                                            <span title="Lights never turn on automatically">0 — Never</span>
                                            <span title="Dim room / dusk">100 — Dim</span>
                                            <span title="Typical indoor threshold">300 — Indoor</span>
                                            <span title="Near a window">1000 — Bright</span>
                                            <span title="Lights always auto-on">2000 — Always</span>
                                        </div>
                                        <button type="button"
                                                class="save-lux-btn btn btn-outline mt-3 py-1.5 text-xs">
                                            Save threshold
                                        </button>
                                    </div>

                                </div>
                            @else
                                {{-- Viewer: read-only state description --}}
                                <div class="p-4">
                                    <p class="text-xs text-stone-400">
                                        Mode: <span class="font-semibold text-white">{{ ucfirst($device->mode) }}</span>
                                        @if ($device->mode === 'manual')
                                            &mdash; Light is <span class="font-semibold {{ $device->manual_on ? 'text-brand' : 'text-white' }}">{{ $device->manual_on ? 'On' : 'Off' }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 text-[11px] text-stone-400">You need staff access to control lights.</p>
                                </div>
                            @endif

                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif

    <x-slot:scripts>
<script>
(function () {
    'use strict';

    const CSRF  = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const toast = (type, msg) => window.LightSenseToast?.show({ type, message: msg });

    /* ------------------------------------------------------------------ */
    /*  Helpers                                                             */
    /* ------------------------------------------------------------------ */

    function getLuxContext(val) {
        if (val == 0)    return 'Never auto-on';
        if (val <= 30)   return 'Pitch dark';
        if (val <= 80)   return 'Candle / night';
        if (val <= 150)  return 'Very dim room';
        if (val <= 300)  return 'Dim room / dusk';
        if (val <= 500)  return 'Well-lit room';
        if (val <= 800)  return 'Bright office';
        if (val <= 1200) return 'Near a window';
        if (val <= 1800) return 'Overcast outside';
        return 'Always auto-on';
    }

    async function patchSettings(deviceId, payload) {
        const res = await fetch(`/dashboard/devices/${deviceId}/settings`, {
            method : 'PATCH',
            headers: {
                'Content-Type'    : 'application/json',
                'Accept'          : 'application/json',
                'X-CSRF-TOKEN'    : CSRF,
            },
            body: JSON.stringify(payload),
        });
        if (!res.ok) throw new Error(await res.text());
        return res.json();
    }

    function setLoading(card, loading) {
        card.dataset.saving = loading ? '1' : '0';
        const isManual = card.dataset.mode === 'manual';

        card.querySelectorAll('button').forEach(b => {
            if (loading) {
                b.disabled = true;
            } else if (b.hasAttribute('data-light-btn')) {
                b.disabled = !isManual;
            } else {
                b.disabled = false;
            }
        });
        card.style.opacity = loading ? '0.7' : '';
    }

    function applyModeState(card, mode) {
        const isManual = mode === 'manual';
        card.dataset.mode = mode;

        // Update active/inactive mode button classes (dark theme)
        card.querySelectorAll('[data-mode-btn]').forEach(b => {
            const active = b.dataset.modeBtn === mode;
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
            b.classList.toggle('bg-brand', active);
            b.classList.toggle('text-black', active);
            b.classList.toggle('font-bold', active);

            b.classList.toggle('bg-panel-2', !active);
            b.classList.toggle('text-stone-300', !active);
            b.classList.toggle('hover:text-white', !active);
            b.classList.toggle('hover:bg-white/5', !active);
        });

        // Restyle and enable/disable manual light buttons
        const isOn = card.dataset.manualOn === '1';
        const onBtn = card.querySelector('[data-light-btn="on"]');
        const offBtn = card.querySelector('[data-light-btn="off"]');
        if (onBtn) {
            onBtn.disabled = !isManual;
            onBtn.className = refreshLightBtnClass('on', isOn, mode);
        }
        if (offBtn) {
            offBtn.disabled = !isManual;
            offBtn.className = refreshLightBtnClass('off', isOn, mode);
        }

        // Toggle helper text
        const hint = card.querySelector('.manual-mode-hint');
        if (hint) hint.classList.toggle('hidden', isManual);
    }

    function applyLightState(card, isOn) {
        card.dataset.manualOn = isOn ? '1' : '0';

        const onBtn = card.querySelector('[data-light-btn="on"]');
        const offBtn = card.querySelector('[data-light-btn="off"]');
        if (onBtn) onBtn.className = refreshLightBtnClass('on', isOn, card.dataset.mode);
        if (offBtn) offBtn.className = refreshLightBtnClass('off', isOn, card.dataset.mode);

        const statusEl = card.querySelector('.light-status-label');
        if (statusEl) {
            statusEl.className = `light-status-label metric flex items-center gap-1.5 text-xs font-semibold ${isOn ? 'text-brand' : 'text-stone-400'}`;
            const dot = statusEl.querySelector('span');
            if (dot) dot.className = `size-1.5 rounded-full ${isOn ? 'bg-brand pulse-live' : 'bg-white/20'}`;
            statusEl.childNodes[statusEl.childNodes.length - 1].textContent = ` ${isOn ? 'On' : 'Off'}`;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Per-card initialization                                             */
    /* ------------------------------------------------------------------ */

    document.querySelectorAll('.control-card').forEach(card => {
        const deviceId = card.dataset.deviceId;

        /* --- Mode toggle ------------------------------------------------ */
        card.querySelectorAll('[data-mode-btn]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const mode = btn.dataset.modeBtn;
                if (card.dataset.mode === mode || card.dataset.saving === '1') return;

                setLoading(card, true);
                try {
                    await patchSettings(deviceId, { mode });
                    applyModeState(card, mode);

                    const label = mode === 'automatic' ? 'Automatic' : 'Manual';
                    toast('success', `Mode set to ${label} for ${card.querySelector('h3').textContent.trim()}`);
                } catch (e) {
                    toast('error', 'Could not save mode. Try again.');
                    console.error(e);
                } finally {
                    setLoading(card, false);
                }
            });
        });

        /* --- Light on/off ---------------------------------------------- */
        card.querySelectorAll('[data-light-btn]').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (card.dataset.mode !== 'manual' || card.dataset.saving === '1') return;

                const on = btn.dataset.lightBtn === 'on';
                setLoading(card, true);
                try {
                    await patchSettings(deviceId, { manual_on: on });
                    applyLightState(card, on);

                    toast('success', `Light turned ${on ? 'on' : 'off'}`);
                } catch (e) {
                    toast('error', 'Could not change light state. Try again.');
                    console.error(e);
                } finally {
                    setLoading(card, false);
                }
            });
        });

        /* --- Lux slider -------------------------------------------------- */
        const luxSlider = card.querySelector('.lux-slider');
        const luxLabel  = card.querySelector('.lux-label');
        const luxContext = card.querySelector('.lux-context');
        if (luxSlider && luxLabel) {
            // Set initial context label
            if (luxContext) luxContext.textContent = getLuxContext(parseInt(luxSlider.value));

            luxSlider.addEventListener('input', () => {
                luxLabel.textContent = `${luxSlider.value} lx`;
                if (luxContext) luxContext.textContent = getLuxContext(parseInt(luxSlider.value));
            });

            card.querySelector('.save-lux-btn')?.addEventListener('click', async () => {
                setLoading(card, true);
                try {
                    await patchSettings(deviceId, { lux_threshold: parseInt(luxSlider.value) });
                    card.dataset.luxThreshold = luxSlider.value;
                    toast('success', `Threshold saved: ${luxSlider.value} lx`);
                } catch (e) {
                    toast('error', 'Could not save threshold. Try again.');
                    console.error(e);
                } finally {
                    setLoading(card, false);
                }
            });
        }
    });

    /* ------------------------------------------------------------------ */
    /*  Live polling — refresh readings every 15 s                         */
    /* ------------------------------------------------------------------ */

    async function refreshStatus() {
        try {
            const res  = await fetch('/dashboard/controls/status', {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }
            });
            if (!res.ok) return;
            const data = await res.json();

            document.querySelectorAll('.control-card').forEach(card => {
                const snap = data[card.dataset.deviceId];
                if (!snap) return;

                /* Online pill */
                const pill = card.querySelector('.online-pill');
                if (pill) {
                    if (snap.online) {
                        pill.className = 'online-pill metric flex shrink-0 items-center gap-1 rounded-md bg-brand/15 px-2 py-0.5 text-[10px] font-bold text-brand';
                        pill.innerHTML = '<span class="size-1.5 rounded-full bg-brand pulse-live"></span>Online';
                    } else {
                        pill.className = 'online-pill metric flex shrink-0 items-center gap-1 rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-semibold text-stone-400';
                        pill.innerHTML = '<span class="size-1.5 rounded-full bg-stone-500"></span>Offline';
                    }
                }

                /* Sync mode / manual state when not saving */
                if (card.dataset.saving !== '1') {
                    if (snap.mode && card.dataset.mode !== snap.mode) {
                        applyModeState(card, snap.mode);
                    }
                    const snapManual = snap.manual_on ? '1' : '0';
                    if (card.dataset.manualOn !== snapManual) {
                        applyLightState(card, Boolean(snap.manual_on));
                    }
                }

                /* Readings cells */
                const fmtMap = {
                    lux:      snap.lux     != null ? `${snap.lux} lx`   : '—',
                    presence: snap.presence != null ? (snap.presence ? 'Yes' : 'No') : '—',
                    lights:   snap.lights_on != null ? (snap.lights_on ? 'On' : 'Off') : '—',
                    power:    snap.power   != null ? `${snap.power} W` : '—',
                };
                Object.entries(fmtMap).forEach(([k, v]) => {
                    const el = card.querySelector(`[data-cell="${k}"]`);
                    if (el) {
                        el.textContent = v;
                        if (k === 'lights') el.className = `metric text-xs font-semibold ${snap.lights_on ? 'text-brand' : 'text-white'}`;
                    }
                });

                /* Last updated */
                const lu = card.querySelector('.last-updated');
                if (lu && snap.recorded_at) lu.textContent = `Updated ${snap.recorded_at}`;
            });
        } catch (_) { /* silent */ }
    }

    // Initial poll + recurring every 15 s
    refreshStatus();
    setInterval(refreshStatus, 15_000);

    /* ------------------------------------------------------------------ */
    /*  Button class helper                                                 */
    /* ------------------------------------------------------------------ */

    function refreshLightBtnClass(which, isOn, mode) {
        const disabled = mode !== 'manual';
        const base     = 'light-btn btn py-1.5 text-xs';
        const dis      = disabled ? ' opacity-40 cursor-not-allowed' : '';

        if (which === 'on') {
            return `${base} ${isOn ? 'btn-primary' : 'btn-outline'}${dis}`;
        } else {
            return `${base} ${!isOn ? 'btn-dark' : 'btn-outline'}${dis}`;
        }
    }

})();
</script>
    </x-slot:scripts>

</x-layouts.dashboard>
