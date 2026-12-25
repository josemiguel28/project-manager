<?php

namespace Database\Factories;

use App\Modules\Payroll\Enums\PaymentStatus;
use App\Modules\Payroll\Models\Worker;
use App\Modules\Payroll\Models\WorkerWeekEntry;
use App\Modules\Payroll\Models\WorkWeek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerWeekEntry>
 */
class WorkerWeekEntryFactory extends Factory
{
    protected $model = WorkerWeekEntry::class;

    public function definition(): array
    {
        $status = PaymentStatus::Pending;

        return [
            'work_week_id' => WorkWeek::factory(),
            'worker_id' => Worker::factory(),
            'base_pay' => 1000.00,
            'extra_amount' => null,
            'extra_categories' => null,
            'extra_notes' => null,
            'payment_status' => $status,
            'payment_notes' => null,
            'paid_at' => null,
        ];
    }
}
