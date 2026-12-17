@php
    $canEdit = auth()->user()->isStaff();
    $color = fn ($s) => $s->enabled ? ($s->device_id ? '#b86e00' : '#f5a524') : '#525252';
    $textColor = fn ($s) => ($s->enabled && ! $s->device_id) ? '#000000' : '#ffffff';
    $fcDays = fn (array $days) => array_values(array_unique(array_map(fn ($d) => $d % 7, $days))); // FullCalendar: 0 = Sunday

    // Every schedule becomes a repeating block on the calendar
    $events = [];
    foreach ($schedules as $s) {
        $days = $s->day_numbers;
        $start = substr($s->start_time, 0, 5);
        $end = $s->end_time ? substr($s->end_time, 0, 5) : null;
        $label = ($s->device ? "[{$s->device->location}] " : '') . $s->name;
        $base = [
            'id' => (string) $s->id,
            'title' => $label,
            'backgroundColor' => $color($s),
            'borderColor' => $color($s),
            'textColor' => $textColor($s),
            'classNames' => $s->enabled ? [] : ['sched-off'],
            'extendedProps' => [
                'scheduleId' => $s->id,
                'deviceId' => $s->device_id,
                'deviceName' => $s->device ? "{$s->device->location} - {$s->device->name}" : 'All lights (global)',
                'enabled' => $s->enabled,
                'isOvernight' => $s->is_overnight,
            ],
        ];

        if ($end === null || $end > $start) {
            $events[] = $base + [
                'daysOfWeek' => $fcDays($days),
                'startTime' => $start,
                'endTime' => $end ?? '24:00:00',
            ];
        } else {
            // Crosses midnight: evening portion on day N
            $events[] = $base + [
                'title' => $label . ' (Evening)',
                'daysOfWeek' => $fcDays($days),
                'startTime' => $start,
                'endTime' => '24:00:00',
            ];
            // Morning portion on day N+1
            // ISO weekday $d (1..7): next day is (($d % 7) + 1). FullCalendar day: nextIso % 7.
            $nextFcDays = array_values(array_unique(array_map(fn ($d) => (($d % 7) + 1) % 7, $days)));
            $events[] = $base + [
                'title' => $label . ' (Morning)',
                'daysOfWeek' => $nextFcDays,
                'startTime' => '00:00:00',
                'endTime' => $end . ':00',
            ];
        }
    }

    // Details used by the edit window
    $details = $schedules->mapWithKeys(fn ($s) => [$s->id => [
        'id' => $s->id,
        'device_id' => $s->device_id ?? '',
        'device_name' => $s->device ? "{$s->device->location} - {$s->device->name}" : 'All lights (global)',
        'name' => $s->name,
        'days' => $s->day_numbers,
        'start' => substr($s->start_time, 0, 5),
        'end' => $s->end_time ? substr($s->end_time, 0, 5) : '',
        'enabled' => $s->enabled,
        'is_overnight' => $s->is_overnight,
    ]]);

    $input = 'w-full rounded-lg border border-line bg-ink px-3 py-2 text-sm text-white placeholder:text-stone-500 focus:border-brand focus:outline-none [color-scheme:dark]';
    $lbl = 'mb-1.5 block text-xs font-semibold text-stone-300';
