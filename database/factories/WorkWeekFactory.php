<?php

namespace Database\Factories;

use App\Modules\Payroll\Models\WorkWeek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkWeek>
 */
class WorkWeekFactory extends Factory
{
    protected $model = WorkWeek::class;

    public function definition(): array
    {
        $start = now()->startOfWeek()->subWeeks(fake()->unique()->numberBetween(1, 50));

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $start->addDays(6)->toDateString(),
            'notes' => fake()->boolean(40) ? fake()->sentence() : null,
        ];
    }
}
