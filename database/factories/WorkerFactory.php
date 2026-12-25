<?php

namespace Database\Factories;

use App\Modules\Payroll\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Worker>
 */
class WorkerFactory extends Factory
{
    protected $model = Worker::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'base_weekly_pay' => fake()->boolean(70) ? fake()->randomFloat(2, 500, 1500) : null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
