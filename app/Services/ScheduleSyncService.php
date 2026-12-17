<?php

namespace App\Services;

use App\Events\ControlCommandIssued;
use App\Models\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ScheduleSyncService
{
    public const TIMEZONE = 'Asia/Manila';

    /**
     * Find the currently active or next upcoming enabled schedule in Asia/Manila
     * and return the compact Node 1 control payload.
     */
    public function currentOrNextPayload(?Carbon $now = null): array
    {
        $now = ($now ? $now->copy() : Carbon::now(self::TIMEZONE))->setTimezone(self::TIMEZONE);
        $schedules = Schedule::where('enabled', true)->orderBy('start_time')->get();

        if ($schedules->isEmpty()) {
            return $this->disabledPayload();
        }

        $nowDow = $now->dayOfWeekIso; // 1 = Mon ... 7 = Sun
        $prevDow = $nowDow === 1 ? 7 : $nowDow - 1;
        $nowMins = $now->hour * 60 + $now->minute;

        // 1. Prefer a schedule that is currently active right now.
        foreach ($schedules as $schedule) {
            [$onHour, $onMin, $offHour, $offMin] = $this->extractTimes($schedule);
            $onMins = $onHour * 60 + $onMin;
            $offMins = $offHour * 60 + $offMin;
            $days = $schedule->day_numbers;

            if ($onMins === $offMins || empty($days)) {
                continue;
            }

            $isActive = $onMins < $offMins
                ? (in_array($nowDow, $days, true) && $nowMins >= $onMins && $nowMins < $offMins)
                : ((in_array($nowDow, $days, true) && $nowMins >= $onMins)
                    || (in_array($prevDow, $days, true) && $nowMins < $offMins));

            if ($isActive) {
                return $this->formatPayload(true, $onHour, $onMin, $offHour, $offMin);
            }
        }

        // 2. Otherwise pick the next upcoming enabled schedule within the next 7 days.
        $bestDelta = null;
        $bestPayload = null;

        foreach ($schedules as $schedule) {
            [$onHour, $onMin, $offHour, $offMin] = $this->extractTimes($schedule);
            $onMins = $onHour * 60 + $onMin;
            $days = $schedule->day_numbers;

            if (empty($days)) {
                continue;
            }

            for ($offset = 0; $offset <= 7; $offset++) {
                $candidateDow = (($nowDow - 1 + $offset) % 7) + 1;
                if (! in_array($candidateDow, $days, true)) {
                    continue;
                }

                $delta = ($offset * 1440) + $onMins - $nowMins;
                if ($delta < 0) {
                    continue;
                }

                if ($bestDelta === null || $delta < $bestDelta) {
                    $bestDelta = $delta;
                    $bestPayload = $this->formatPayload(true, $onHour, $onMin, $offHour, $offMin);
                }
                break;
            }
        }

        return $bestPayload ?? $this->disabledPayload();
    }

    /**
     * Broadcast the active/upcoming schedule to Node 1 over Reverb and queue HTTP fallback.
     */
    public function broadcastCurrentSchedule(): array
    {
        $payload = $this->currentOrNextPayload();

        $existing = Cache::get('lightsense_pending_cmd');
        $merged = is_array($existing) ? array_merge($existing, $payload) : $payload;
        Cache::put('lightsense_pending_cmd', $merged, 60);

        try {
            ControlCommandIssued::dispatch($payload);
        } catch (\Throwable $e) {
            Log::warning('Failed to broadcast schedule sync command', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);
        }

        return $payload;
    }

    private function extractTimes(Schedule $schedule): array
    {
        [$onHour, $onMin] = array_map('intval', explode(':', substr((string) $schedule->start_time, 0, 5)));

        if (! empty($schedule->end_time)) {
            [$offHour, $offMin] = array_map('intval', explode(':', substr((string) $schedule->end_time, 0, 5)));
        } else {
            $offHour = 23;
            $offMin = 59;
        }

        return [$onHour, $onMin, $offHour, $offMin];
    }

    private function formatPayload(bool $enabled, int $onHour, int $onMin, int $offHour, int $offMin): array
    {
        return [
            'schedEnabled' => $enabled,
            'schedOnHour' => $onHour,
            'schedOnMin' => $onMin,
            'schedOffHour' => $offHour,
            'schedOffMin' => $offMin,
        ];
    }

    private function disabledPayload(): array
    {
        return $this->formatPayload(false, 0, 0, 0, 0);
    }
}
