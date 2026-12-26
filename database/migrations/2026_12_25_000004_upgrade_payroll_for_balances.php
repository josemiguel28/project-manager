<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_weeks', function (Blueprint $table) {
            $table->boolean('is_closed')->default(false)->after('notes');
            $table->date('closed_at')->nullable()->after('is_closed');
        });

        Schema::table('worker_day_assignments', function (Blueprint $table) {
            $table->dropUnique(['worker_week_entry_id', 'work_date']);

            $table->string('entry_type', 20)->default('work')->after('work_date');
            $table->string('category', 40)->nullable()->after('entry_type');
            $table->decimal('amount', 10, 2)->nullable()->after('assignment_notes');
            $table->boolean('receipt_pending')->default(false)->after('amount');

            $table->index(['worker_week_entry_id', 'work_date']);
            $table->index('receipt_pending');
        });

        Schema::create('worker_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_week_entry_id')->constrained()->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 10, 2);
            $table->string('method', 30)->default('cash');
            $table->text('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['worker_week_entry_id', 'payment_date']);
        });

        // Migrar registros previos pagados a worker_payments y marcar notas de 'refund' para revisión
        $now = now();
        $entries = DB::table('worker_week_entries')
            ->join('work_weeks', 'work_weeks.id', '=', 'worker_week_entries.work_week_id')
            ->select([
                'worker_week_entries.id',
                'worker_week_entries.base_pay',
                'worker_week_entries.extra_amount',
                'worker_week_entries.payment_status',
                'worker_week_entries.payment_notes',
                'worker_week_entries.paid_at',
                'work_weeks.end_date',
            ])
            ->orderBy('worker_week_entries.id')
            ->get();

        foreach ($entries as $entry) {
            $total = (float) ($entry->base_pay ?? 0) + (float) ($entry->extra_amount ?? 0);

            if ($entry->payment_status === 'paid' && $total > 0) {
                DB::table('worker_payments')->insert([
                    'worker_week_entry_id' => $entry->id,
                    'payment_date' => $entry->paid_at ?: $entry->end_date,
                    'amount' => $total,
                    'method' => 'other',
                    'reference' => null,
                    'notes' => 'Migrado automáticamente (estado previo: Pagado)',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } elseif ($entry->payment_status === 'refund') {
                $existingNote = trim((string) ($entry->payment_notes ?? ''));
                $tag = '[Revisar: estado previo Devolución]';
                if (! str_contains($existingNote, $tag)) {
                    $newNote = trim($existingNote !== '' ? "{$existingNote} {$tag}" : $tag);
                    DB::table('worker_week_entries')
                        ->where('id', $entry->id)
                        ->update(['payment_notes' => $newNote]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_payments');

        Schema::table('worker_day_assignments', function (Blueprint $table) {
            $table->dropIndex(['worker_week_entry_id', 'work_date']);
            $table->dropIndex(['receipt_pending']);
            $table->dropColumn(['entry_type', 'category', 'amount', 'receipt_pending']);
            $table->unique(['worker_week_entry_id', 'work_date']);
        });

        Schema::table('work_weeks', function (Blueprint $table) {
            $table->dropColumn(['is_closed', 'closed_at']);
        });
    }
};
