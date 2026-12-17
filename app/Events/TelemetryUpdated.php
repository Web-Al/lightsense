<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TelemetryUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $telemetry;

    public function __construct(array $telemetry)
    {
        $this->telemetry = $telemetry;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('lightsense'),
        ];
    }

    public function broadcastWith(): array
    {
        return $this->telemetry;
    }
}
