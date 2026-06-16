<?php

namespace Database\Factories;

use App\Enums\Channel;
use App\Enums\Priority;
use App\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    protected $model = Batch::class;

    public function definition(): array
    {
        return [
            'channel' => Channel::Sms->value,
            'priority' => Priority::Marketing->value,
            'message' => $this->faker->sentence(),
            'idempotency_key' => null,
            'total_recipients' => 1,
        ];
    }
}
