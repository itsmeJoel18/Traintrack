<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('fiscal_year')->index();
            $table->string('budget_code', 50)->unique();
            $table->string('title', 180);
            $table->foreignId('qualification_id')->nullable()->constrained('qualifications')->nullOnDelete();
            $table->foreignId('training_batch_id')->nullable()->constrained('training_batches')->nullOnDelete();
            $table->decimal('total_budget', 14, 2)->default(0);
            $table->decimal('allocated_amount', 14, 2)->default(0);
            $table->boolean('cost_basis_confirmed')->default(false);
            $table->string('status', 30)->default('Active')->index();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('budget_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_budget_id')->constrained('training_budgets')->cascadeOnDelete();
            $table->foreignId('training_batch_id')->nullable()->constrained('training_batches')->nullOnDelete();
            $table->string('transaction_type', 30)->default('Expense');
            $table->string('category', 80);
            $table->decimal('amount', 14, 2);
            $table->date('transaction_date')->index();
            $table->string('reference_no', 80)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('accomplishment_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_code', 50)->unique();
            $table->string('title', 180);
            $table->date('period_start');
            $table->date('period_end');
            $table->foreignId('qualification_id')->nullable()->constrained('qualifications')->nullOnDelete();
            $table->foreignId('training_batch_id')->nullable()->constrained('training_batches')->nullOnDelete();
            $table->json('metrics')->nullable();
            $table->text('summary')->nullable();
            $table->foreignId('generated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('report_type', 60);
            $table->string('format', 15);
            $table->json('filters')->nullable();
            $table->string('file_name', 180);
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50)->index();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->string('value_type', 20)->default('string');
            $table->string('label', 150);
            $table->text('description')->nullable();
            $table->boolean('pending_tesda_confirmation')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('module', 80)->index();
            $table->string('record_reference', 100)->nullable()->index();
            $table->json('previous_value')->nullable();
            $table->json('new_value')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('data_quality_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_by')->constrained('users')->restrictOnDelete();
            $table->decimal('overall_score', 5, 2)->default(100);
            $table->unsignedInteger('total_checks')->default(0);
            $table->unsignedInteger('passed_checks')->default(0);
            $table->unsignedInteger('issues_count')->default(0);
            $table->json('findings')->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();
        });

        Schema::create('ml_readiness_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluated_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('historical_records_count')->default(0);
            $table->unsignedInteger('completed_batches_count')->default(0);
            $table->unsignedInteger('applicant_records_count')->default(0);
            $table->unsignedInteger('forecast_periods_count')->default(0);
            $table->decimal('missing_value_percentage', 5, 2)->default(0);
            $table->decimal('data_completeness_score', 5, 2)->default(0);
            $table->decimal('consistency_score', 5, 2)->default(0);
            $table->decimal('readiness_score', 5, 2)->default(0);
            $table->boolean('meets_threshold')->default(false);
            $table->json('threshold_config')->nullable();
            $table->json('recommendations')->nullable();
            $table->timestamps();
        });

        Schema::create('algorithm_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('algorithm_key', 60)->unique();
            $table->string('name', 120);
            $table->json('parameters')->nullable();
            $table->text('description')->nullable();
            $table->boolean('pending_tesda_confirmation')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('algorithm_override_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('algorithm_name', 80)->index();
            $table->string('record_type', 80);
            $table->unsignedBigInteger('record_id');
            $table->string('recommended_action', 120);
            $table->string('overridden_action', 120);
            $table->text('reason');
            $table->json('context')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('algorithm_override_logs');
        Schema::dropIfExists('algorithm_configurations');
        Schema::dropIfExists('ml_readiness_records');
        Schema::dropIfExists('data_quality_checks');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('report_exports');
        Schema::dropIfExists('accomplishment_reports');
        Schema::dropIfExists('budget_transactions');
        Schema::dropIfExists('training_budgets');
    }
};
