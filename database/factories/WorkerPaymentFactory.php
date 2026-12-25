<?php

namespace Database\Factories;

use App\Modules\Payroll\Enums\PayrollPaymentMethod;
use App\Modules\Payroll\Models\WorkerPayment;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerPayment>
 */
class WorkerPaymentFactory extends Factory
{
    protected $model = WorkerPayment::class;

    public function definition(): array
    {
        return [
            'worker_week_entry_id' => WorkerWeekEntry::factory(),
            'payment_date' => now()->toDateString(),
            'amount' => 500.00,
            'method' => PayrollPaymentMethod::Cash->value,
            'reference' => null,
            'notes' => null,
        ];
    }
}
