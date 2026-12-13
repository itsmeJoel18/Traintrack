<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_training_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qualification_id')->constrained('qualifications')->cascadeOnDelete();
            $table->string('period_label', 50);
            $table->unsignedSmallInteger('period_year')->index();
            $table->unsignedTinyInteger('period_number')->default(1);
            $table->string('period_type', 30)->default('quarterly')->index();
            $table->unsignedInteger('applicant_count')->default(0);
            $table->unsignedInteger('enrolled_count')->default(0);
            $table->unsignedInteger('completed_count')->default(0);
            $table->unsignedInteger('withdrawn_count')->default(0);
            $table->unsignedInteger('planned_capacity')->default(25);
            $table->string('data_source', 40)->default('actual_tesda');
            $table->boolean('is_demo')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['qualification_id', 'period_type', 'period_year', 'period_number'], 'hist_qual_period_idx');
        });

        Schema::create('forecast_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('value', 200);
            $table->string('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('forecast_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qualification_id')->constrained('qualifications')->cascadeOnDelete();
            $table->foreignId('run_by')->constrained('users')->restrictOnDelete();
            $table->string('period_type', 30)->default('quarterly');
            $table->unsignedInteger('historical_periods_count')->default(0);
            $table->unsignedInteger('horizon_periods')->default(1);
            $table->string('selected_method', 50)->default('naive');
            $table->unsignedInteger('planned_capacity')->default(25);
            $table->boolean('has_insufficient_data')->default(false);
            $table->text('warning_message')->nullable();
            $table->json('parameters')->nullable();
            $table->text('recommendation_summary')->nullable();
            $table->string('status', 30)->default('Completed');
            $table->timestamps();
        });

        Schema::create('forecast_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forecast_run_id')->constrained('forecast_runs')->cascadeOnDelete();
            $table->string('method', 50);
            $table->string('target_period_label', 50);
            $table->decimal('projected_demand', 10, 2)->default(0);
            $table->unsignedInteger('planned_capacity')->default(25);
            $table->decimal('capacity_gap', 10, 2)->default(0);
            $table->decimal('mae', 10, 4)->nullable();
            $table->decimal('mape', 10, 4)->nullable();
            $table->string('mape_note')->nullable();
            $table->boolean('is_supported')->default(true);
            $table->boolean('is_recommended')->default(false);
            $table->text('explanation')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();
        });

        Schema::create('forecast_backtests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forecast_run_id')->constrained('forecast_runs')->cascadeOnDelete();
            $table->string('method', 50);
            $table->string('period_label', 50);
            $table->decimal('actual_value', 10, 2);
            $table->decimal('predicted_value', 10, 2);
            $table->decimal('absolute_error', 10, 4);
            $table->decimal('percentage_error', 10, 4)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_backtests');
        Schema::dropIfExists('forecast_results');
        Schema::dropIfExists('forecast_runs');
        Schema::dropIfExists('forecast_settings');
        Schema::dropIfExists('historical_training_data');
    }
};
