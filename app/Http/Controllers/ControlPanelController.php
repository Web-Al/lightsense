<?php

namespace App\Http\Controllers;

use App\Models\Device;

class ControlPanelController extends Controller
{
    public function index()
    {
        $devices = Device::with('latestReading')
            ->orderBy('area')
            ->orderBy('location')
            ->get();

        // Group by area, devices with no area go under "General"
        $groups = $devices->groupBy(fn ($d) => $d->area ?: 'General');

        return view('dashboard.controls', compact('devices', 'groups'));
    }

    /**
     * Return a lightweight JSON snapshot of every device's live status.
     * Polled every 15 s by the control panel JS.
     */
    public function status()
    {
        $devices = Device::with('latestReading')->get();

        return response()->json(
            $devices->map(fn ($d) => [
                'id'          => $d->id,
                'online'      => $d->isOnline(),
                'mode'        => $d->mode,
                'manual_on'   => (bool) $d->manual_on,
                'lux_threshold' => (int) $d->lux_threshold,
                'lux'         => $d->latestReading?->lux,
                'presence'    => $d->latestReading?->presence,
                'lights_on'   => $d->latestReading?->lights_on,
                'power'       => $d->latestReading?->power,
                'recorded_at' => $d->latestReading?->recorded_at?->diffForHumans(),
            ])->keyBy('id')
        );
    }
}
