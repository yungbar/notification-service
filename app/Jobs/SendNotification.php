<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Gateways\GatewayManager;
use App\Gateways\TransientGatewayException;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class SendNotification implements ShouldQueue
{
    use Queueable;

    /**
     * Poison-message backstop. The *business* limit (config max_attempts) governs
     * when a notification is rejected; this only guards against unexpected loops.
     */
    public int $tries = 25;

    public function __construct(public readonly string $notificationId)
    {
    }

    /**
     * Back-off (seconds) between transient retries, indexed by attempt.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return config('notifications.retry_backoff', [5, 15, 30]);
    }

    public function handle(GatewayManager $gateways): void
    {
        // Guard against two workers grabbing the same redelivered message at once.
        $lock = Cache::lock('notify:process:'.$this->notificationId, 60);

        if (! $lock->get()) {
            $this->release(2);

            return;
        }

        try {
            /** @var Notification|null $notification */
            $notification = Notification::find($this->notificationId);

            if ($notification === null) {
                return; // Row vanished (e.g. batch deleted) — nothing to do.
            }

            // Exactly-once: a redelivered message whose notification already left
            // the "queued" state must not be sent again.
            if ($notification->status !== NotificationStatus::Queued) {
                return;
            }

            // Protect downstream providers from a large broadcast (Redis limiter).
            $limit = $notification->channel->rateLimit();
            if ($limit > 0 && ! RateLimiter::attempt('gateway:'.$notification->channel->value, $limit, fn () => true, 1)) {
                $this->release(1);

                return;
            }

            $this->attempt($notification, $gateways);
        } finally {
            $lock->release();
        }
    }

    private function attempt(Notification $notification, GatewayManager $gateways): void
    {
        $attempt = $notification->attempts + 1;
        $notification->forceFill(['attempts' => $attempt])->save();

        $recipient = $notification->recipient;

        if ($recipient === null || $recipient === '') {
            $this->reject($notification, 'unknown subscriber: no contact address');

            return;
        }

        try {
            $result = $gateways->for($notification->channel)->send($recipient, $notification->message);
        } catch (TransientGatewayException $e) {
            $notification->forceFill(['last_error' => $e->getMessage()])->save();

            if ($attempt >= $notification->max_attempts) {
                $this->reject($notification, "delivery failed after {$attempt} attempt(s): {$e->getMessage()}");

                return;
            }

            throw $e; // Re-queued with back-off by the worker.
        }

        if (! $result->accepted) {
            $this->reject($notification, (string) $result->reason);

            return;
        }

        // Handed to provider. Move to "sent" and await the asynchronous receipt.
        DB::transaction(function () use ($notification, $result) {
            $notification->refresh();
            $notification->transitionTo(
                NotificationStatus::Sent,
                'accepted by provider',
                ['provider_message_id' => $result->providerMessageId, 'last_error' => null],
            );
        });

        SimulateProviderCallback::dispatch($notification->id)
            ->delay($this->callbackDelay());
    }

    private function reject(Notification $notification, string $reason): void
    {
        DB::transaction(function () use ($notification, $reason) {
            $notification->refresh();
            $notification->transitionTo(NotificationStatus::Rejected, $reason, ['last_error' => $reason]);
        });
    }

    private function callbackDelay(): int
    {
        $min = (int) config('notifications.gateway.callback_min_delay', 0);
        $max = (int) config('notifications.gateway.callback_max_delay', 0);

        return $max > $min ? random_int($min, $max) : $min;
    }

    /**
     * Backstop: if the job dies in an unexpected way, make sure the notification
     * does not stay stuck in "queued"/"sent".
     */
    public function failed(?Throwable $e): void
    {
        $notification = Notification::find($this->notificationId);

        if ($notification !== null && ! $notification->status->isTerminal()) {
            $notification->transitionTo(
                NotificationStatus::Rejected,
                'job failed: '.($e?->getMessage() ?? 'unknown error'),
                ['last_error' => $e?->getMessage()],
            );
        }
    }
}
