<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnergyLog extends Model
{
    protected $fillable = [
        'date',
        'wh',
        'kwh',
        'rate_php',
        'cost_php',
    ];

    protected $casts = [
        'wh' => 'float',
        'kwh' => 'float',
        'rate_php' => 'float',
        'cost_php' => 'float',
    ];

    public static function recordFromTelemetry(array $data): void
    {
        if (! empty($data['logs']) && is_array($data['logs'])) {
            foreach ($data['logs'] as $row) {
                if (! is_array($row) || empty($row['date'])) {
                    continue;
                }
                $dateStr = substr((string) $row['date'], 0, 10);
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
                    continue;
                }
                $wh = max(0.0, (float) ($row['wh'] ?? 0));
                $kwh = isset($row['kwh']) ? max(0.0, (float) $row['kwh']) : ($wh / 1000.0);
                $rate = max(0.0, (float) ($row['ratePhp'] ?? $row['rate_php'] ?? 0));
                $cost = isset($row['costPhp']) ? max(0.0, (float) $row['costPhp']) : ($kwh * $rate);

                static::updateOrCreate(
                    ['date' => $dateStr],
                    [
                        'wh' => $wh,
                        'kwh' => $kwh,
                        'rate_php' => $rate,
                        'cost_php' => $cost,
                    ]
                );
            }
        }

        $meter = $data['meter'] ?? null;
        if (! is_array($meter) || ! array_key_exists('todayWh', $meter)) {
            return;
        }

        $todayWh = max(0.0, (float) $meter['todayWh']);
        $todayKwh = $todayWh / 1000.0;
        $ratePhp = max(0.0, (float) ($meter['ratePhp'] ?? 0));
        $todayCostPhp = array_key_exists('todayCostPhp', $meter)
            ? max(0.0, (float) $meter['todayCostPhp'])
            : ($todayKwh * $ratePhp);

        static::updateOrCreate(
            ['date' => now()->toDateString()],
            [
                'wh' => $todayWh,
                'kwh' => $todayKwh,
                'rate_php' => $ratePhp,
                'cost_php' => $todayCostPhp,
            ]
        );
    }

    public function toApiArray(): array
    {
        return [
            'date' => (string) $this->date,
            'wh' => round($this->wh, 2),
            'kwh' => round($this->kwh, 4),
            'ratePhp' => round($this->rate_php, 2),
            'costPhp' => round($this->cost_php, 2),
        ];
    }
}
