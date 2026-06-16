<?php

namespace Tests\Feature;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_receipt_marks_a_sent_notification_delivered(): void
    {
        $notification = Notification::factory()->sms()->create([
            'status' => 'sent',
            'provider_message_id' => 'sms_abc',
            'sent_at' => now(),
        ]);

        $this->postJson('/api/v1/providers/delivery-receipts', [
            'provider_message_id' => 'sms_abc',
            'status' => 'delivered',
        ])
            ->assertOk()
            ->assertJsonPath('applied', true);

        $notification->refresh();
        $this->assertSame('delivered', $notification->status->value);
        $this->assertNotNull($notification->delivered_at);
    }

    public function test_a_duplicate_receipt_is_a_safe_noop(): void
    {
        $notification = Notification::factory()->sms()->create([
            'status' => 'delivered',
            'provider_message_id' => 'sms_dup',
            'delivered_at' => now(),
        ]);

        $this->postJson('/api/v1/providers/delivery-receipts', [
            'provider_message_id' => 'sms_dup',
            'status' => 'delivered',
        ])
            ->assertOk()
            ->assertJsonPath('applied', false);

        $this->assertSame('delivered', $notification->refresh()->status->value);
    }

    public function test_a_receipt_for_an_unknown_message_is_ignored(): void
    {
        $this->postJson('/api/v1/providers/delivery-receipts', [
            'provider_message_id' => 'does-not-exist',
            'status' => 'delivered',
        ])
            ->assertOk()
            ->assertJsonPath('applied', false);
    }

    public function test_it_validates_the_receipt_status(): void
    {
        $this->postJson('/api/v1/providers/delivery-receipts', [
            'provider_message_id' => 'sms_abc',
            'status' => 'banana',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }
}
