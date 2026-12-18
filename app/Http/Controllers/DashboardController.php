<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Device;
use App\Models\EnergyLog;
use App\Models\Reading;
use App\Models\Schedule;
use App\Support\Telemetry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    private function pickDevice(): array
    {
        $devices = Device::orderBy('location')->get();
        $id = request('device');

        $device = $id
            ? $devices->firstWhere('id', (int) $id)
            : $devices->first();

        return [$devices, $device];
    }

    public function overview()
    {
        [$devices, $device] = $this->pickDevice();
        $latest = $device?->latestReading;

        $byDay = $device ? Telemetry::energyByDay($device->id, now()->startOfMonth()) : collect();

        $lastMovement = $device
            ? Reading::where('device_id', $device->id)->where('presence', true)->latest('recorded_at')->first(['recorded_at'])?->recorded_at
            : null;

        $room = [
            'name' => $device?->location ?? 'No light added yet',
            'hasData' => $latest !== null,
            'lights_on' => (bool) ($latest?->lights_on),
            'presence' => $latest ? ($latest->presence ? 'Occupied' : 'Empty') : 'No data',
            'last_movement' => $lastMovement ? $lastMovement->diffForHumans() : 'none yet',
            'brightness_lux' => $latest?->lux ?? 0,
            'brightness_pct' => min(100, (int) round(($latest?->lux ?? 0) / 10)),
            'power_w' => round((float) ($latest?->power ?? 0), 1),
            'today_kwh' => round((float) ($byDay[now()->toDateString()] ?? 0), 2),
            'voltage' => round((float) ($latest?->voltage ?? 0), 2),
            'current' => round((float) ($latest?->current ?? 0), 3),
            'month_kwh' => round((float) $byDay->sum(), 1),
            'mode' => $device?->mode ?? 'automatic',
            'manual_on' => (bool) ($device?->manual_on),
            'threshold_lux' => $device?->lux_threshold ?? 300,
            'last_seen' => $device?->last_seen_at ? $device->last_seen_at->diffForHumans() : 'Never',
            'rtc_time' => now()->format('H:i:s'),
        ];

        // Power chart: the latest 24 readings drawn as a line
        $powers = $device
            ? Reading::where('device_id', $device->id)->latest('recorded_at')->take(24)->pluck('power')->reverse()->values()
            : collect();
        $chartPoints = '0,106 400,106';
        if ($powers->count() > 1) {
            $max = max(10, (float) $powers->max());
            $step = 400 / ($powers->count() - 1);
            $chartPoints = $powers->map(fn ($p, $i) => round($i * $step, 1) . ',' . round(106 - ((float) $p / $max) * 96, 1))->implode(' ');
        }

        $schedules = $device
            ? Schedule::where(fn ($q) => $q->whereNull('device_id')->orWhere('device_id', $device->id))->orderBy('start_time')->take(3)->get()
            : Schedule::orderBy('start_time')->take(3)->get();

        $canViewSystem = auth()->user()?->isStaff() ?? false;

        $activityQuery = Activity::with(['user', 'device'])->latest();
        if (! $canViewSystem) {
            $activityQuery->whereIn('type', ['lights', 'schedule']);
        }

        $activity = $activityQuery
            ->take(5)
            ->get()
            ->map(function ($act) {
                $text = $act->description;
                if ($act->user) {
                    $text .= " (by {$act->user->name})";
                }
                return [$text, $act->created_at->format('g:i A')];
            })
            ->all();

        if (empty($activity) && $device) {
            $activity = collect(Telemetry::events($device, 5))
                ->when(! $canViewSystem, fn ($items) => $items->filter(fn ($e) => in_array($e[1], ['lights', 'schedule'], true)))
                ->map(fn ($e) => [$e[2], $e[3]])
                ->values()
                ->all();
        }

        if (! $device) {
            $sub = 'Ask an administrator to add a light on the Devices page';
        } else {
            $sub = collect([
                $device->area,
                $device->last_seen_at ? 'Last reading ' . $device->last_seen_at->diffForHumans() : 'No readings yet',
            ])->filter()->join('. ');
        }

        return view('dashboard', compact('room', 'schedules', 'activity', 'device', 'devices', 'sub', 'chartPoints'));
    }

    public function overviewStatus()
    {
        [$devices, $device] = $this->pickDevice();
        if (!$device) return response()->json(null);

        $latest = $device->latestReading;
        $byDay  = Telemetry::energyByDay($device->id, now()->startOfMonth());
        $lastMovement = Reading::where('device_id', $device->id)
            ->where('presence', true)
            ->latest('recorded_at')
            ->first(['recorded_at'])?->recorded_at;

        return response()->json([
            'online'         => $device->isOnline(),
            'has_data'       => $latest !== null,
            'lights_on'      => (bool) ($latest?->lights_on),
            'presence'       => $latest ? ($latest->presence ? 'Occupied' : 'Empty') : 'No data',
            'last_movement'  => $lastMovement ? $lastMovement->diffForHumans() : 'none yet',
            'brightness_lux' => $latest?->lux ?? 0,
            'brightness_pct' => min(100, (int) round(($latest?->lux ?? 0) / 10)),
            'power_w'        => round((float)($latest?->power ?? 0), 1),
            'today_kwh'      => round((float)($byDay[now()->toDateString()] ?? 0), 2),
            'voltage'        => round((float)($latest?->voltage ?? 0), 2),
            'current'        => round((float)($latest?->current ?? 0), 3),
            'month_kwh'      => round((float)$byDay->sum(), 1),
            'mode'           => $device->mode ?? 'automatic',
            'manual_on'      => (bool) $device->manual_on,
            'threshold_lux'  => (int) ($device->lux_threshold ?? 300),
            'last_seen'      => $device->last_seen_at ? $device->last_seen_at->diffForHumans() : 'Never',
            'rtc_time'       => now()->format('H:i:s'),
        ]);
    }

    public function energy()
    {
        $devices = Device::with('latestReading')->orderBy('location')->get();
        $selectedId = request('device');
        $selectedDevice = $selectedId ? $devices->firstWhere('id', (int) $selectedId) : null;
        $isOverall = $selectedDevice === null;

        $rate = 12.00; // sample price in pesos per kWh - change to your own rate
        $from = now()->startOfMonth()->min(now()->subDays(6)->startOfDay());

        $byDay = Telemetry::energyByDay($selectedDevice?->id, $from);

        if ($isOverall) {
            $energyLogs = EnergyLog::where('date', '>=', $from->toDateString())
                ->orderBy('date')
                ->get();

            foreach ($energyLogs as $log) {
                $dateKey = (string) $log->date;
                $existing = (float) ($byDay[$dateKey] ?? 0);
                if ((float) $log->kwh > $existing) {
                    $byDay[$dateKey] = round((float) $log->kwh, 6);
                }
            }

            $latestLog = $energyLogs->last();
            if ($latestLog && $latestLog->rate_php > 0) {
                $rate = (float) $latestLog->rate_php;
            }
        }

        $week = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $week[] = [$date->format('D'), round((float) ($byDay[$date->toDateString()] ?? 0), 6)];
        }

        $monthStart = now()->startOfMonth()->toDateString();
        $monthKwh = round((float) $byDay->filter(fn ($v, $day) => $day >= $monthStart)->sum(), 3);
        $todayKwh = round((float) ($byDay[now()->toDateString()] ?? 0), 3);
        $avgKwh = round(collect($week)->avg(1), 3);
        $monthCost = $monthKwh * $rate;

        // Breakdown per device
        $deviceBreakdown = $devices->map(function ($d) use ($from, $monthStart, $monthKwh) {
            $devByDay = Telemetry::energyByDay($d->id, $from);
            $devToday = round((float) ($devByDay[now()->toDateString()] ?? 0), 2);
            $devMonth = round((float) $devByDay->filter(fn ($v, $day) => $day >= $monthStart)->sum(), 2);
            $latest = $d->latestReading;
            $sharePct = $monthKwh > 0 ? min(100, round(($devMonth / $monthKwh) * 100, 1)) : 0;

            return [
                'device' => $d,
                'todayKwh' => $devToday,
                'monthKwh' => $devMonth,
                'power' => (float) ($latest?->power ?? 0),
                'voltage' => (float) ($latest?->voltage ?? 0),
                'current' => (float) ($latest?->current ?? 0),
                'sharePct' => $sharePct,
                'online' => $d->isOnline(),
            ];
        });

        if ($isOverall) {
            $totalPower = round((float) $devices->sum(fn ($d) => $d->latestReading?->power ?? 0), 2);
            $activeReadings = $devices->map(fn ($d) => $d->latestReading)->filter();
            $avgVoltage = $activeReadings->count() > 0 ? round((float) $activeReadings->avg('voltage'), 2) : 0;
            $totalCurrent = round((float) $activeReadings->sum('current'), 3);
            $onlineCount = $devices->filter(fn ($d) => $d->isOnline())->count();

            $live = [
                'power' => $totalPower,
                'voltage' => $avgVoltage,
                'current' => $totalCurrent,
                'sensor' => 'INA219 (I2C)',
                'nodes' => "{$onlineCount} / {$devices->count()} online",
            ];
            $sub = "Overall electricity consumption across all {$devices->count()} lighting nodes";
        } else {
            $latest = $selectedDevice->latestReading;
            $live = [
                'power' => round((float) ($latest?->power ?? 0), 2),
                'voltage' => round((float) ($latest?->voltage ?? 0), 2),
                'current' => round((float) ($latest?->current ?? 0), 3),
                'sensor' => 'INA219 (I2C)',
                'nodes' => $selectedDevice->isOnline() ? 'Node Online' : 'Node Offline',
            ];
            $sub = "Energy consumption for {$selectedDevice->location} ({$selectedDevice->name})";
        }

        return view('dashboard.energy', [
            'devices' => $devices,
            'selectedDevice' => $selectedDevice,
            'isOverall' => $isOverall,
            'week' => $week,
            'live' => $live,
            'todayKwh' => $todayKwh,
            'monthKwh' => $monthKwh,
            'avgKwh' => $avgKwh,
            'rate' => $rate,
            'monthCost' => $monthCost,
            'deviceBreakdown' => $deviceBreakdown,
            'sub' => $sub,
        ]);
    }

    public function exportActivity(Request $request)
    {
        $canViewSystem = $request->user()?->isStaff() ?? false;
        $from = $request->filled('from') ? \Illuminate\Support\Carbon::parse($request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? \Illuminate\Support\Carbon::parse($request->input('to'))->endOfDay() : null;

        $query = Activity::with(['user', 'device'])->latest();
        if (! $canViewSystem) {
            $query->whereIn('type', ['lights', 'schedule']);
        }
        if ($from) {
            $query->where('created_at', '>=', $from);
        }
        if ($to) {
            $query->where('created_at', '<=', $to);
        }

        $activities = $query->take(1000)->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="lightsense-activity-' . now()->format('Y-m-d') . '.csv"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($activities) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Time', 'Type', 'Description', 'Device', 'User']);

            foreach ($activities as $act) {
                fputcsv($handle, [
                    $act->created_at->format('Y-m-d'),
                    $act->created_at->format('H:i:s'),
                    $act->type,
                    $act->description,
                    $act->device?->location ?? '—',
                    $act->user?->name ?? '—',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function activity(Request $request)
    {
        $canViewSystem = $request->user()?->isStaff() ?? false;
        $fromDate = $request->filled('from') ? $request->input('from') : null;
        $toDate = $request->filled('to') ? $request->input('to') : null;

        $from = $fromDate ? \Illuminate\Support\Carbon::parse($fromDate)->startOfDay() : null;
        $to = $toDate ? \Illuminate\Support\Carbon::parse($toDate)->endOfDay() : null;

        $query = Activity::with(['user', 'device'])->latest();
        if (! $canViewSystem) {
            $query->whereIn('type', ['lights', 'schedule']);
        }
        if ($from) {
            $query->where('created_at', '>=', $from);
        }
        if ($to) {
            $query->where('created_at', '<=', $to);
        }

        $activities = $query->take(100)->get();

        $devices = Device::with('latestReading')->orderBy('location')->get();

        $events = [];

        foreach ($activities as $act) {
            $created = $act->created_at;
            $day = $created->isToday()
                ? 'Today'
                : ($created->isYesterday() ? 'Yesterday' : $created->format('M j'));

            $text = $act->description;
            if ($act->user) {
                $text .= " — by {$act->user->name}";
            }

            $events[] = [
                $day,
                $act->type,
                $text,
                $created->format('g:i A'),
                $act->device,
            ];
        }

        // Also merge telemetry events from all device readings if within the last 3 days
        $includesRecent = (! $to || $to->gte(now()->subDays(3)->startOfDay()))
            && (! $from || $from->lte(now()->endOfDay()));

        if ($devices->isNotEmpty() && $includesRecent) {
            $multi = $devices->count() > 1;
            foreach ($devices as $dev) {
                $telemetryEvents = Telemetry::events($dev, 15);
                foreach ($telemetryEvents as $te) {
                    if (! $canViewSystem && ! in_array($te[1], ['lights', 'schedule'], true)) {
                        continue;
                    }
                    $events[] = [
                        $te[0],
                        $te[1],
                        $multi ? "[{$dev->location}] {$te[2]}" : $te[2],
                        $te[3],
                        $dev,
                    ];
                }
            }
        }

        $sub = $canViewSystem
            ? 'Real-time record of schedule updates, manual overrides, sensor triggers, and system actions'
            : 'Real-time record of schedule updates, manual overrides, and sensor triggers';

        return view('dashboard.activity', compact('events', 'devices', 'sub', 'fromDate', 'toDate', 'canViewSystem'));
    }
}
