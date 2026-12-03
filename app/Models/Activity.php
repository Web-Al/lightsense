<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'type',
        'action',
        'description',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * Record an activity event in the system.
     * Types: 'lights', 'schedule', 'system'
     */
    public static function record(
        string $type,
        string $description,
        ?int $deviceId = null,
        ?int $userId = null,
        ?string $action = null,
        array $properties = []
    ): self {
        $userId = $userId ?? auth()->id();

        return self::create([
            'user_id' => $userId,
            'device_id' => $deviceId,
            'type' => $type,
            'action' => $action,
            'description' => $description,
            'properties' => !empty($properties) ? $properties : null,
        ]);
    }
}
