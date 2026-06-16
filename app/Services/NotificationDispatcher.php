<?php

namespace App\Services;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use App\Jobs\SendNotification;
use App\Models\Batch;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;

class NotificationDispatcher
{
    public function __construct(
        private readonly SubscriberDirectory $directory,
        private readonly IdempotencyStore $idempotency,
    ) {
    }

    /**
     * @param  array<int, string>  $recipientIds
     */
    public function dispatch(
        Channel $channel,
        Priority $priority,
        string $message,
        array $recipientIds,
        ?string $idempotencyKey = null,
    ): DispatchResult {
        if ($idempotencyKey === null) {
            return $this->create($channel, $priority, $message, $recipientIds, null);
        }

        // Serialise concurrent replays of the same key, then double-check the store.
        return $this->idempotency->lock($idempotencyKey)->block(15, function () use (
            $channel, $priority, $message, $recipientIds, $idempotencyKey
        ) {
            $existingId = $this->idempotency->existingBatchId($idempotencyKey);

            if ($existingId !== null && ($batch = Batch::find($existingId)) !== null) {
                return new DispatchResult($batch, replayed: true);
            }

            $result = $this->create($channel, $priority, $message, $recipientIds, $idempotencyKey);
            $this->idempotency->remember($idempotencyKey, $result->batch->id);

            return $result;
        });
    }

    /**
     * @param  array<int, string>  $recipientIds
     */
    private function create(
        Channel $channel,
        Priority $priority,
        string $message,
        array $recipientIds,
        ?string $idempotencyKey,
    ): DispatchResult {
        $recipientIds = array_values(array_unique(array_map('strval', $recipientIds)));
        $maxAttempts = (int) config('notifications.max_attempts');

        $batch = DB::transaction(function () use ($channel, $priority, $message, $recipientIds, $idempotencyKey, $maxAttempts) {
            $batch = Batch::create([
                'channel' => $channel->value,
                'priority' => $priority->value,
                'message' => $message,
                'idempotency_key' => $idempotencyKey,
                'total_recipients' => count($recipientIds),
            ]);

            foreach ($recipientIds as $subscriberId) {
                $notification = new Notification([
                    'batch_id' => $batch->id,
                    'subscriber_id' => $subscriberId,
                    'channel' => $channel->value,
                    'priority' => $priority->value,
                    'recipient' => $this->directory->resolve($subscriberId, $channel),
                    'message' => $message,
                    'status' => NotificationStatus::Queued->value,
                    'attempts' => 0,
                    'max_attempts' => $maxAttempts,
                    'dedup_key' => $idempotencyKey !== null
                        ? hash('sha256', implode('|', [$idempotencyKey, $subscriberId, $channel->value]))
                        : null,
                ]);
                $notification->save();

                $notification->events()->create([
                    'status' => NotificationStatus::Queued->value,
                    'detail' => 'accepted for delivery',
                ]);
            }

            return $batch;
        });

        // Publish to the broker only after the rows are committed, so the worker
        // can never consume a message whose notification row does not yet exist.
        $batch->load('notifications');
        foreach ($batch->notifications as $notification) {
            SendNotification::dispatch($notification->id)->onQueue($priority->queue());
        }

        return new DispatchResult($batch, replayed: false);
    }
}
