<?php

namespace Database\Factories;

use App\Enums\OperationStatuses;
use App\Enums\ServerOperationTypes;
use App\Models\ServerOperation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServerOperation>
 */
class ServerOperationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ServerOperationTypes::BACKUP,
            'status' => OperationStatuses::PENDING,
        ];
    }

    public function running(): static
    {
        return $this->state(['status' => OperationStatuses::RUNNING, 'started_at' => now()]);
    }

    public function succeeded(): static
    {
        return $this->state(['status' => OperationStatuses::SUCCEEDED, 'started_at' => now()->subMinute(), 'finished_at' => now()]);
    }
}
