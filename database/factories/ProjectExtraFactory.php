<?php

namespace Database\Factories;

use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectExtra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectExtra>
 */
class ProjectExtraFactory extends Factory
{
    protected $model = ProjectExtra::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'extra_date' => now()->toDateString(),
            'description' => fake()->sentence(4),
            'amount' => fake()->randomFloat(2, 150, 5000),
            'is_approved' => true,
            'notes' => null,
        ];
    }
}
