<?php

namespace App\Models;

use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'notification_id',
        'status',
        'detail',
    ];

    protected $casts = [
        'status' => NotificationStatus::class,
        'created_at' => 'datetime',
    ];

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }
}
