<?php

namespace Database\Factories;

use App\Modules\Projects\Enums\ProjectStatus;
use App\Modules\Projects\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        $contract = fake()->randomFloat(2, 5000, 80000);

        return [
            'name' => 'Remodelación '.fake()->words(2, true),
            'client_name' => fake()->name(),
            'location' => fake()->city(),
            'description' => fake()->sentence(10),
            'contract_amount' => $contract,
            'estimated_budget' => round($contract * 0.65, 2),
            'status' => ProjectStatus::Active,
            'started_at' => now()->subDays(10)->toDateString(),
            'estimated_end_at' => now()->addDays(45)->toDateString(),
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => ProjectStatus::Completed,
            'completed_at' => now()->toDateString(),
        ]);
    }
}
