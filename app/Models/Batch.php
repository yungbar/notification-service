<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    /** @use HasFactory<\Database\Factories\BatchFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'id',
        'channel',
        'priority',
        'message',
        'idempotency_key',
        'total_recipients',
    ];

    protected $casts = [
        'channel' => Channel::class,
        'priority' => Priority::class,
        'total_recipients' => 'integer',
    ];

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
