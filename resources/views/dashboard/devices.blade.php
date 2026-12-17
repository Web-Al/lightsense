@php
    $isAdmin = auth()->user()->isAdmin();
    $input = 'w-full rounded-lg border border-line bg-ink px-3 py-2 text-xs text-white placeholder:text-stone-500 focus:border-brand focus:outline-none [color-scheme:dark]';
    $lbl = 'mb-1.5 block text-xs font-semibold text-stone-300';
    $positionedDevices = $devices->filter(fn ($d) => $d->hasPosition());
    $primaryDevice = $positionedDevices->first() ?: $devices->first();
@endphp
<x-layouts.dashboard :map="true" title="Devices & Location" heading="System Location & Devices"
    sub="Map view of our system location and registered lighting nodes">

    <x-slot:actions>
        @if ($isAdmin)
            <button type="button" onclick="document.getElementById('modal-add-device').showModal()" class="btn btn-brass !py-1.5 !px-3 text-xs">
                + Add Light Node
            </button>
        @endif
    </x-slot:actions>

    {{-- Main Side-by-Side: Map on the left, Location on the side --}}
    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-12 items-start">

        {{-- Left: THE MAP --}}
        <section class="min-w-0 lg:col-span-7 xl:col-span-8 flex flex-col rounded-xl border border-line bg-panel-2 overflow-hidden shadow-xs">
            {{-- Map Toolbar --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-ink px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <svg class="size-4 shrink-0 text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2a8 8 0 00-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 00-8-8zM12 10a2 2 0 100-4 2 2 0 000 4z"/>
                    </svg>
                    <span class="text-xs font-bold text-white">System Location Map</span>
                    <span class="metric rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-bold text-stone-300">
                        {{ $positionedDevices->count() }} pinned
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btn-recenter-map" class="btn btn-outline !py-1 !px-2.5 text-xs">
                        Recenter
                    </button>
                </div>
            </div>

            {{-- The Main Map Container --}}
            <div id="system-main-map" class="h-[320px] sm:h-[420px] lg:h-[520px] w-full isolate bg-ink/40"></div>

            {{-- Map status footer --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-panel-2 px-3 py-2 text-[11px] text-stone-600">
                <div class="flex items-center gap-2">
                    <span class="size-1.5 rounded-full bg-live pulse-live"></span>
                    <span>Interactive map: click a marker or a device on the side to inspect location</span>
                </div>
                @if ($primaryDevice && $primaryDevice->hasPosition())
                    <a href="{{ $primaryDevice->map_url }}" target="_blank" rel="noopener" class="font-semibold text-brass hover:underline">
                        Open in OpenStreetMap &rarr;
                    </a>
                @endif
            </div>
        </section>

        {{-- Right: LOCATION & DEVICES ON THE SIDE --}}
        <aside class="min-w-0 lg:col-span-5 xl:col-span-4 space-y-4">

            {{-- System Location Summary --}}
            <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="eyebrow text-[10px] uppercase tracking-wider text-brand">System Location</span>
                        <h2 class="mt-1 text-sm font-bold text-white">
                            {{ $primaryDevice ? $primaryDevice->location : 'No Location Set' }}
                        </h2>
                        @if ($primaryDevice && $primaryDevice->area)
                            <p class="text-xs text-stone-400">{{ $primaryDevice->area }}</p>
                        @endif
                    </div>
                    @if ($primaryDevice && $primaryDevice->hasPosition())
                        <span class="metric flex items-center gap-1.5 rounded-md bg-brand/15 px-2 py-0.5 text-[10px] font-bold text-brand">
                            <span class="size-1.5 rounded-full bg-brand pulse-live"></span> GPS Active
                        </span>
                    @else
                        <span class="rounded-md bg-white/10 px-2 py-0.5 text-[10px] text-stone-400">
                            No GPS Coordinates
                        </span>
                    @endif
                </div>

                @if ($primaryDevice && $primaryDevice->hasPosition())
                    <div class="mt-4 grid grid-cols-2 gap-2.5 border-t border-line/60 pt-3">
                        <div class="rounded-lg border border-line/50 bg-ink/60 p-2.5">
                            <span class="metric block text-[9px] uppercase tracking-wider text-stone-400">Latitude</span>
                            <span class="metric text-xs font-semibold text-white">{{ number_format($primaryDevice->latitude, 6) }}</span>
                        </div>
                        <div class="rounded-lg border border-line/50 bg-ink/60 p-2.5">
                            <span class="metric block text-[9px] uppercase tracking-wider text-stone-400">Longitude</span>
                            <span class="metric text-xs font-semibold text-white">{{ number_format($primaryDevice->longitude, 6) }}</span>
                        </div>
                    </div>
                @else
                    <p class="mt-3 text-xs text-stone-400">
                        Coordinates haven't been pinned yet. Click "Edit Location" on a device below to place it on the map.
                    </p>
                @endif
            </div>

            {{-- Devices / Lighting Nodes List on the Side --}}
            <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 pb-3 mb-3">
                    <h3 class="text-sm font-bold text-white">
                        Lighting Nodes ({{ $devices->count() }})
                    </h3>
                    <span class="text-xs text-stone-400">Click to locate on map</span>
                </div>

                <div class="space-y-2.5 max-h-[420px] overflow-y-auto pr-1">
                    @forelse ($devices as $device)
                        @php $r = $device->latestReading; @endphp
                        <article class="device-card rounded-lg border border-line/60 bg-ink/50 p-3.5 transition hover:border-brand/50 cursor-pointer"
                                 data-device-id="{{ $device->id }}"
                                 data-lat="{{ $device->latitude }}"
                                 data-lng="{{ $device->longitude }}"
                                 data-name="{{ $device->name }}"
                                 data-location="{{ $device->location }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 class="truncate text-xs font-bold text-white">{{ $device->location }}</h4>
                                    <p class="truncate text-[11px] text-stone-400">{{ $device->name }}@if ($device->area), {{ $device->area }}@endif</p>
                                </div>
                                @if ($device->isOnline())
                                    <span class="metric flex shrink-0 items-center gap-1 rounded-md bg-brand/15 px-2 py-0.5 text-[9px] font-bold text-brand">
                                        <span class="size-1 rounded-full bg-brand pulse-live"></span> Online
                                    </span>
                                @else
                                    <span class="shrink-0 rounded-md bg-white/10 px-2 py-0.5 text-[9px] text-stone-400">
                                        {{ $device->last_seen_at ? 'Offline' : 'No data' }}
                                    </span>
                                @endif
                            </div>

                            @if ($r)
                                <div class="mt-3 grid grid-cols-3 gap-1.5 border-t border-line/40 pt-2.5 text-center">
                                    <div class="rounded-md bg-white/5 p-1.5">
                                        <span class="metric block text-[8px] text-stone-400 uppercase">LUX</span>
                                        <span class="metric text-[11px] font-semibold text-white">{{ $r->lux }} lx</span>
                                    </div>
                                    <div class="rounded-md bg-white/5 p-1.5">
                                        <span class="metric block text-[8px] text-stone-400 uppercase">LIGHT</span>
                                        <span class="metric text-[11px] font-semibold {{ $r->lights_on ? 'text-brand' : 'text-stone-400' }}">{{ $r->lights_on ? 'On' : 'Off' }}</span>
                                    </div>
                                    <div class="rounded-md bg-white/5 p-1.5">
                                        <span class="metric block text-[8px] text-stone-400 uppercase">POWER</span>
                                        <span class="metric text-[11px] font-semibold text-white">{{ round($r->power ?? 0, 1) }} W</span>
                                    </div>
                                </div>
                            @endif

                            {{-- Actions row --}}
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-line/60 pt-2">
                                @if ($device->hasPosition())
                                    <button type="button" class="btn-locate-device btn btn-ghost !py-0.5 !px-2 !text-[10px] text-brass hover:text-stone-900">
                                        Locate on Map &rarr;
                                    </button>
                                @else
                                    <span class="text-[10px] text-stone-400 italic">No GPS set</span>
                                @endif

                                @if ($isAdmin)
                                    <div class="flex items-center gap-1">
                                        <button type="button"
                                                onclick="openEditDevice({{ json_encode($device) }})"
                                                class="rounded-xs px-1.5 py-0.5 text-[10px] font-semibold text-stone-600 hover:text-stone-900 hover:bg-stone-200">
                                            Edit
                                        </button>
                                        <button type="button"
                                            onclick="openRegenKeyModal('{{ route('devices.key', $device) }}', '{{ addslashes($device->name) }}')"
                                            class="rounded-xs px-1.5 py-0.5 text-[10px] font-semibold text-stone-600 hover:text-stone-900 hover:bg-stone-200">
                                            Key
                                        </button>
                                        <button type="button"
                                            onclick="openDeleteDeviceModal('{{ route('devices.destroy', $device) }}', '{{ addslashes($device->name) }}')"
                                            class="rounded-xs px-1.5 py-0.5 text-[10px] font-semibold text-stone-400 hover:text-ember hover:bg-stone-200">
                                            &times;
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-line/60 bg-ink/30 p-6 text-center">
                            <div class="mx-auto mb-3 flex size-10 items-center justify-center rounded-full bg-white/5 text-stone-500">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M9 18h6M12 2a7 7 0 014.9 11.9L16 15H8l-.9-1.1A7 7 0 0112 2z"/>
                                </svg>
                            </div>
                            <p class="text-xs font-semibold text-white">No nodes registered</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-stone-500">
                                Use the <strong class="text-stone-300">+ Add Light Node</strong> button above to register your first ESP32.
                            </p>
                            @if ($isAdmin)
                                <p class="mt-2 text-[10px] text-stone-500 leading-relaxed">
                                    After adding, copy the secret key → flash to your ESP32 → it will start sending readings automatically.
                                </p>
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>

        </aside>

    </div>

    {{-- MODAL: Add Light Node (Admin) --}}
    @if ($isAdmin)
        <dialog id="modal-add-device" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-1rem)] max-w-lg overflow-y-auto rounded-xl border border-line bg-panel-2 p-0 text-white shadow-2xl backdrop:bg-black/70 sm:w-[calc(100%-2rem)]">
            <div class="flex items-center justify-between border-b border-line px-5 py-4 bg-ink/40">
                <h3 class="text-sm font-bold text-white">Add New Lighting Node</h3>
                <button type="button" onclick="document.getElementById('modal-add-device').close()" class="grid size-8 place-items-center rounded-lg text-stone-400 hover:text-white hover:bg-white/10" aria-label="Close dialog">&times;</button>
            </div>
            <form method="POST" action="{{ route('devices.store') }}" class="p-5 space-y-4">
                @csrf
                <div>
                    <label for="add-name" class="{{ $lbl }}">Node Name</label>
                    <input id="add-name" name="name" value="{{ old('name') }}" placeholder="e.g. Ceiling Node 1" maxlength="60" required class="{{ $input }}">
                </div>
                <div>
                    <label for="add-location" class="{{ $lbl }}">Room / Location</label>
                    <input id="add-location" name="location" value="{{ old('location') }}" placeholder="e.g. Living room" maxlength="60" required class="{{ $input }}">
                </div>
                <div>
                    <label for="add-area" class="{{ $lbl }}">Floor or Building (optional)</label>
                    <input id="add-area" name="area" value="{{ old('area') }}" placeholder="e.g. 2nd floor, Main Building" maxlength="100" class="{{ $input }}">
                </div>

                <div>
                    <p class="{{ $lbl }}">Set Location on Map (optional)</p>
                    <x-map-picker :lat="old('latitude', $primaryDevice?->latitude)" :lng="old('longitude', $primaryDevice?->longitude)" />
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-line pt-4">
                    <button type="button" onclick="document.getElementById('modal-add-device').close()" class="btn btn-outline text-xs">Cancel</button>
                    <button type="submit" class="btn btn-primary text-xs">Add Light Node</button>
                </div>
            </form>
        </dialog>

        {{-- MODAL: Edit Device Location & Details (Admin) --}}
        <dialog id="modal-edit-device" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-1rem)] max-w-lg overflow-y-auto rounded-xl border border-line bg-panel-2 p-0 text-white shadow-2xl backdrop:bg-black/70 sm:w-[calc(100%-2rem)]">
            <div class="flex items-center justify-between border-b border-line px-5 py-4 bg-ink/40">
                <h3 class="text-sm font-bold text-white">Edit Node Location & Details</h3>
                <button type="button" onclick="document.getElementById('modal-edit-device').close()" class="grid size-8 place-items-center rounded-lg text-stone-400 hover:text-white hover:bg-white/10" aria-label="Close dialog">&times;</button>
            </div>
            <form id="form-edit-device" method="POST" action="" class="p-5 space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label for="edit-name" class="{{ $lbl }}">Node Name</label>
                    <input id="edit-name" name="name" maxlength="60" required class="{{ $input }}">
                </div>
                <div>
                    <label for="edit-location" class="{{ $lbl }}">Room / Location</label>
                    <input id="edit-location" name="location" maxlength="60" required class="{{ $input }}">
                </div>
                <div>
                    <label for="edit-area" class="{{ $lbl }}">Floor or Building (optional)</label>
                    <input id="edit-area" name="area" maxlength="100" class="{{ $input }}">
                </div>

                <div>
                    <p class="{{ $lbl }}">Pin Location on Map</p>
                    <div id="edit-map-picker-wrap">
                        <x-map-picker />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-line pt-4">
                    <button type="button" onclick="document.getElementById('modal-edit-device').close()" class="btn btn-outline text-xs">Cancel</button>
                    <button type="submit" class="btn btn-primary text-xs">Save Changes</button>
                </div>
            </form>
        </dialog>

        {{-- MODAL: Confirm Delete Device --}}
        <dialog id="modal-confirm-delete-device"
            class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border border-line bg-panel-2 p-0 text-white shadow-2xl backdrop:bg-black/70">
            <div class="p-5">
                <div class="flex items-center gap-3 mb-4">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ember/15 text-ember">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-white">Delete lighting node?</h3>
                        <p class="text-xs text-stone-400 mt-0.5">This will also permanently delete all sensor readings.</p>
                    </div>
                </div>
                <p class="text-xs text-stone-300 mb-5">Node: <span id="confirm-delete-device-name" class="font-semibold text-white"></span></p>
                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" onclick="document.getElementById('modal-confirm-delete-device').close()" class="btn btn-outline text-xs">Cancel</button>
                    <form id="form-confirm-delete-device" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn !bg-ember !border-ember text-white text-xs hover:opacity-90">Delete node</button>
                    </form>
                </div>
            </div>
        </dialog>

        {{-- MODAL: Confirm Regenerate Key --}}
        <dialog id="modal-confirm-regen-key"
            class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border border-line bg-panel-2 p-0 text-white shadow-2xl backdrop:bg-black/70">
            <div class="p-5">
                <div class="flex items-center gap-3 mb-4">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand/15 text-brand">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 11-7.778 7.778 5.5 5.5 0 017.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-white">Regenerate API key?</h3>
                        <p class="text-xs text-stone-400 mt-0.5">The current key will stop working immediately. You'll need to update the ESP32 firmware with the new key.</p>
                    </div>
                </div>
                <p class="text-xs text-stone-300 mb-5">Node: <span id="confirm-regen-key-name" class="font-semibold text-white"></span></p>
                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" onclick="document.getElementById('modal-confirm-regen-key').close()" class="btn btn-outline text-xs">Cancel</button>
                    <form id="form-confirm-regen-key" method="POST" action="">
                        @csrf
                        <button type="submit" class="btn btn-primary text-xs">Regenerate key</button>
                    </form>
                </div>
            </div>
        </dialog>
    @endif

    <x-slot:scripts>
    <script>
    (function () {
        'use strict';

        const rawDevices = @json($devices);
        const mapEl = document.getElementById('system-main-map');
        if (!mapEl || typeof L === 'undefined') return;

        const TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        const ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

        // Find initial center
        const positioned = rawDevices.filter(d => d.latitude !== null && d.longitude !== null);
        const initialCenter = positioned.length > 0
            ? [parseFloat(positioned[0].latitude), parseFloat(positioned[0].longitude)]
            : [13.9799487, 121.1642310]; // Default location

        const map = L.map(mapEl, { scrollWheelZoom: false }).setView(initialCenter, positioned.length > 0 ? 16 : 14);
        L.tileLayer(TILES, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(map);

        const markers = {};
        const group = L.featureGroup();

        // Custom icon generator
        function createPinIcon(isOnline) {
            return L.divIcon({
                className: 'custom-map-pin',
                html: `
                    <div style="position:relative; width:28px; height:28px; display:flex; align-items:center; justify-content:center;">
                        <span style="position:absolute; width:24px; height:24px; border-radius:50%; background:#9A6A1F; border:2px solid #ffffff; box-shadow:0 2px 6px rgba(0,0,0,0.35);"></span>
                        <span style="position:relative; width:8px; height:8px; border-radius:50%; background:${isOnline ? '#C2410C' : '#ffffff'};"></span>
                    </div>
                `,
                iconSize: [28, 28],
                iconAnchor: [14, 14],
                popupAnchor: [0, -14],
            });
        }

        positioned.forEach(d => {
            const lat = parseFloat(d.latitude);
            const lng = parseFloat(d.longitude);
            const isOnline = d.last_seen_at && (new Date() - new Date(d.last_seen_at) < 120000);

            const popupContent = `
                <div style="font-family: inherit; font-size: 11px; line-height: 1.4; color: #1c1917; min-width: 140px;">
                    <div style="font-weight: 700; font-size: 12px; margin-bottom: 2px;">${d.location}</div>
                    <div style="color: #78716c; margin-bottom: 6px;">${d.name}${d.area ? ', ' + d.area : ''}</div>
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px;">
                        <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: ${isOnline ? '#C2410C' : '#a8a29e'};"></span>
                        <span style="font-weight: 600; color: ${isOnline ? '#C2410C' : '#78716c'};">${isOnline ? 'Online' : 'Offline'}</span>
                    </div>
                    <div style="font-family: monospace; font-size: 10px; color: #57534e;">
                        ${lat.toFixed(5)}, ${lng.toFixed(5)}
                    </div>
                </div>
            `;

            const marker = L.marker([lat, lng], { icon: createPinIcon(isOnline) })
                .addTo(map)
                .bindPopup(popupContent);

            markers[d.id] = marker;
            group.addLayer(marker);
        });

        if (positioned.length > 1) {
            map.fitBounds(group.getBounds().pad(0.2));
        }

        // Recenter button
        document.getElementById('btn-recenter-map')?.addEventListener('click', () => {
            if (positioned.length > 1) {
                map.fitBounds(group.getBounds().pad(0.2));
            } else {
                map.setView(initialCenter, 16);
            }
        });

        // "Locate on Map" buttons on the side
        document.querySelectorAll('.btn-locate-device').forEach(btn => {
            btn.addEventListener('click', () => {
                const card = btn.closest('.device-card');
                const id = card.dataset.deviceId;
                const lat = parseFloat(card.dataset.lat);
                const lng = parseFloat(card.dataset.lng);

                if (!isNaN(lat) && !isNaN(lng)) {
                    map.flyTo([lat, lng], 17, { duration: 1.2 });
                    if (markers[id]) {
                        setTimeout(() => markers[id].openPopup(), 1200);
                    }
                }
            });
        });

        // Invalidate map size on dialog opens so modal pickers render properly
        ['modal-add-device', 'modal-edit-device'].forEach(id => {
            const dlg = document.getElementById(id);
            if (dlg) {
                dlg.addEventListener('toggle', () => {
                    setTimeout(() => {
                        window.dispatchEvent(new Event('resize'));
                    }, 50);
                });
            }
        });

        // Global function to open edit modal
        window.openEditDevice = function (device) {
            const modal = document.getElementById('modal-edit-device');
            const form = document.getElementById('form-edit-device');
            if (!modal || !form) return;

            form.action = `/dashboard/devices/${device.id}`;
            document.getElementById('edit-name').value = device.name || '';
            document.getElementById('edit-location').value = device.location || '';
            document.getElementById('edit-area').value = device.area || '';

            const latInput = form.querySelector('input[name="latitude"]');
            const lngInput = form.querySelector('input[name="longitude"]');
            if (latInput) latInput.value = device.latitude || '';
            if (lngInput) lngInput.value = device.longitude || '';

            modal.showModal();

            // Notify map inside picker to resize
            setTimeout(() => {
                const pickerBox = modal.querySelector('.js-map-picker');
                if (pickerBox && pickerBox._map) {
                    pickerBox._map.invalidateSize();
                    if (device.latitude && device.longitude) {
                        pickerBox._map.setView([+device.latitude, +device.longitude], 17);
                    }
                }
            }, 100);
        };

        window.openDeleteDeviceModal = function (action, name) {
            document.getElementById('confirm-delete-device-name').textContent = name;
            document.getElementById('form-confirm-delete-device').action = action;
            document.getElementById('modal-confirm-delete-device').showModal();
        };

        window.openRegenKeyModal = function (action, name) {
            document.getElementById('confirm-regen-key-name').textContent = name;
            document.getElementById('form-confirm-regen-key').action = action;
            document.getElementById('modal-confirm-regen-key').showModal();
        };
    })();
    </script>
    </x-slot:scripts>
</x-layouts.dashboard>
