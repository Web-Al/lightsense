<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ControlCommandIssued implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $command;

    public function __construct(array $command)
    {
        $this->command = $command;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('lightsense'),
        ];
    }

    public function broadcastWith(): array
    {
        return $this->command;
    }
}
