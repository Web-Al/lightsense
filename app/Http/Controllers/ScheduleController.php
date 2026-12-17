<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Device;
use App\Models\Schedule;
use App\Services\ScheduleSyncService;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(private ScheduleSyncService $scheduleSync)
    {
    }
    // Schedules can be global (all lights) or specific to one light.
    public function index(Request $request)
    {
        $devices = Device::orderBy('location')->get();
        $selectedDeviceId = $request->filled('device') ? (int) $request->input('device') : null;

        $query = Schedule::with('device')->orderBy('start_time');
        if ($selectedDeviceId) {
            $query->where(function ($q) use ($selectedDeviceId) {
                $q->whereNull('device_id')->orWhere('device_id', $selectedDeviceId);
            });
        }

        $schedules = $query->get();

        return view('dashboard.schedules', compact('schedules', 'devices', 'selectedDeviceId'));
    }

    // store, update, toggle and destroy are protected by the "staff" middleware in routes/web.php
    public function store(Request $request)
    {
        $schedule = Schedule::create($this->validated($request) + ['user_id' => $request->user()->id]);
        $target = $schedule->device ? "for {$schedule->device->location}" : "for all lights";
        Activity::record('schedule', "Created schedule '{$schedule->name}' {$target}", $schedule->device_id, action: 'created');
        $this->scheduleSync->broadcastCurrentSchedule();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'schedule' => $schedule->load('device'),
                'message' => 'Schedule added.',
            ], 201);
        }

        return back()->with('success', 'Schedule added.');
    }

    public function update(Request $request, Schedule $schedule)
    {
        $schedule->update($this->validated($request));
        $target = $schedule->device ? "for {$schedule->device->location}" : "for all lights";
        Activity::record('schedule', "Updated schedule '{$schedule->name}' {$target}", $schedule->device_id, action: 'updated');
        $this->scheduleSync->broadcastCurrentSchedule();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'schedule' => $schedule->load('device'),
                'message' => 'Schedule saved.',
            ]);
        }

        return back()->with('success', 'Schedule saved.');
    }

    public function toggle(Request $request, Schedule $schedule)
    {
        $schedule->update(['enabled' => ! $schedule->enabled]);

        $msg = $schedule->enabled ? 'Schedule turned on.' : 'Schedule turned off.';
        Activity::record('schedule', ($schedule->enabled ? 'Enabled' : 'Disabled') . " schedule '{$schedule->name}'", $schedule->device_id, action: 'toggled');
        $this->scheduleSync->broadcastCurrentSchedule();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $schedule->id,
                'enabled' => $schedule->enabled,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    public function destroy(Request $request, Schedule $schedule)
    {
        $name = $schedule->name;
        $deviceId = $schedule->device_id;
        $schedule->delete();

        Activity::record('schedule', "Deleted schedule '{$name}'", $deviceId, action: 'deleted');
        $this->scheduleSync->broadcastCurrentSchedule();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Schedule deleted.',
            ]);
        }

        return back()->with('success', 'Schedule deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'device_id' => ['nullable', 'exists:devices,id'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
        ]);

        return [
            'name' => $data['name'],
            'device_id' => $data['device_id'] ?? null,
            'days' => implode(',', array_map('intval', $data['days'])),
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'] ?? null,
        ];
    }
}
