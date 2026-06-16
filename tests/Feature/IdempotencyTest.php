<?php

namespace Tests\Feature;

use App\Jobs\SendNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_replaying_a_request_with_the_same_key_does_not_duplicate(): void
    {
        Queue::fake();

        $payload = [
            'channel' => 'sms',
            'message' => 'Your code is 4321',
            'recipient_ids' => ['sub_1', 'sub_2'],
        ];
        $headers = ['Idempotency-Key' => 'order-998'];

        $first = $this->postJson('/api/v1/notifications', $payload, $headers)
            ->assertStatus(202)
            ->assertJsonPath('replayed', false);

        $second = $this->postJson('/api/v1/notifications', $payload, $headers)
            ->assertStatus(200)
            ->assertJsonPath('replayed', true);

        $this->assertSame($first->json('batch_id'), $second->json('batch_id'));

        // Nothing duplicated: one batch, two notifications, two dispatched jobs.
        $this->assertDatabaseCount('batches', 1);
        $this->assertDatabaseCount('notifications', 2);
        Queue::assertPushed(SendNotification::class, 2);
    }

    public function test_different_keys_create_separate_batches(): void
    {
        Queue::fake();

        $payload = [
            'channel' => 'sms',
            'message' => 'Hi',
            'recipient_ids' => ['sub_1'],
        ];

        $this->postJson('/api/v1/notifications', $payload, ['Idempotency-Key' => 'a'])->assertStatus(202);
        $this->postJson('/api/v1/notifications', $payload, ['Idempotency-Key' => 'b'])->assertStatus(202);

        $this->assertDatabaseCount('batches', 2);
        $this->assertDatabaseCount('notifications', 2);
    }
}
