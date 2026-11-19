<?php

namespace Database\Factories;

use App\Models\Car;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrder>
 */
class WorkOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'car_id'         => Car::factory(),
            'reported_by_id' => User::factory()->state(['rol' => User::MECHANIC]),
            'type'           => $this->faker->randomElement(array_keys(WorkOrder::TYPES)),
            'description'    => $this->faker->sentence(),
            'status'         => 'open',
            'start_date'     => now()->addDays(3)->toDateString(),
            'end_date'       => now()->addDays(5)->toDateString(),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => 'completed', 'completed_at' => now()]);
    }
}
