<?php

namespace Database\Factories;

use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Reserva sin seguro ni extras: total = días × tarifa diaria del coche.
 *
 * @extends Factory<Rental>
 */
class RentalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'car_id'      => Car::factory(),
            'customer_id' => User::factory(),
            'start_date'  => now()->addDays(10)->toDateString(),
            'end_date'    => now()->addDays(12)->toDateString(),
            'status'      => 'requested',
        ];
    }

    // Completa sucursales, días e importes a partir del coche y las fechas
    public function configure(): static
    {
        return $this->afterMaking(function (Rental $rental) {
            $car = $rental->car;

            $rental->pickup_branch_id ??= $car->branch_id;
            $rental->return_branch_id ??= $car->branch_id;
            $rental->days = $rental->start_date->diffInDays($rental->end_date) + 1;

            if ($rental->daily_rate === null) {
                $rental->daily_rate  = $car->daily_rate;
                $rental->base_amount = round((float) $car->daily_rate * $rental->days, 2);
                $rental->total_price = $rental->base_amount;
            }

            $rental->deposit_amount ??= $car->deposit;
        });
    }

    public function between(string $start, string $end): static
    {
        return $this->state(fn () => ['start_date' => $start, 'end_date' => $end]);
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
