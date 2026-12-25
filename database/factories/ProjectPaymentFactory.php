<?php

namespace Database\Factories;

use App\Modules\Projects\Enums\ProjectPaymentMethod;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectPayment>
 */
class ProjectPaymentFactory extends Factory
{
    protected $model = ProjectPayment::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'payment_date' => now()->toDateString(),
            'concept' => 'Anticipo',
            'amount' => fake()->randomFloat(2, 500, 10000),
            'method' => ProjectPaymentMethod::Transfer,
            'reference' => null,
            'notes' => null,
        ];
    }
}
