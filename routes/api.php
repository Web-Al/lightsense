<?php

use App\Events\ControlCommandIssued;
use App\Events\TelemetryUpdated;
use App\Http\Controllers\Api\ReadingController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Middleware\AuthenticateDevice;
use App\Models\Activity;
use App\Models\EnergyLog;
use App\Support\Telemetry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

// These addresses start with /api automatically.
// Every request must include the device key. Max 120 requests per minute.
Route::middleware(['throttle:120,1', AuthenticateDevice::class])->group(function () {
    Route::get('/ping', [ReadingController::class, 'ping']);         // GET  /api/ping
    Route::get('/settings', [SettingsController::class, 'show']);    // GET  /api/settings
    Route::post('/readings', [ReadingController::class, 'store']);   // POST /api/readings (one or a batch)
});

// Cloud relay endpoints for HTTPS Laravel Cloud deployments.
// ESP32 pushes telemetry here and receives any pending dashboard command in the response.
Route::post('/lightsense', function (Request $request) {
    $data = $request->json()->all();
    $prev = Cache::get('lightsense_status');
    $data['_updatedAt'] = now()->timestamp;

    Cache::put('lightsense_status', $data, 60);

    // Broadcast live telemetry immediately to all WebSocket subscribers
    $payload = $data;
    unset($payload['_updatedAt']);
    EnergyLog::recordFromTelemetry($payload);

    if (is_array($prev)) {
        $modeLabels = [0 => 'Manual', 1 => 'Auto', 2 => 'Hybrid Schedule'];
        if (array_key_exists('emergency', $payload) && (bool) ($prev['emergency'] ?? false) !== (bool) $payload['emergency']) {
            Activity::record('system', $payload['emergency'] ? 'ESP32 Emergency Stop activated' : 'ESP32 Emergency Stop cleared', action: 'emergency_state');
        }
        if (array_key_exists('mode', $payload) && isset($prev['mode']) && (int) $prev['mode'] !== (int) $payload['mode']) {
            $modeLabel = $payload['modeName'] ?? ($modeLabels[(int) $payload['mode']] ?? 'Mode ' . $payload['mode']);
            Activity::record('lights', "ESP32 operating mode changed to {$modeLabel}", action: 'mode_change');
        }
        if (array_key_exists('node2Online', $payload) && array_key_exists('node2Online', $prev) && (bool) $prev['node2Online'] !== (bool) $payload['node2Online']) {
            Activity::record('system', $payload['node2Online'] ? 'ESP32 Node 2 came online' : 'ESP32 Node 2 went offline', action: 'node2_status');
        }
    }

    TelemetryUpdated::dispatch($payload);

    $cmd = Cache::pull('lightsense_pending_cmd');
    if (is_array($cmd) && ! empty($cmd)) {
        return response()->json($cmd, 200);
    }

    return response()->json(['ok' => true], 200);
});

Route::get('/lightsense/status', function () {
    $data = Cache::get('lightsense_status');

    if (! is_array($data) || ! isset($data['_updatedAt']) || (now()->timestamp - (int) $data['_updatedAt']) > 15) {
        return response()->json(['connected' => false], 200);
    }

    unset($data['_updatedAt']);

    return response()->json($data, 200);
});

Route::get('/lightsense/logs', function () {
    $logsByDate = EnergyLog::orderByDesc('date')
        ->limit(30)
        ->get()
        ->mapWithKeys(fn (EnergyLog $log) => [$log->date => $log->toApiArray()])
        ->all();

    $fallbackRate = ! empty($logsByDate)
        ? (float) (collect($logsByDate)->first()['ratePhp'] ?? 12.00)
        : 12.00;

    $from = now()->subDays(29)->startOfDay();
    $readingsByDay = Telemetry::energyByDay(null, $from);

    foreach ($readingsByDay as $date => $kwh) {
        $kwh = (float) $kwh;
        if ($kwh <= 0) {
            continue;
        }
        if (! isset($logsByDate[$date]) || $logsByDate[$date]['kwh'] <= 0) {
            $logsByDate[$date] = [
                'date' => (string) $date,
                'wh' => round($kwh * 1000, 2),
                'kwh' => round($kwh, 4),
                'ratePhp' => round($fallbackRate, 2),
                'costPhp' => round($kwh * $fallbackRate, 2),
            ];
        }
    }

    krsort($logsByDate);

    return response()->json(array_values(array_slice($logsByDate, 0, 30)), 200);
});

Route::post('/lightsense/control', function (Request $request) {
    $cmd = $request->json()->all();

    if (! is_array($cmd) || empty($cmd)) {
        return response()->json(['ok' => false, 'error' => 'Empty command payload'], 400);
    }

    $existing = Cache::get('lightsense_pending_cmd');
    $merged = is_array($existing) ? array_merge($existing, $cmd) : $cmd;

    Cache::put('lightsense_pending_cmd', $merged, 60);

    // Broadcast control command immediately to connected WebSocket clients (including ESP32)
    ControlCommandIssued::dispatch($cmd);

    $modeLabels = [0 => 'Manual', 1 => 'Auto', 2 => 'Hybrid Schedule'];
    if (array_key_exists('emergency', $cmd)) {
        Activity::record('system', $cmd['emergency'] ? 'ESP32 Emergency Stop triggered from dashboard' : 'ESP32 Emergency Stop reset from dashboard', action: 'emergency_control');
    }
    if (array_key_exists('mode', $cmd)) {
        $label = $modeLabels[(int) $cmd['mode']] ?? 'Mode ' . $cmd['mode'];
        Activity::record('lights', "ESP32 operating mode set to {$label}", action: 'mode_control');
    }
    if (array_key_exists('b1', $cmd) || array_key_exists('b2', $cmd)) {
        $parts = [];
        if (array_key_exists('b1', $cmd)) {
            $parts[] = 'Bulb 1: ' . (int) $cmd['b1'] . '%';
        }
        if (array_key_exists('b2', $cmd)) {
            $parts[] = 'Bulb 2: ' . (int) $cmd['b2'] . '%';
        }
        Activity::record('lights', 'ESP32 ' . implode(', ', $parts) . ' updated', action: 'bulb_control');
    }
    if (array_key_exists('ratePhp', $cmd)) {
        Activity::record('system', 'Electricity tariff updated to ₱' . number_format((float) $cmd['ratePhp'], 2) . '/kWh', action: 'rate_control');
    }
    if (! empty($cmd['resetMeter'])) {
        Activity::record('system', 'ESP32 electricity meter reset from dashboard', action: 'meter_reset');
    }

    return response()->json(['ok' => true, 'queued' => $merged], 200);
});