@endphp
<x-layouts.dashboard :calendar="true" title="Schedules" heading="Schedules" sub="Choose when the lights are allowed to turn on">

    {{-- Filter toolbar & Action buttons --}}
    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 flex-wrap items-center gap-2">
            <label for="device-filter" class="text-xs font-semibold text-stone-300">Filter by light:</label>
            <form method="GET" action="{{ route('dashboard.schedules') }}" class="w-full min-w-0 sm:w-auto">
                <select id="device-filter" name="device" onchange="this.form.submit()"
                    class="metric w-full max-w-full rounded-lg border border-line bg-panel-2 px-3 py-1.5 text-xs text-white focus:border-brand focus:outline-none sm:w-auto">
                    <option value="">All lights &amp; global schedules ({{ $schedules->count() }})</option>
                    @foreach ($devices as $d)
                        <option value="{{ $d->id }}" @selected((string) $selectedDeviceId === (string) $d->id)>{{ $d->location }} - {{ $d->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($canEdit)
            <div class="flex items-center gap-2">
                <button type="button" id="add-btn" class="btn btn-primary !py-1.5 !text-xs">
                    <svg class="mr-1.5 size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Add schedule
                </button>
            </div>
        @endif
    </div>

    <p class="mt-2 text-xs leading-relaxed text-stone-400">
        @if ($canEdit)
            Click or drag across a time slot to create a schedule. Click any block to view or edit details.
        @else
            You have view-only access. Ask an administrator for Staff access to modify schedules.
        @endif
        Lights may turn on only inside an enabled schedule. With no enabled schedules, lights may turn on at any time.
    </p>

    {{-- FullCalendar Container --}}
    <section class="mt-4 min-w-0 overflow-hidden rounded-xl border border-line bg-panel-2 p-3 sm:p-5">
        <div id="calendar" class="min-w-0" aria-label="Weekly schedule calendar"></div>
    </section>

    {{-- List view --}}
    <section class="mt-4 min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5" id="schedules-list-section">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 pb-3">
            <h2 class="text-sm font-bold text-white">Configured schedules (<span id="schedules-count">{{ $schedules->count() }}</span>)</h2>
            <div class="flex flex-wrap items-center gap-3 text-xs text-stone-400">
                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-brand"></span> Global</span>
                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-amber-600"></span> Device-specific</span>
                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-stone-500"></span> Inactive</span>
            </div>
        </div>

        <div id="schedules-list" class="divide-y divide-line/40">
            @forelse ($schedules as $schedule)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3.5" id="sched-row-{{ $schedule->id }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="min-w-0 max-w-full break-words [overflow-wrap:anywhere] text-xs font-semibold {{ $schedule->enabled ? 'text-white' : 'text-stone-400' }}" id="sched-name-{{ $schedule->id }}">
                                {{ $schedule->name }}
                            </p>
                            @if ($schedule->device)
                                <span class="rounded-md border border-brand/30 bg-brand/15 px-2 py-0.5 text-[10px] font-semibold text-brand">
                                    {{ $schedule->device->location }}
                                </span>
                            @else
                                <span class="rounded-sm border border-stone-200 bg-stone-100 px-1.5 py-0.5 text-[9px] font-medium text-stone-600">
                                    All lights
                                </span>
                            @endif
                            @if ($schedule->is_overnight)
                                <span class="rounded-sm bg-purple-50 px-1.5 py-0.5 text-[9px] font-medium text-purple-700" title="Crosses midnight into the next morning">
                                    🌙 Overnight
                                </span>
                            @endif
                        </div>
                        <p class="metric mt-0.5 break-words [overflow-wrap:anywhere] text-[10px] text-stone-500" id="sched-summary-{{ $schedule->id }}">{{ $schedule->summary }}</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <x-schedule-switch :schedule="$schedule" />
                        <button type="button" data-edit="{{ $schedule->id }}" class="min-h-10 px-2 text-[11px] font-semibold text-brass hover:text-brass-dark">
                            {{ $canEdit ? 'Edit' : 'Details' }}
                        </button>
                    </div>
                </div>
            @empty
                <p class="py-4 text-xs text-stone-500" id="empty-schedules-msg">No schedules found. Lights may turn on at any time.</p>
            @endforelse
        </div>
    </section>

    {{-- Add / edit modal dialog --}}
    <dialog id="sched-dialog" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-1rem)] max-w-lg overflow-y-auto rounded-xl border border-line bg-panel-2 p-0 text-white shadow-2xl backdrop:bg-black/70 sm:w-[calc(100%-2rem)]">
        <div>
            <div class="flex items-center justify-between border-b border-line px-5 py-4 bg-ink/40">
                <h2 id="dlg-title" class="text-base font-bold text-white">New schedule</h2>
                <button type="button" id="dlg-close-x" class="grid size-8 place-items-center rounded-lg text-stone-400 hover:text-white hover:bg-white/10" aria-label="Close dialog">&times;</button>
            </div>

            <form id="sched-form" method="POST" action="{{ route('schedules.store') }}" class="p-5 space-y-4">
                @csrf
                <input type="hidden" name="_method" value="PATCH" id="f-method" disabled>
                <input type="hidden" name="_edit_id" value="" id="f-edit-id" disabled>

                {{-- Template presets --}}
                <div id="template-section">
                    <span class="{{ $lbl }}">Quick presets</span>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" data-tpl="office" class="rounded-md border border-line bg-ink/70 px-2.5 py-1 text-xs font-medium text-stone-300 hover:border-brand hover:text-white transition">Office (8 AM - 5 PM, Mon-Fri)</button>
                        <button type="button" data-tpl="evening" class="rounded-md border border-line bg-ink/70 px-2.5 py-1 text-xs font-medium text-stone-300 hover:border-brand hover:text-white transition">Evening (6 PM - 11 PM, Daily)</button>
                        <button type="button" data-tpl="night" class="rounded-md border border-line bg-ink/70 px-2.5 py-1 text-xs font-medium text-stone-300 hover:border-brand hover:text-white transition">Night Shift (10 PM - 5 AM, Daily)</button>
                        <button type="button" data-tpl="morning" class="rounded-md border border-line bg-ink/70 px-2.5 py-1 text-xs font-medium text-stone-300 hover:border-brand hover:text-white transition">Early (5:30 AM - 7:30 AM, Wkdays)</button>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="f-name" class="{{ $lbl }}">Schedule name</label>
                        <input id="f-name" name="name" maxlength="60" required placeholder="Evening lights" class="{{ $input }}">
                    </div>

                    <div>
                        <label for="f-device" class="{{ $lbl }}">Applies to light</label>
                        <select id="f-device" name="device_id" class="{{ $input }}">
                            <option value="">All lights (global rule)</option>
                            @foreach ($devices as $d)
                                <option value="{{ $d->id }}">{{ $d->location }} - {{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <fieldset>
                    <div class="flex items-center justify-between mb-2">
                        <legend class="{{ $lbl }}">Active days</legend>
                        <div class="flex gap-2 text-xs font-semibold text-brand">
                            <button type="button" data-preset="1,2,3,4,5,6,7" class="hover:underline">Every day</button>
                            <span class="text-stone-600">|</span>
                            <button type="button" data-preset="1,2,3,4,5" class="hover:underline">Weekdays</button>
                            <span class="text-stone-600">|</span>
                            <button type="button" data-preset="6,7" class="hover:underline">Weekends</button>
                        </div>
                    </div>
                    <div class="mt-1.5 grid grid-cols-7 gap-1.5">
                        @foreach (\App\Models\Schedule::DAY_NAMES as $number => $label)
                            <label>
                                <input type="checkbox" name="days[]" value="{{ $number }}" class="peer sr-only">
                                <span class="block cursor-pointer rounded-lg border border-line/60 bg-ink/70 py-2.5 text-center text-xs font-semibold text-stone-300 transition hover:bg-white/5 hover:text-white peer-checked:border-brand peer-checked:bg-brand peer-checked:text-black peer-checked:font-bold peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-brand">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="f-start" class="{{ $lbl }}">Starts</label>
                        <input id="f-start" name="start_time" type="time" required class="{{ $input }}">
                    </div>
                    <div>
                        <label for="f-end" class="{{ $lbl }}">Ends (optional)</label>
                        <input id="f-end" name="end_time" type="time" class="{{ $input }}">
                    </div>
                </div>

                {{-- Overnight notice banner --}}
                <div id="overnight-banner" class="hidden items-start gap-2.5 rounded-lg border border-purple-500/30 bg-purple-950/40 p-3 text-xs text-purple-200">
                    <span class="text-base">🌙</span>
                    <div>
                        <p class="font-semibold text-purple-100">Crosses midnight into the next day</p>
                        <p class="text-[11px] text-purple-300">Lights will be allowed from the start time until the morning end time on the following day.</p>
                    </div>
                </div>

                <label class="flex items-center gap-2.5 text-xs text-stone-300 cursor-pointer">
                    <input type="checkbox" name="enabled" value="1" id="f-enabled" class="size-4 accent-brand rounded" checked>
                    <span>Enable this schedule immediately</span>
                </label>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4" id="dlg-actions">
                    <div class="flex items-center gap-2.5">
                        <button type="submit" id="save-btn" class="btn btn-primary !py-2 !px-4 text-xs">Save schedule</button>
                        <button type="button" id="dlg-cancel" class="btn btn-outline !py-2 !px-4 text-xs">Cancel</button>
                    </div>

                    {{-- Delete button inside edit mode --}}
                    <div id="dlg-delete-wrap" class="hidden">
                        <button type="button" id="delete-btn" class="btn btn-outline !border-ember/40 !text-ember hover:!bg-ember/15 !py-2 !px-4 text-xs">
                            Delete schedule
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </dialog>

    <x-slot:scripts>
    <script>
        const EVENTS = @json($events);
        const DETAILS = @json($details);
        const CAN_EDIT = @json($canEdit);
        const STORE_URL = @json(route('schedules.store'));
        const BASE = @json(url('/dashboard/schedules'));
        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

        const dlg = document.getElementById('sched-dialog');
        const form = document.getElementById('sched-form');
        const $ = id => document.getElementById(id);
        const boxes = () => form.querySelectorAll('input[name="days[]"]');
        const pad = n => String(n).padStart(2, '0');
        const hhmm = d => pad(d.getHours()) + ':' + pad(d.getMinutes());
        const isoDay = d => d.getDay() === 0 ? 7 : d.getDay();

        let currentEditId = null;

        // Check if current input start and end times represent an overnight schedule
        function checkOvernight() {
            const start = $('f-start').value;
            const end = $('f-end').value;
            const banner = $('overnight-banner');
            if (start && end && end < start) {
                banner.classList.remove('hidden');
                banner.classList.add('flex');
            } else {
                banner.classList.add('hidden');
                banner.classList.remove('flex');
            }
        }
        $('f-start').addEventListener('input', checkOvernight);
        $('f-end').addEventListener('input', checkOvernight);

        // Open Dialog
        function openDialog(mode, id, data) {
            const editing = mode === 'edit';
            currentEditId = editing ? id : null;
            $('dlg-title').textContent = !CAN_EDIT ? 'Schedule details' : (editing ? 'Edit schedule' : 'New schedule');
            form.action = editing ? BASE + '/' + id : STORE_URL;
            $('f-method').disabled = !editing;
            $('f-edit-id').disabled = !editing;
            $('f-edit-id').value = id || '';

            $('f-name').value = data.name || '';
            $('f-device').value = data.device_id || '';
            boxes().forEach(cb => cb.checked = (data.days || []).includes(+cb.value));
            $('f-start').value = data.start || '';
            $('f-end').value = data.end || '';
            $('f-enabled').checked = data.enabled !== false;

            $('dlg-delete-wrap').classList.toggle('hidden', !editing || !CAN_EDIT);
            $('template-section').classList.toggle('hidden', editing || !CAN_EDIT);

            form.querySelectorAll('input, select, button[data-preset], button[data-tpl]').forEach(el => {
                if (el.type !== 'hidden' && el.name !== '_token') el.disabled = !CAN_EDIT;
            });
            $('dlg-actions').classList.toggle('hidden', !CAN_EDIT);

            checkOvernight();

            if (!dlg.open) dlg.showModal();
            if (CAN_EDIT) $('f-name').focus();
        }

        const blank = (days, start, end, device_id = '') => ({ name: '', device_id, days, start, end, enabled: true });
        const openCreate = (days, start, end) => openDialog('create', null, blank(days, start, end));
        const openEdit = id => DETAILS[id] && openDialog('edit', id, DETAILS[id]);

        $('dlg-cancel').addEventListener('click', () => dlg.close());
        $('dlg-close-x').addEventListener('click', () => dlg.close());
        dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });

        // Day presets
        document.querySelectorAll('[data-preset]').forEach(b => b.addEventListener('click', () => {
            const set = b.dataset.preset.split(',').map(Number);
            boxes().forEach(cb => cb.checked = set.includes(+cb.value));
        }));

        // Schedule templates
        const templates = {
            office: { name: 'Office hours', days: [1, 2, 3, 4, 5], start: '08:00', end: '17:00' },
            evening: { name: 'Evening lighting', days: [1, 2, 3, 4, 5, 6, 7], start: '18:00', end: '23:00' },
            night: { name: 'Night security', days: [1, 2, 3, 4, 5, 6, 7], start: '22:00', end: '05:00' },
            morning: { name: 'Early morning', days: [1, 2, 3, 4, 5], start: '05:30', end: '07:30' },
        };
        document.querySelectorAll('[data-tpl]').forEach(btn => btn.addEventListener('click', () => {
            const t = templates[btn.dataset.tpl];
            if (t) {
                $('f-name').value = t.name;
                boxes().forEach(cb => cb.checked = t.days.includes(+cb.value));
                $('f-start').value = t.start;
                $('f-end').value = t.end;
                checkOvernight();
            }
        }));

        document.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => openEdit(+b.dataset.edit)));
        if ($('add-btn')) $('add-btn').addEventListener('click', () => openCreate([1, 2, 3, 4, 5, 6, 7], '18:00', '23:00'));

        // Initialize FullCalendar
        const isCompactCalendar = () => window.innerWidth < 768;
        let calendar = new FullCalendar.Calendar($('calendar'), {
            initialView: isCompactCalendar() ? 'listWeek' : 'timeGridWeek',
            headerToolbar: isCompactCalendar()
                ? { left: 'prev,next today', center: 'title', right: 'listWeek,timeGridDay,dayGridMonth' }
                : { left: 'today prev,next', center: 'title', right: 'timeGridWeek,timeGridDay,dayGridMonth,listWeek' },
            buttonText: { today: 'Today', week: 'Week', day: 'Day', month: 'Month', list: 'List' },
            allDaySlot: false,
            nowIndicator: true,
            slotMinTime: '00:00:00',
            slotMaxTime: '24:00:00',
            scrollTime: '06:00:00',
            slotDuration: '00:30:00',
            slotLabelInterval: '01:00',
            displayEventEnd: true,
            height: isCompactCalendar() ? 'auto' : 650,
            expandRows: true,
            windowResize: () => {
                const compact = isCompactCalendar();
                calendar.setOption('headerToolbar', compact
                    ? { left: 'prev,next today', center: 'title', right: 'listWeek,timeGridDay,dayGridMonth' }
                    : { left: 'today prev,next', center: 'title', right: 'timeGridWeek,timeGridDay,dayGridMonth,listWeek' });
                if (compact && calendar.view.type === 'timeGridWeek') calendar.changeView('listWeek');
                if (!compact && calendar.view.type === 'listWeek') calendar.changeView('timeGridWeek');
                calendar.setOption('height', compact ? 'auto' : 650);
                calendar.updateSize();
            },
            slotLabelFormat: { hour: 'numeric', meridiem: 'short' },
            eventTimeFormat: { hour: 'numeric', minute: '2-digit', meridiem: 'short' },
            selectable: CAN_EDIT,
            selectMirror: true,
            events: EVENTS,
            eventClick: info => {
                const id = info.event.extendedProps?.scheduleId || info.event.id;
                openEdit(+id);
            },
            select: info => {
                if (info.allDay) {
                    const days = [];
                    for (let t = new Date(info.start); t < info.end; t.setDate(t.getDate() + 1)) days.push(isoDay(t));
                    openCreate(days, '18:00', '23:00');
                } else {
                    const endsAtMidnight = info.end.getHours() === 0 && info.end.getMinutes() === 0;
                    openCreate([isoDay(info.start)], hhmm(info.start), endsAtMidnight ? '' : hhmm(info.end));
                }
                calendar.unselect();
            },
        });
        calendar.render();

        // AJAX Save (Create & Edit)
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const saveBtn = $('save-btn');
            saveBtn.disabled = true;
            saveBtn.textContent = 'Saving...';

            try {
                const formData = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: formData,
                });

                if (!res.ok) {
                    const json = await res.json().catch(() => ({}));
                    const msg = json.message || 'Please check your inputs and try again.';
                    window.LightSenseToast?.show({ type: 'error', message: msg });
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save schedule';
                    return;
                }

                const result = await res.json();
                window.LightSenseToast?.show({ type: 'success', message: result.message || 'Schedule saved successfully.' });
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save schedule';
                dlg.close();

                // --- Live calendar + list update (no full page reload) ---
                const s = result.schedule;
                const isEditing = !!currentEditId;
                const color = s.enabled ? (s.device_id ? '#b86e00' : '#f5a524') : '#525252';
                const textColor = (s.enabled && !s.device_id) ? '#000000' : '#ffffff';
                const devLabel = s.device ? ('[' + (s.device.location || '') + '] ') : '';
                const label = devLabel + s.name;
                const days = Array.isArray(s.days) ? s.days : (s.days?.split(',').map(Number) ?? []);
                const fcDays = [...new Set(days.map(d => d % 7))];
                const startTime = (s.start_time ?? '').substring(0, 5);
                const endTime = s.end_time ? s.end_time.substring(0, 5) : null;
                const isOvernight = !!(endTime && endTime < startTime);

                // Remove old calendar events if editing
                if (isEditing) {
                    calendar.getEvents()
                        .filter(e => String(e.extendedProps?.scheduleId || e.id) === String(currentEditId))
                        .forEach(e => e.remove());
                }

                // Build and add new calendar event(s)
                const baseEvent = {
                    id: String(s.id),
                    title: label,
                    backgroundColor: color,
                    borderColor: color,
                    textColor,
                    classNames: s.enabled ? [] : ['sched-off'],
                    extendedProps: {
                        scheduleId: s.id,
                        deviceId: s.device_id,
                        deviceName: s.device ? (s.device.location + ' - ' + s.device.name) : 'All lights (global)',
                        enabled: s.enabled,
                        isOvernight,
                    },
                };

                if (!endTime || endTime > startTime) {
                    calendar.addEvent({
                        ...baseEvent,
                        daysOfWeek: fcDays,
                        startTime: startTime + ':00',
                        endTime: endTime ? endTime + ':00' : '24:00:00',
                    });
                } else {
                    // Overnight schedule
                    calendar.addEvent({ ...baseEvent, title: label + ' (Evening)', daysOfWeek: fcDays, startTime: startTime + ':00', endTime: '24:00:00' });
                    const nextFcDays = [...new Set(days.map(d => ((d % 7) + 1) % 7))];
                    calendar.addEvent({ ...baseEvent, title: label + ' (Morning)', daysOfWeek: nextFcDays, startTime: '00:00:00', endTime: endTime + ':00' });
                }

                // Keep DETAILS map in sync for future edits
                DETAILS[s.id] = {
                    id: s.id,
                    device_id: s.device_id ?? '',
                    device_name: s.device ? (s.device.location + ' - ' + s.device.name) : 'All lights (global)',
                    name: s.name,
                    days: days,
                    start: startTime,
                    end: endTime ?? '',
                    enabled: s.enabled,
                    is_overnight: isOvernight,
                };

                // Update existing list row, or reload for brand-new schedules
                const existingRow = document.getElementById('sched-row-' + s.id);
                if (existingRow) {
                    const nameEl = document.getElementById('sched-name-' + s.id);
                    if (nameEl) {
                        nameEl.textContent = s.name;
                        nameEl.className = 'truncate text-xs font-semibold ' + (s.enabled ? 'text-white' : 'text-stone-400');
                    }
                    const summaryEl = document.getElementById('sched-summary-' + s.id);
                    if (summaryEl) {
                        const dayNames = {1:'Mon',2:'Tue',3:'Wed',4:'Thu',5:'Fri',6:'Sat',7:'Sun'};
                        const dayLabel = days.map(d => dayNames[d]).join(', ');
                        const timeLabel = startTime + (endTime ? ' to ' + endTime : ' onward');
                        summaryEl.textContent = dayLabel + ', ' + timeLabel;
                    }
                } else {
                    // New schedule: update count badge and reload to get correct Blade row
                    const countEl = document.getElementById('schedules-count');
                    if (countEl) countEl.textContent = parseInt(countEl.textContent || '0') + 1;
                    setTimeout(() => window.location.reload(), 400);
                }
            } catch (err) {
                window.LightSenseToast?.show({ type: 'error', message: 'Network error. Please try again.' });
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save schedule';
            }
        });

        // AJAX Delete
        $('delete-btn').addEventListener('click', async () => {
            if (!currentEditId) return;
            const deleteId = currentEditId;
            const scheduleName = DETAILS[deleteId]?.name || 'this schedule';
            const confirmed = await window.LightSenseConfirm.ask({
                title: 'Delete schedule?',
                message: 'This schedule will be permanently removed from the system.',
                itemLabel: 'Schedule:',
                item: scheduleName,
                confirmText: 'Delete schedule',
            });
            if (!confirmed) return;

            const btn = $('delete-btn');
            btn.disabled = true;
            btn.textContent = 'Deleting...';

            try {
                const res = await fetch(BASE + '/' + deleteId, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ _method: 'DELETE' }),
                });

                if (res.ok) {
                    window.LightSenseToast?.show({ type: 'success', message: 'Schedule deleted.' });
                    btn.disabled = false;
                    btn.textContent = 'Delete schedule';
                    delete DETAILS[deleteId];
                    dlg.close();
                    const row = $('sched-row-' + deleteId);
                    if (row) row.remove();
                    const countEl = $('schedules-count');
                    if (countEl) countEl.textContent = Math.max(0, parseInt(countEl.textContent || '0', 10) - 1);
                    calendar.getEvents().filter(e => String(e.extendedProps?.scheduleId || e.id) === String(deleteId)).forEach(e => e.remove());
                } else {
                    window.LightSenseToast?.show({ type: 'error', message: 'Failed to delete schedule.' });
                    btn.disabled = false;
                    btn.textContent = 'Delete schedule';
                }
            } catch {
                window.LightSenseToast?.show({ type: 'error', message: 'Network error. Please try again.' });
                btn.disabled = false;
                btn.textContent = 'Delete schedule';
            }
        });

        // Intercept Schedule Switch toggles for AJAX response
        document.querySelectorAll('[data-schedule-form]').forEach(f => {
            f.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = f.querySelector('button[role="switch"]');
                const schedId = f.dataset.scheduleForm;
                const track = f.querySelector('.switch-track');
                const thumb = f.querySelector('.switch-thumb');

                try {
                    const res = await fetch(f.action, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                        body: JSON.stringify({ _method: 'PATCH' }),
                    });

                    if (res.ok) {
                        const data = await res.json();
                        const on = data.enabled;
                        btn.setAttribute('aria-checked', on ? 'true' : 'false');
                        if (track) {
                            track.classList.toggle('bg-brass', on);
                            track.classList.toggle('bg-line', !on);
                        }
                        if (thumb) {
                            thumb.classList.toggle('translate-x-4', on);
                        }
                        const nameEl = $('sched-name-' + schedId);
                        if (nameEl) {
                            nameEl.classList.toggle('text-white', on);
                            nameEl.classList.toggle('text-stone-400', !on);
                        }
                        if (DETAILS[schedId]) DETAILS[schedId].enabled = on;

                        // Toggle opacity and colors on matching FullCalendar events
                        calendar.getEvents()
                            .filter(ev => String(ev.extendedProps?.scheduleId || ev.id) === String(schedId))
                            .forEach(ev => {
                                const isDevice = Boolean(ev.extendedProps?.deviceId);
                                const bg = on ? (isDevice ? '#b86e00' : '#f5a524') : '#525252';
                                const fg = (on && !isDevice) ? '#000000' : '#ffffff';
                                ev.setProp('classNames', on ? [] : ['sched-off']);
                                ev.setProp('backgroundColor', bg);
                                ev.setProp('borderColor', bg);
                                ev.setProp('textColor', fg);
                            });

                        window.LightSenseToast?.show({ type: 'success', message: data.message });
                    }
                } catch {
                    f.submit(); // Fallback to normal form submit on network error
                }
            });
        });
    </script>
    </x-slot:scripts>
</x-layouts.dashboard>
