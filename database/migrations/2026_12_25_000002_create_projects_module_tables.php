<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('client_name', 120);
            $table->string('location', 150)->nullable();
            $table->text('description')->nullable();
            $table->decimal('contract_amount', 12, 2)->nullable();
            $table->decimal('estimated_budget', 12, 2)->nullable();
            $table->string('status', 20)->default('draft');
            $table->date('started_at')->nullable();
            $table->date('estimated_end_at')->nullable();
            $table->date('completed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('status');
            $table->index('client_name');
            $table->index('created_at');
        });

        Schema::create('project_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('extra_date');
            $table->string('description', 255);
            $table->decimal('amount', 12, 2);
            $table->boolean('is_approved')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'is_approved']);
        });

        Schema::create('project_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('expense_date');
            $table->string('category', 40);
            $table->string('description', 255);
            $table->decimal('amount', 12, 2);
            $table->text('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'expense_date']);
            $table->index('category');
        });

        Schema::create('project_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('payment_date');
            $table->string('concept', 150);
            $table->decimal('amount', 12, 2);
            $table->string('method', 30)->default('cash');
            $table->text('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'payment_date']);
        });

        Schema::create('project_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('entry_date');
            $table->string('type', 30)->default('note');
            $table->text('content');
            $table->timestamps();

            $table->index(['project_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_notes');
        Schema::dropIfExists('project_payments');
        Schema::dropIfExists('project_expenses');
        Schema::dropIfExists('project_extras');
        Schema::dropIfExists('projects');
    }
};
