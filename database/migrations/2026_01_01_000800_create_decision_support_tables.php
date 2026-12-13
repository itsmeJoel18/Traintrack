<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eligibility_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qualification_id')->nullable()->constrained('qualifications')->cascadeOnDelete();
            $table->string('rule_code', 50)->unique();
            $table->string('rule_name', 150);
            $table->string('rule_type', 40);
            $table->json('rule_config')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->boolean('is_active')->default(true);
            $table->boolean('pending_tesda_confirmation')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('eligibility_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_application_id')->constrained('applicant_applications')->cascadeOnDelete();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30);
            $table->json('passed_rules')->nullable();
            $table->json('failed_rules')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();
        });

        Schema::create('duplicate_detection_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->foreignId('matched_applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->decimal('similarity_score', 6, 4);
            $table->json('matched_fields')->nullable();
            $table->string('status', 30)->default('Flagged')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_remarks')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('seat_allocation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_by')->constrained('users')->restrictOnDelete();
            $table->string('run_code', 50)->unique();
            $table->string('algorithm', 40)->default('gale_shapley');
            $table->unsignedInteger('eligible_count')->default(0);
            $table->unsignedInteger('allocated_count')->default(0);
            $table->unsignedInteger('waitlisted_count')->default(0);
            $table->unsignedInteger('unallocated_count')->default(0);
            $table->boolean('blocking_pairs_checked')->default(true);
            $table->unsignedInteger('blocking_pairs_found')->default(0);
            $table->json('parameters')->nullable();
            $table->text('summary')->nullable();
            $table->string('status', 30)->default('Draft Recommendation');
            $table->timestamps();
        });

        Schema::create('seat_allocation_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seat_allocation_run_id')->constrained('seat_allocation_runs')->cascadeOnDelete();
            $table->foreignId('applicant_application_id')->constrained('applicant_applications')->cascadeOnDelete();
            $table->foreignId('training_batch_id')->nullable()->constrained('training_batches')->nullOnDelete();
            $table->string('recommendation', 30);
            $table->unsignedTinyInteger('preference_rank')->nullable();
            $table->decimal('score', 8, 4)->nullable();
            $table->text('explanation')->nullable();
            $table->string('staff_decision', 30)->default('Pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('override_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('scheduling_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_program_id')->constrained('training_programs')->cascadeOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('trainers')->nullOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('schedule_preference', 30)->default('weekday');
            $table->date('proposed_start_date');
            $table->date('calculated_end_date');
            $table->json('session_days')->nullable();
            $table->time('daily_start_time');
            $table->time('daily_end_time');
            $table->string('room_name', 100)->nullable();
            $table->boolean('has_conflicts')->default(false);
            $table->json('conflicts')->nullable();
            $table->text('explanation')->nullable();
            $table->string('status', 30)->default('Recommended');
            $table->timestamps();
        });

        Schema::create('at_risk_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_enrollment_id')->constrained('batch_enrollments')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('risk_level', 30);
            $table->decimal('attendance_percentage', 5, 2)->default(100);
            $table->unsignedInteger('absences_count')->default(0);
            $table->decimal('pace_index', 6, 3)->nullable();
            $table->json('reasons')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();
        });

        Schema::create('assessment_readiness_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_enrollment_id')->constrained('batch_enrollments')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('readiness_status', 50);
            $table->json('criteria_breakdown')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();
        });

        Schema::create('course_priority_criteria', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->string('description')->nullable();
            $table->string('direction', 20)->default('benefit');
            $table->decimal('weight', 8, 6)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('course_priority_rankings', function (Blueprint $table) {
            $table->id();
            $table->string('run_code', 50)->index();
            $table->foreignId('training_program_id')->constrained('training_programs')->cascadeOnDelete();
            $table->foreignId('run_by')->constrained('users')->restrictOnDelete();
            $table->json('pairwise_matrix')->nullable();
            $table->json('ahp_weights')->nullable();
            $table->decimal('consistency_index', 8, 6)->default(0);
            $table->decimal('consistency_ratio', 8, 6)->default(0);
            $table->boolean('is_consistent')->default(true);
            $table->json('criteria_values')->nullable();
            $table->decimal('ideal_best_distance', 10, 6)->default(0);
            $table->decimal('ideal_worst_distance', 10, 6)->default(0);
            $table->decimal('closeness_coefficient', 10, 6)->default(0);
            $table->unsignedInteger('rank_position')->default(1);
            $table->text('explanation')->nullable();
            $table->timestamps();
        });

        Schema::create('community_training_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 50)->unique();
            $table->string('barangay_or_org', 180);
            $table->string('contact_person', 140);
            $table->string('contact_number', 40)->nullable();
            $table->foreignId('qualification_id')->constrained('qualifications')->cascadeOnDelete();
            $table->unsignedInteger('requested_participants')->default(25);
            $table->string('preferred_schedule', 80)->nullable();
            $table->text('justification')->nullable();
            $table->string('status', 30)->default('Submitted')->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('community_request_rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_training_request_id')->constrained('community_training_requests')->cascadeOnDelete();
            $table->foreignId('run_by')->constrained('users')->restrictOnDelete();
            $table->decimal('priority_score', 8, 4)->default(0);
            $table->unsignedInteger('rank_position')->default(1);
            $table->json('criteria_breakdown')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_request_rankings');
        Schema::dropIfExists('community_training_requests');
        Schema::dropIfExists('course_priority_rankings');
        Schema::dropIfExists('course_priority_criteria');
        Schema::dropIfExists('assessment_readiness_results');
        Schema::dropIfExists('at_risk_evaluations');
        Schema::dropIfExists('scheduling_recommendations');
        Schema::dropIfExists('seat_allocation_results');
        Schema::dropIfExists('seat_allocation_runs');
        Schema::dropIfExists('duplicate_detection_results');
        Schema::dropIfExists('eligibility_evaluations');
        Schema::dropIfExists('eligibility_rules');
    }
};
