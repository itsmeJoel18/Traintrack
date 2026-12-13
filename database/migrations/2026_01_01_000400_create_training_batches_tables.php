<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 50)->unique();
            $table->foreignId('training_program_id')->constrained('training_programs')->cascadeOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('trainers')->nullOnDelete();
            $table->string('delivery_stream', 40)->default('Institution-Based');
            $table->string('schedule_type', 20)->default('weekday');
            $table->json('session_days')->nullable();
            $table->time('daily_start_time')->default('08:00:00');
            $table->time('daily_end_time')->default('17:00:00');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('room_name', 100)->nullable();
            $table->unsignedInteger('max_capacity')->default(25);
            $table->string('status', 40)->default('Draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_remarks')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->index(['start_date', 'end_date'], 'batch_dates_idx');
        });

        Schema::create('batch_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->unsignedInteger('session_number');
            $table->date('session_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('topic', 180)->nullable();
            $table->string('room_name', 100)->nullable();
            $table->string('status', 30)->default('Scheduled');
            $table->timestamps();
        });

        Schema::create('trainer_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->string('role', 40)->default('Lead Trainer');
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->string('status', 30)->default('Active');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('batch_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_status_histories');
        Schema::dropIfExists('trainer_assignments');
        Schema::dropIfExists('batch_schedules');
        Schema::dropIfExists('training_batches');
    }
};
