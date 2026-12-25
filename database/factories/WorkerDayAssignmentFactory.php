<?php

namespace Database\Factories;

use App\Modules\Payroll\Models\WorkerDayAssignment;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerDayAssignment>
 */
class WorkerDayAssignmentFactory extends Factory
{
    protected $model = WorkerDayAssignment::class;

    public function definition(): array
    {
        return [
            'worker_week_entry_id' => WorkerWeekEntry::factory(),
            'work_date' => now()->toDateString(),
            'assignment_notes' => fake()->sentence(4),
        ];
    }
}
