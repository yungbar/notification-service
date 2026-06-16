<?php

namespace Tests\Feature;

use App\Gateways\GatewayManager;
use App\Gateways\TransientGatewayException;
use App\Jobs\SendNotification;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendNotificationJobTest extends TestCase
{
    use RefreshDatabase;

    private function runJob(Notification $notification): void
    {
        (new SendNotification($notification->id))->handle(app(GatewayManager::class));
    }

    public function test_transient_failures_are_retried_then_rejected_at_the_limit(): void
    {
        config()->set('notifications.gateway.transient_failure_rate', 1.0);

        $notification = Notification::factory()->sms()->create([
            'status' => 'queued',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        // Attempts 1 and 2 are retryable: the job throws and the row stays queued.
        foreach ([1, 2] as $expectedAttempts) {
            try {
                $this->runJob($notification);
                $this->fail('expected a transient gateway exception');
            } catch (TransientGatewayException) {
                // expected — the worker would re-queue with back-off.
            }

            $notification->refresh();
            $this->assertSame('queued', $notification->status->value);
            $this->assertSame($expectedAttempts, $notification->attempts);
        }

        // Third attempt hits the business limit: rejected, no exception.
        $this->runJob($notification);
        $notification->refresh();

        $this->assertSame('rejected', $notification->status->value);
        $this->assertSame(3, $notification->attempts);
        $this->assertStringContainsString('temporarily unavailable', (string) $notification->last_error);
    }

    public function test_a_redelivered_message_is_not_sent_again(): void
    {
        // at-least-once means the broker may redeliver. A notification that already
        // left the "queued" state must be a no-op (exactly-once business logic).
        $notification = Notification::factory()->sms()->create([
            'status' => 'sent',
            'attempts' => 1,
            'provider_message_id' => 'sms_existing',
        ]);

        $this->runJob($notification);
        $notification->refresh();

        $this->assertSame('sent', $notification->status->value);
        $this->assertSame(1, $notification->attempts);
    }
}
