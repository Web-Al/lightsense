<?php

use App\Events\ControlCommandIssued;
use App\Events\TelemetryUpdated;
use App\Http\Controllers\Api\ReadingController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Middleware\AuthenticateDevice;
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
    $data['_updatedAt'] = now()->timestamp;

    Cache::put('lightsense_status', $data, 60);

    // Broadcast live telemetry immediately to all WebSocket subscribers
    $payload = $data;
    unset($payload['_updatedAt']);
    EnergyLog::recordFromTelemetry($payload);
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

    return response()->json(['ok' => true, 'queued' => $merged], 200);
});
