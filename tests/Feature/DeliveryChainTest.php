<?php

namespace Tests\Feature;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * End-to-end chain: API -> queue (sync) -> SendNotification -> provider gateway
 * -> status change in the database -> asynchronous delivery receipt.
 *
 * The queue runs synchronously here (QUEUE_CONNECTION=sync in phpunit.xml) and
 * the mock gateway is deterministic (rates pinned to 0/1), so the whole pipeline
 * executes inside the request and the resulting DB state is asserted directly.
 */
class DeliveryChainTest extends TestCase
{
    use RefreshDatabase;

    public function test_happy_path_walks_queued_sent_delivered(): void
    {
        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'message' => 'Hello',
            'recipient_ids' => ['sub_777'],
        ])->assertStatus(202);

        $notification = Notification::where('subscriber_id', 'sub_777')->firstOrFail();

        $this->assertSame('delivered', $notification->status->value);
        $this->assertNotNull($notification->provider_message_id);
        $this->assertNotNull($notification->sent_at);
        $this->assertNotNull($notification->delivered_at);

        // Full audit trail recorded.
        $history = $notification->events()->pluck('status')->map(fn ($s) => $s->value)->all();
        $this->assertSame(['queued', 'sent', 'delivered'], $history);
    }

    public function test_unknown_subscriber_is_rejected_before_the_gateway(): void
    {
        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'message' => 'Hello',
            'recipient_ids' => ['unknown_42'],
        ])->assertStatus(202);

        $notification = Notification::where('subscriber_id', 'unknown_42')->firstOrFail();

        $this->assertSame('rejected', $notification->status->value);
        $this->assertNull($notification->recipient);
        $this->assertStringContainsString('unknown subscriber', (string) $notification->last_error);
    }

    public function test_provider_permanent_rejection_is_recorded(): void
    {
        config()->set('notifications.gateway.permanent_failure_rate', 1.0);

        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'message' => 'Hello',
            'recipient_ids' => ['sub_55'],
        ])->assertStatus(202);

        $notification = Notification::where('subscriber_id', 'sub_55')->firstOrFail();

        $this->assertSame('rejected', $notification->status->value);
        $this->assertStringContainsString('provider rejected', (string) $notification->last_error);
    }

    public function test_malformed_address_is_rejected_by_the_gateway(): void
    {
        $this->postJson('/api/v1/notifications', [
            'channel' => 'email',
            'message' => 'Hello',
            'recipient_ids' => ['invalid_user'],
        ])->assertStatus(202);

        $notification = Notification::where('subscriber_id', 'invalid_user')->firstOrFail();

        $this->assertSame('rejected', $notification->status->value);
        $this->assertStringContainsString('invalid recipient', (string) $notification->last_error);
    }

    public function test_delivery_receipt_can_report_an_undeliverable_message(): void
    {
        // Provider accepts the send, but the asynchronous receipt reports failure.
        config()->set('notifications.gateway.delivery_success_rate', 0.0);

        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'message' => 'Hello',
            'recipient_ids' => ['sub_88'],
        ])->assertStatus(202);

        $notification = Notification::where('subscriber_id', 'sub_88')->firstOrFail();

        $this->assertSame('rejected', $notification->status->value);
        $this->assertNotNull($notification->sent_at);
        $this->assertStringContainsString('undeliverable', (string) $notification->last_error);
    }
}
