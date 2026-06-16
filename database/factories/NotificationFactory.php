<?php

namespace Database\Factories;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\Priority;
use App\Models\Batch;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'subscriber_id' => 'sub_'.$this->faker->unique()->numberBetween(1, 999999),
            'channel' => Channel::Sms->value,
            'priority' => Priority::Marketing->value,
            'recipient' => '+1555'.$this->faker->numerify('#######'),
            'message' => $this->faker->sentence(),
            'status' => NotificationStatus::Queued->value,
            'attempts' => 0,
            'max_attempts' => 3,
            'dedup_key' => null,
        ];
    }

    public function sms(): static
    {
        return $this->state(fn () => [
            'channel' => Channel::Sms->value,
            'recipient' => '+1555'.$this->faker->numerify('#######'),
        ]);
    }

    public function email(): static
    {
        return $this->state(fn () => [
            'channel' => Channel::Email->value,
            'recipient' => $this->faker->unique()->safeEmail(),
        ]);
    }
}
