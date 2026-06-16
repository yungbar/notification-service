<?php

namespace Tests\Feature;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriberNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_status_and_history_for_a_subscriber(): void
    {
        $this->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'message' => 'Hello',
            'recipient_ids' => ['sub_alpha', 'sub_beta'],
        ])->assertStatus(202);

        $response = $this->getJson('/api/v1/subscribers/sub_alpha/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subscriber_id', 'sub_alpha')
            ->assertJsonPath('data.0.status', 'delivered')
            ->assertJsonStructure([
                'data' => [
                    ['id', 'subscriber_id', 'channel', 'status', 'history' => [['status', 'at']]],
                ],
                'links',
                'meta',
            ]);

        $history = collect($response->json('data.0.history'))->pluck('status')->all();
        $this->assertSame(['queued', 'sent', 'delivered'], $history);
    }

    public function test_it_filters_by_status(): void
    {
        Notification::factory()->count(2)->create(['subscriber_id' => 'sub_x', 'status' => 'delivered']);
        Notification::factory()->create(['subscriber_id' => 'sub_x', 'status' => 'queued']);

        $this->getJson('/api/v1/subscribers/sub_x/notifications?status=delivered')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/subscribers/sub_x/notifications?status=queued')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_it_rejects_an_invalid_status_filter(): void
    {
        $this->getJson('/api/v1/subscribers/sub_x/notifications?status=banana')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }
}
