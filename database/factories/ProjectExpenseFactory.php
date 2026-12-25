<?php

namespace Database\Factories;

use App\Modules\Projects\Enums\ProjectExpenseCategory;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectExpense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectExpense>
 */
class ProjectExpenseFactory extends Factory
{
    protected $model = ProjectExpense::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'expense_date' => now()->toDateString(),
            'category' => fake()->randomElement(ProjectExpenseCategory::cases()),
            'description' => fake()->sentence(4),
            'amount' => fake()->randomFloat(2, 50, 2500),
            'reference' => null,
            'notes' => null,
        ];
    }
}
