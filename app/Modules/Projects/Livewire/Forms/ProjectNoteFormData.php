<?php

namespace App\Modules\Projects\Livewire\Forms;

use App\Modules\Projects\Enums\ProjectNoteType;
use App\Modules\Projects\Models\ProjectNote;
use Illuminate\Validation\Rule;
use Livewire\Form;

class ProjectNoteFormData extends Form
{
    public string $entry_date = '';

    public string $type = 'note';

    public string $content = '';

    public function resetForCreate(): void
    {
        $this->reset();
        $this->entry_date = now()->format('Y-m-d');
        $this->type = ProjectNoteType::Note->value;
    }

    public function fillFromModel(ProjectNote $note): void
    {
        $this->entry_date = $note->entry_date->format('Y-m-d');
        $this->type = $note->type->value;
        $this->content = $note->content;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'entry_date' => ['required', 'date'],
            'type' => ['required', Rule::in(ProjectNoteType::values())],
            'content' => ['required', 'string', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entry_date.required' => 'La fecha es obligatoria.',
            'content.required' => 'El contenido de la nota es obligatorio.',
        ];
    }
}
