<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->text('gmail_link')->nullable()->change();
            $table->text('invoice_link')->nullable()->change();

            $table->index('status');
            $table->index('day_done');
            $table->index('store_number');
            $table->index('site');
            $table->index('assigned_name');
        });

        Schema::table('workers', function (Blueprint $table) {
            $table->softDeletes();

            $table->index('is_active');
            $table->index('name');
        });

        Schema::table('work_weeks', function (Blueprint $table) {
            $table->index('start_date');
            $table->index('end_date');
        });

        Schema::table('worker_week_entries', function (Blueprint $table) {
            $table->json('extra_categories')->nullable()->after('extra_amount');
            $table->unique(['work_week_id', 'worker_id']);
            $table->index('payment_status');
        });

        DB::table('worker_week_entries')
            ->select(['id', 'extra_notes'])
            ->whereNotNull('extra_notes')
            ->orderBy('id')
            ->chunk(100, function ($entries) {
                foreach ($entries as $entry) {
                    $decoded = json_decode((string) $entry->extra_notes, true);

                    if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded) || ! array_key_exists('categories', $decoded)) {
                        continue;
                    }

                    $categories = array_values(array_filter(
                        is_array($decoded['categories'] ?? null) ? $decoded['categories'] : [],
                        'is_string',
                    ));
                    $note = trim((string) ($decoded['note'] ?? ''));

                    DB::table('worker_week_entries')
                        ->where('id', $entry->id)
                        ->update([
                            'extra_categories' => $categories !== [] ? json_encode($categories, JSON_UNESCAPED_UNICODE) : null,
                            'extra_notes' => $note !== '' ? $note : null,
                        ]);
                }
            });

        Schema::table('worker_week_entries', function (Blueprint $table) {
            $table->dropForeign(['worker_id']);
            $table->foreign('worker_id')->references('id')->on('workers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('worker_week_entries', function (Blueprint $table) {
            $table->dropForeign(['worker_id']);
            $table->foreign('worker_id')->references('id')->on('workers')->cascadeOnDelete();
        });

        DB::table('worker_week_entries')
            ->select(['id', 'extra_categories', 'extra_notes'])
            ->whereNotNull('extra_categories')
            ->orderBy('id')
            ->chunk(100, function ($entries) {
                foreach ($entries as $entry) {
                    $categories = json_decode((string) $entry->extra_categories, true) ?? [];
                    $note = (string) ($entry->extra_notes ?? '');

                    DB::table('worker_week_entries')
                        ->where('id', $entry->id)
                        ->update([
                            'extra_notes' => json_encode([
                                'categories' => $categories,
                                'note' => $note,
                            ], JSON_UNESCAPED_UNICODE),
                        ]);
                }
            });

        Schema::table('worker_week_entries', function (Blueprint $table) {
            $table->dropUnique(['work_week_id', 'worker_id']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn('extra_categories');
        });

        Schema::table('work_weeks', function (Blueprint $table) {
            $table->dropIndex(['start_date']);
            $table->dropIndex(['end_date']);
        });

        Schema::table('workers', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['name']);
            $table->dropSoftDeletes();
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['day_done']);
            $table->dropIndex(['store_number']);
            $table->dropIndex(['site']);
            $table->dropIndex(['assigned_name']);

            $table->string('gmail_link')->nullable()->change();
            $table->string('invoice_link')->nullable()->change();
        });
    }
};
