<?php

namespace App\Modules\Payroll\Livewire\Weeks;

use App\Modules\Payroll\Services\PayrollService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Livewire\Attributes\On;
use Livewire\Component;

class WeekForm extends Component
{
    public bool $showModal = false;

    public string $start_date = '';

    public string $end_date = '';

    public string $notes = '';

    #[On('open-week-create-modal')]
    public function openCreate(): void
    {
        $this->start_date = '';
        $this->end_date = '';
        $this->notes = '';
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(PayrollService $service): void
    {
        $this->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'start_date.required' => 'La fecha de inicio es obligatoria.',
            'start_date.date' => 'La fecha de inicio no es válida.',
            'end_date.required' => 'La fecha de fin es obligatoria.',
            'end_date.date' => 'La fecha de fin no es válida.',
            'end_date.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ]);

        $dayCount = CarbonImmutable::parse($this->start_date)->diffInDays(CarbonImmutable::parse($this->end_date)) + 1;

        if ($dayCount > PayrollService::MAX_WEEK_DAYS) {
            $this->addError('end_date', 'El rango no puede superar '.PayrollService::MAX_WEEK_DAYS.' días.');

            return;
        }

        if ($service->weekHasOverlap($this->start_date, $this->end_date)) {
            $this->addError('start_date', 'Ya existe una semana con un rango de fechas solapado.');

            return;
        }

        $service->createWeek([
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'notes' => $this->notes,
        ]);

        $this->showModal = false;
        $this->resetValidation();
        $this->dispatch('week-saved');
        Flux::toast(variant: 'success', text: 'Semana creada.');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function render()
    {
        return view('payroll::weeks.form');
    }
}
