<?php

namespace Tests\Feature;

use App\Jobs\SendNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PriorityRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_transactional_messages_go_to_the_transactional_queue(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'Your code is 1234',
            'recipient_ids' => ['sub_1'],
        ])->assertStatus(202);

        Queue::assertPushedOn('transactional', SendNotification::class);
    }

    public function test_marketing_messages_go_to_the_marketing_queue(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'priority' => 'marketing',
            'message' => 'Big sale!',
            'recipient_ids' => ['sub_2'],
        ])->assertStatus(202);

        Queue::assertPushedOn('marketing', SendNotification::class);
    }

    public function test_priority_defaults_to_marketing(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'message' => 'No priority given',
            'recipient_ids' => ['sub_3'],
        ])
            ->assertStatus(202)
            ->assertJsonPath('priority', 'marketing');

        Queue::assertPushedOn('marketing', SendNotification::class);
    }
}
