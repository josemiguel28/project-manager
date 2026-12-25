<?php

namespace Database\Factories;

use App\Modules\Projects\Enums\ProjectNoteType;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectNote>
 */
class ProjectNoteFactory extends Factory
{
    protected $model = ProjectNote::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'entry_date' => now()->toDateString(),
            'type' => ProjectNoteType::Note,
            'content' => fake()->sentence(12),
        ];
    }
}
