@php
    $max = max(array_column($week, 1)) ?: 1;
@endphp
<x-layouts.dashboard title="Energy Consumption" :heading="$isOverall ? 'Overall Energy Consumption' : 'Energy: ' . $selectedDevice->location" :sub="$sub">

    <x-slot:actions>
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
    </x-slot:actions>

    {{-- Overall Energy Summary Cards --}}
    <section class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            [$isOverall ? 'Overall today' : 'Today', number_format($todayKwh, 2), 'kWh'],
            [$isOverall ? 'Overall this month' : 'This month', number_format($monthKwh, 2), 'kWh'],
            ['Daily average', number_format($avgKwh, 2), 'kWh'],
            ['Estimated cost', '₱' . number_format($monthCost, 2), 'this month'],
        ] as [$label, $value, $unit])
            <div class="rounded-xl border border-line bg-panel-2 p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">{{ $label }}</p>
                <p class="metric mt-2 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    {{ $value }} <span class="text-sm font-normal text-stone-400">{{ $unit }}</span>
                </p>
            </div>
        @endforeach
    </section>
    <p class="metric mt-2 text-xs text-stone-400">
        Cost calculated at ₱{{ number_format($rate, 2) }} per kWh.
        @if ($isOverall)
            Aggregated across all registered system lighting nodes.
        @endif
    </p>

    {{-- Daily Bar Chart + Live Telemetry --}}
    <section class="mt-4 grid gap-4 lg:grid-cols-[1.7fr_1fr]">
        {{-- Daily Energy Chart --}}
        <div class="rounded-xl border border-line bg-panel-2 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-white">
                            {{ $isOverall ? 'Overall Daily Electricity Consumption' : 'Daily Electricity Consumption' }}
                        </h2>
                        <p class="text-xs text-stone-400">Past 7 days energy use</p>
                    </div>
                    <span class="metric text-xs text-stone-400">Past 7 days</span>
                </div>

                <div class="mt-6 flex h-48 items-end gap-2 sm:gap-4" role="img" aria-label="Bar chart of kilowatt-hours used in the last 7 days">
                    @foreach ($week as [$day, $kwh])
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                            <span class="metric text-[11px] {{ $loop->last ? 'text-brand font-bold' : 'text-stone-400' }}">
                                {{ number_format($kwh, 2) }}
                            </span>
                            {{-- Past days muted, today highlighted in bright amber --}}
                            <div class="w-full rounded-t-md transition-all duration-300 {{ $loop->last ? 'bg-brand shadow-sm shadow-brand/40' : 'bg-white/15 hover:bg-white/25' }}"
                                 style="height: {{ max(6, round(($kwh / $max) * 100)) }}%"></div>
                            <span class="metric text-xs {{ $loop->last ? 'font-bold text-white' : 'text-stone-400' }}">{{ $day }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="mt-4 text-xs text-stone-400">Daily kilowatt-hours (kWh). Today's consumption is highlighted in amber.</p>
        </div>

        {{-- Live Readings & Sensor Info --}}
        <div class="rounded-xl border border-line bg-panel-2 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-white">
                        Live System Telemetry
                    </h2>
                    <span class="size-2 rounded-full bg-live pulse-live"></span>
                </div>
                <dl class="mt-4 divide-y divide-line/60 text-xs">
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">{{ $isOverall ? 'Total active power' : 'Active power' }}</dt>
                        <dd class="metric font-bold text-brand">{{ number_format($live['power'], 2) }} W</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">{{ $isOverall ? 'Avg bus voltage' : 'Bus voltage' }}</dt>
                        <dd class="metric font-semibold text-white">{{ number_format($live['voltage'], 2) }} V</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">{{ $isOverall ? 'Total current draw' : 'Current draw' }}</dt>
                        <dd class="metric font-semibold text-white">{{ number_format($live['current'], 3) }} A</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">Active node status</dt>
                        <dd class="metric font-semibold text-white">{{ $live['nodes'] }}</dd>
                    </div>
                    <div class="flex justify-between py-2.5">
                        <dt class="text-stone-400">Sensor module</dt>
                        <dd class="metric font-bold text-brand">{{ $live['sensor'] }}</dd>
                    </div>
                </dl>
            </div>
            <p class="mt-4 text-xs text-stone-400">
                Monitored in real-time via the INA219 current and voltage sensor module over I2C.
            </p>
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
                                    <a href="{{ route('dashboard.controls') }}" class="btn btn-outline !py-1 !px-2.5 !text-[11px]">
                                        Control &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-layouts.dashboard>
