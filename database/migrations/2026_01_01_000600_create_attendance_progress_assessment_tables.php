<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->foreignId('batch_enrollment_id')->constrained('batch_enrollments')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->date('attendance_date')->index();
            $table->string('status', 20)->default('Present')->index();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['batch_enrollment_id', 'attendance_date'], 'att_enrollment_date_unique');
        });

        Schema::create('trainee_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_enrollment_id')->constrained('batch_enrollments')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->date('recorded_date')->index();
            $table->decimal('expected_percentage', 5, 2)->default(0);
            $table->decimal('actual_percentage', 5, 2)->default(0);
            $table->unsignedInteger('competencies_completed')->default(0);
            $table->unsignedInteger('total_competencies')->default(0);
            $table->decimal('pace_index', 6, 3)->default(1.000);
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('trainee_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_enrollment_id')->constrained('batch_enrollments')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('trainers')->nullOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->date('observation_date');
            $table->string('category', 40)->default('Performance');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('notes');
            $table->timestamps();
        });

        Schema::create('trainee_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_enrollment_id')->constrained('batch_enrollments')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->date('withdrawal_date');
            $table->string('reason_category', 80);
            $table->text('reason_details')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('assessment_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_enrollment_id')->constrained('batch_enrollments')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->foreignId('qualification_id')->constrained('qualifications')->cascadeOnDelete();
            $table->string('referral_code', 50)->unique();
            $table->date('referred_date');
            $table->string('assessment_center', 180)->nullable();
            $table->date('scheduled_date')->nullable();
            $table->string('status', 30)->default('Referred')->index();
            $table->foreignId('referred_by')->constrained('users')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_referral_id')->constrained('assessment_referrals')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->date('assessment_date');
            $table->string('assessor_name', 140)->nullable();
            $table->string('outcome', 40)->default('Pending')->index();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('certification_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_result_id')->nullable()->constrained('assessment_results')->nullOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->foreignId('qualification_id')->constrained('qualifications')->cascadeOnDelete();
            $table->string('certificate_number', 80)->nullable()->unique();
            $table->string('certificate_type', 20)->default('NC II');
            $table->string('status', 30)->default('Pending')->index();
            $table->date('issued_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certification_records');
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessment_referrals');
        Schema::dropIfExists('trainee_withdrawals');
        Schema::dropIfExists('trainee_observations');
        Schema::dropIfExists('trainee_progress');
        Schema::dropIfExists('attendance_records');
    }
};
