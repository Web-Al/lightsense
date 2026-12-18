@php
    $isStaff = auth()->user()?->isStaff() ?? false;
    $dots = ['lights' => 'bg-brand', 'schedule' => 'bg-white/50', 'system' => 'bg-white/25'];
    $filters = ['all' => 'All', 'lights' => 'Lights', 'schedule' => 'Schedules'];
    $activityDays = collect($events)->groupBy(0);
    if ($canViewSystem ?? $isStaff) {
        $filters['system'] = 'System';
    }
@endphp
<x-layouts.dashboard title="Activity" heading="Activity" :sub="$sub">

    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            <span id="esp32-status-pill"
                  class="metric inline-flex items-center gap-1.5 rounded-md border border-line bg-panel-2 px-2.5 py-1 text-[10px] font-bold text-stone-400">
                <span data-esp32-dot class="size-1.5 rounded-full bg-stone-500"></span>
                <span data-esp32-label>ESP32 Connecting…</span>
            </span>
            <a href="{{ route('dashboard.activity.export', request()->only('from', 'to')) }}"
               class="btn btn-outline !py-1.5 !px-3 text-xs flex items-center gap-1.5"
               title="Download activity log as CSV">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                </svg>
                Export CSV
            </a>
            @if ($isStaff)
                <a href="{{ route('dashboard.controls') }}" class="btn btn-primary !py-1.5 !px-3 text-xs flex items-center gap-1.5">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 6h16M8 6a2 2 0 100-4 2 2 0 000 4zM4 12h16M16 12a2 2 0 100-4 2 2 0 000 4zM4 18h16M12 18a2 2 0 100-4 2 2 0 000 4z"/>
                    </svg>
                    Control Panel &rarr;
                </a>
            @endif
        </div>
    </x-slot:actions>

    {{-- Connected Lights & Live System Status --}}
    <section data-esp32-poll class="mt-4 min-w-0 rounded-xl border border-line bg-panel-2 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 pb-3 mb-3">
            <div class="flex items-center gap-2">
                <span class="size-2 shrink-0 rounded-full bg-live pulse-live"></span>
                <h2 class="text-xs font-bold text-white">Connected System &amp; Live Telemetry</h2>
            </div>
            @if ($isStaff)
                <a href="{{ route('dashboard.controls') }}" class="shrink-0 text-xs font-semibold text-brand hover:underline">
                    Manage on Control Panel &rarr;
                </a>
            @else
                <span class="metric text-[10px] text-stone-400">Read-only view</span>
            @endif
        </div>

        {{-- Live ESP32 Master WebSocket summary --}}
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line/60 bg-ink/70 px-3.5 py-2.5 text-xs">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <span class="font-bold text-white">ESP32 Master</span>
                <span class="metric text-stone-300">Mode: <span id="act-esp-mode" class="font-semibold text-brand">—</span></span>
                <span class="metric text-stone-300">Bulbs: <span id="act-esp-bulbs" class="font-semibold text-white">—</span></span>
                <span class="metric text-stone-300">Lux: <span id="act-esp-lux" class="font-semibold text-white">—</span></span>
                <span class="metric text-stone-300">Motion: <span id="act-esp-motion" class="font-semibold text-white">—</span></span>
            </div>
            <span id="act-esp-node2" class="metric rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-bold text-stone-400">Node 2: —</span>
        </div>

        @if (isset($devices) && $devices->isNotEmpty())
            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($devices as $d)
                    @php
                        $r = $d->latestReading;
                        $isLightOn = $r ? (bool)$r->lights_on : (bool)$d->manual_on;
                    @endphp
                    <div class="flex min-w-0 items-center justify-between gap-2 rounded-lg border border-line/50 bg-ink/50 px-3.5 py-2.5">
                        <div class="min-w-0 pr-2">
                            <div class="flex items-center gap-2">
                                <span class="size-2 rounded-full {{ $isLightOn ? 'bg-brand pulse-live' : 'bg-white/20' }}"></span>
                                <h3 class="truncate text-xs font-bold text-white">{{ $d->location }}</h3>
                            </div>
                            <p class="truncate text-[11px] text-stone-400 mt-0.5">
                                {{ ucfirst($d->mode) }} mode &middot; {{ $r ? $r->lux . ' lx' : 'No data' }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <span class="metric rounded-md px-2 py-0.5 text-[10px] font-bold {{ $isLightOn ? 'bg-brand/15 text-brand border border-brand/30' : 'bg-white/10 text-stone-400' }}">
                                {{ $isLightOn ? 'ON' : 'OFF' }}
                            </span>
                            @if ($isStaff)
                                <a href="{{ route('dashboard.controls') }}" class="btn btn-outline !py-0.5 !px-2 !text-[10px]" title="Control this light">
                                    Control
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Search & Date range filter --}}
    <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
        <div class="relative w-full sm:max-w-xs">
            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 size-3.5 text-stone-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
            </svg>
            <input type="text" id="activity-search" placeholder="Search events…"
                   class="w-full rounded-lg border border-line bg-panel-2 pl-8 pr-3 py-1.5 text-xs text-white placeholder:text-stone-500 focus:border-brand focus:outline-none">
        </div>

        <form method="GET" action="{{ route('dashboard.activity') }}" class="flex flex-wrap items-center gap-2">
            <label for="filter-from" class="text-[11px] font-semibold text-stone-400">From</label>
            <input type="date" id="filter-from" name="from" value="{{ $fromDate ?? '' }}"
                   class="rounded-lg border border-line bg-panel-2 px-2.5 py-1.5 text-xs text-white focus:border-brand focus:outline-none [color-scheme:dark]">

            <label for="filter-to" class="text-[11px] font-semibold text-stone-400">To</label>
            <input type="date" id="filter-to" name="to" value="{{ $toDate ?? '' }}"
                   class="rounded-lg border border-line bg-panel-2 px-2.5 py-1.5 text-xs text-white focus:border-brand focus:outline-none [color-scheme:dark]">

            <button type="submit" class="btn btn-primary !py-1.5 !px-3 text-xs">Apply</button>

            @if (!empty($fromDate) || !empty($toDate))
                <a href="{{ route('dashboard.activity') }}" class="btn btn-outline !py-1.5 !px-2.5 text-xs">Clear</a>
            @endif
        </form>
    </div>

    {{-- Filter bar & Day Toggle Controls --}}
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter activity">
            @foreach ($filters as $key => $label)
                <button type="button" data-filter="{{ $key }}"
                    class="min-h-9 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $key === 'all' ? 'border-brand bg-brand text-black font-bold' : 'border-line text-stone-300 hover:text-white bg-panel-2' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($activityDays->isNotEmpty())
            <div class="flex items-center gap-2">
                <button type="button" id="btn-toggle-all-days" class="btn btn-outline !py-1 !px-2.5 !text-xs">
                    {{ $activityDays->count() === 1 ? 'Collapse all days' : 'Expand all days' }}
                </button>
            </div>
        @endif
    </div>

    {{-- Activity list grouped by passing days using clean dropdown buttons --}}
    @if ($activityDays->isEmpty())
        <section class="mt-4 rounded-xl border border-line bg-panel-2 p-6 text-center">
            <p class="text-xs text-stone-300">No activity recorded yet.</p>
            <p class="mt-1 text-xs text-stone-400">Activities will automatically appear as schedules run, light controls change, or sensor readings arrive.</p>
        </section>
    @else
        <div class="mt-4 space-y-3" id="activity-days-container">
            @foreach ($activityDays as $day => $items)
                @php
                    $isToday = strtolower($day) === 'today' || $loop->first;
                @endphp
                <details data-day class="group rounded-xl border border-line bg-panel-2 transition overflow-hidden shadow-xs" @if ($isToday) open @endif>
                    <summary class="flex cursor-pointer items-center justify-between px-4 py-3 bg-panel-2 hover:bg-white/5 transition select-none list-none [&::-webkit-details-marker]:hidden">
                        <div class="flex items-center gap-3">
                            <span class="grid size-6 place-items-center rounded-md bg-ink border border-line text-stone-400 transition-transform duration-200 group-open:rotate-180">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path d="M19 9l-7 7-7-7" />
                                </svg>
                            </span>
                            <h2 class="text-xs font-bold text-white">{{ $day }}</h2>
                            @if ($isToday)
                                <span class="rounded-md bg-brand/15 border border-brand/30 px-2 py-0.5 text-[10px] font-bold text-brand flex items-center gap-1">
                                    <span class="size-1.5 rounded-full bg-brand pulse-live"></span> Latest
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="metric text-xs text-stone-400 rounded-md bg-white/10 px-2.5 py-1" data-day-count="{{ count($items) }}">
                                {{ count($items) }} {{ Str::plural('event', count($items)) }}
                            </span>
                        </div>
                    </summary>
                    <div class="border-t border-line/60 px-4 py-2 bg-ink/40">
                        <ul class="divide-y divide-line/40">
                            @foreach ($items as $item)
                                @php
                                    $type = $item[1];
                                    $text = $item[2];
                                    $time = $item[3];
                                    $dev = $item[4] ?? null;
                                @endphp
                                <li data-type="{{ $type }}" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 py-3 text-xs sm:flex-nowrap">
                                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                        <span class="size-2 shrink-0 rounded-full {{ $dots[$type] ?? 'bg-stone-400' }}"></span>
                                        <span class="min-w-0 break-words [overflow-wrap:anywhere] text-white font-medium">{{ $text }}</span>

                                        @if ($type === 'lights' && $isStaff)
                                            <a href="{{ route('dashboard.controls') }}" class="shrink-0 rounded-md bg-brand/15 border border-brand/25 px-2 py-0.5 text-[10px] font-bold text-brand hover:bg-brand hover:text-black transition" title="Go to Control Panel">
                                                Control &rarr;
                                            </a>
                                        @endif
                                    </div>
                                    <span class="metric ml-5 shrink-0 text-xs text-stone-400 sm:ml-0">{{ $time }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </details>
            @endforeach
        </div>
    @endif

    <x-slot:scripts>
    <script>
        // Combined type + keyword filter
        const filterBtns = document.querySelectorAll('[data-filter]');
        const searchInput = document.getElementById('activity-search');
        const activityContainer = document.getElementById('activity-days-container');
        let activeType = 'all';

        function applyFilters() {
            if (!activityContainer) return;
            const q = (searchInput?.value || '').trim().toLowerCase();

            document.querySelectorAll('#activity-days-container details[data-day]').forEach(dayElem => {
                const items = dayElem.querySelectorAll('li[data-type]');
                let visibleCount = 0;

                items.forEach(li => {
                    const typeMatch = activeType === 'all' || li.getAttribute('data-type') === activeType;
                    const textMatch = !q || li.textContent.toLowerCase().includes(q);
                    const show = typeMatch && textMatch;
                    li.style.display = show ? '' : 'none';
                    if (show) visibleCount++;
                });

                dayElem.style.display = visibleCount > 0 ? '' : 'none';

                const badge = dayElem.querySelector('[data-day-count]');
                if (badge) {
                    badge.textContent = visibleCount + (visibleCount === 1 ? ' event' : ' events');
                }
            });
        }

        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                activeType = btn.getAttribute('data-filter');

                filterBtns.forEach(b => {
                    b.className = 'min-h-9 rounded-lg border px-3 py-1.5 text-xs font-semibold transition border-line text-stone-300 hover:text-white bg-panel-2';
                });
                btn.className = 'min-h-9 rounded-lg border px-3 py-1.5 text-xs font-semibold transition border-brand bg-brand text-black font-bold';

                applyFilters();
            });
        });

        // Expand / Collapse all days toggle
        const toggleAllBtn = document.getElementById('btn-toggle-all-days');
        if (toggleAllBtn) {
            const dayDetails = Array.from(document.querySelectorAll('#activity-days-container details[data-day]'));
            const updateToggleButton = () => {
                const allOpen = dayDetails.length > 0 && dayDetails.every(day => day.open);
                toggleAllBtn.textContent = allOpen ? 'Collapse all days' : 'Expand all days';
            };

            dayDetails.forEach(day => day.addEventListener('toggle', updateToggleButton));
            toggleAllBtn.addEventListener('click', () => {
                const shouldOpen = dayDetails.some(day => !day.open);
                dayDetails.forEach(day => {
                    day.open = shouldOpen;
                });
                updateToggleButton();
            });
            updateToggleButton();
        }

        // Keyword search filter
        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        // Live ESP32 WebSocket status binding
        document.addEventListener('DOMContentLoaded', () => {
            const api = window.LightSenseESP32;
            if (!api) return;
            api.onStatus((d) => {
                const modeEl = document.getElementById('act-esp-mode');
                const bulbsEl = document.getElementById('act-esp-bulbs');
                const luxEl = document.getElementById('act-esp-lux');
                const motionEl = document.getElementById('act-esp-motion');
                const node2El = document.getElementById('act-esp-node2');

                const modeLabel = d.modeName || (api.MODE_LABELS[d.mode] ?? `Mode ${d.mode}`);
                if (modeEl) modeEl.textContent = d.emergency ? `${modeLabel} (EMERGENCY)` : modeLabel;
                if (bulbsEl) bulbsEl.textContent = `B1 ${d.b1}% · B2 ${d.b2}%`;
                if (luxEl) luxEl.textContent = `${Number(d.lux).toFixed(1)} lx`;
                if (motionEl) motionEl.textContent = d.motion ? 'Detected' : 'Clear';
                if (node2El) {
                    node2El.textContent = `Node 2: ${d.node2Online ? 'Online' : 'Offline'}`;
                    node2El.className = 'metric rounded-md px-2 py-0.5 text-[10px] font-bold ' +
                        (d.node2Online ? 'bg-brand/15 text-brand' : 'bg-white/10 text-stone-400');
                }
            });
        });
    </script>
    </x-slot:scripts>
</x-layouts.dashboard>
