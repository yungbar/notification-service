<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notification extends Model
{
    /** @use HasFactory<\Database\Factories\NotificationFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'id',
        'batch_id',
        'subscriber_id',
        'channel',
        'priority',
        'recipient',
        'message',
        'status',
        'attempts',
        'max_attempts',
        'provider_message_id',
        'last_error',
        'dedup_key',
        'sent_at',
        'delivered_at',
        'failed_at',
    ];

    protected $casts = [
        'channel' => Channel::class,
        'priority' => Priority::class,
        'status' => NotificationStatus::class,
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(NotificationEvent::class)->orderBy('id');
    }

    /**
     * Move the notification to a new status, append an audit event and stamp the
     * relevant timestamp. The lifecycle guard rejects illegal/late transitions
     * (e.g. a duplicate "delivered" receipt arriving after "rejected"), which is
     * what makes status updates idempotent.
     *
     * @param  array<string, mixed>  $attributes  extra columns to persist
     */
    public function transitionTo(NotificationStatus $status, ?string $detail = null, array $attributes = []): bool
    {
        if (! $this->status->canTransitionTo($status)) {
            return false;
        }

        $this->fill($attributes);
        $this->status = $status;

        match ($status) {
            NotificationStatus::Sent => $this->sent_at ??= now(),
            NotificationStatus::Delivered => $this->delivered_at ??= now(),
            NotificationStatus::Rejected => $this->failed_at ??= now(),
            default => null,
        };

        $this->save();

        $this->events()->create([
            'status' => $status->value,
            'detail' => $detail,
        ]);

        return true;
    }
}
