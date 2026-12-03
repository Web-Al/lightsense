<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeviceSettingsController extends Controller
{
    // Staff and administrators only (see routes/web.php)
    public function update(Request $request, Device $device)
    {
        $data = $request->validate([
            'mode' => ['nullable', Rule::in(['automatic', 'manual'])],
            'manual_on' => ['nullable', 'boolean'],
            'lux_threshold' => ['nullable', 'integer', 'min:0', 'max:2000'],
        ]);

        $updates = array_filter($data, fn ($v) => $v !== null);

        if (isset($updates['mode']) && $updates['mode'] !== $device->mode) {
            Activity::record(
                'lights',
                "Control Panel: Changed {$device->location} mode to " . ucfirst($updates['mode']),
                $device->id,
                action: 'mode_change'
            );
        }

        if (isset($updates['manual_on'])) {
            $state = $updates['manual_on'] ? 'Turned ON' : 'Turned OFF';
            Activity::record(
                'lights',
                "Control Panel: Manually {$state} lights for {$device->location}",
                $device->id,
                action: 'manual_override'
            );
        }

        if (isset($updates['lux_threshold']) && (int)$updates['lux_threshold'] !== (int)$device->lux_threshold) {
            Activity::record(
                'lights',
                "Control Panel: Set {$device->location} auto-on threshold to {$updates['lux_threshold']} lx",
                $device->id,
                action: 'threshold_change'
            );
        }

        $device->update($updates);

        if ($request->wantsJson()) {
            return response()->json([
                'ok'     => true,
                'device' => $device->fresh(['latestReading']),
            ]);
        }

        return back()->with('success', 'Saved. The light picks this up the next time it checks in.');
    }

    // Staff and administrators only: immediately switch all devices to Manual OFF
    public function emergencyShutdown(Request $request)
    {
        $count = Device::count();

        Device::query()->update([
            'mode' => 'manual',
            'manual_on' => false,
        ]);

        Activity::record(
            'system',
            "Emergency Shutdown: All lighting nodes ({$count}) switched to Manual OFF",
            null,
            action: 'emergency_shutdown'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'count' => $count,
                'message' => "Emergency shutdown activated. {$count} device(s) set to Manual OFF.",
            ]);
        }

        return back()->with('warning', "Emergency shutdown activated. All {$count} device(s) have been set to Manual OFF.");
    }
}
