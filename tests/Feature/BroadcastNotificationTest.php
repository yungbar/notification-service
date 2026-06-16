<?php

namespace Tests\Feature;

use App\Jobs\SendNotification;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BroadcastNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_validates_required_fields(): void
    {
        $this->postJson('/api/v1/notifications', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['channel', 'message', 'recipient_ids']);
    }

    public function test_it_rejects_an_unknown_channel(): void
    {
        $this->postJson('/api/v1/notifications', [
            'channel' => 'carrier-pigeon',
            'message' => 'hi',
            'recipient_ids' => ['sub_1'],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['channel']);
    }

    public function test_it_accepts_a_broadcast_and_persists_queued_notifications(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'priority' => 'marketing',
            'message' => 'Hello there',
            'recipient_ids' => ['sub_1', 'sub_2', 'sub_3'],
        ])
            ->assertStatus(202)
            ->assertJsonPath('accepted', 3)
            ->assertJsonPath('replayed', false)
            ->assertJsonStructure(['batch_id', 'channel', 'priority', 'accepted', 'status_url']);

        $this->assertDatabaseCount('batches', 1);
        $this->assertDatabaseCount('notifications', 3);
        $this->assertSame(3, Notification::where('status', 'queued')->count());

        Queue::assertPushed(SendNotification::class, 3);
    }

    public function test_duplicate_recipient_ids_are_collapsed(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications', [
            'channel' => 'email',
            'message' => 'Hi',
            'recipient_ids' => ['sub_1', 'sub_1', 'sub_2'],
        ])
            ->assertStatus(202)
            ->assertJsonPath('accepted', 2);

        $this->assertDatabaseCount('notifications', 2);
        Queue::assertPushed(SendNotification::class, 2);
    }
}
