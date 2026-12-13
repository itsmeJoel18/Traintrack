<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('applicant_code', 40)->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->string('suffix', 20)->nullable();
            $table->date('birth_date')->nullable()->index();
            $table->string('sex', 20)->nullable();
            $table->string('civil_status', 30)->nullable();
            $table->string('email', 150)->nullable()->index();
            $table->string('phone', 30)->nullable()->index();
            $table->string('address')->nullable();
            $table->string('barangay', 100)->nullable();
            $table->string('municipality', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('highest_education', 100)->nullable();
            $table->string('employment_status', 60)->nullable();
            $table->string('emergency_contact_name', 120)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('normalized_name', 200)->index();
            $table->boolean('is_walk_in')->default(false);
            $table->timestamps();
        });

        Schema::create('applicant_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_number', 50)->unique();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->foreignId('training_program_id')->constrained('training_programs')->cascadeOnDelete();
            $table->foreignId('training_batch_id')->nullable()->constrained('training_batches')->nullOnDelete();
            $table->foreignId('second_choice_program_id')->nullable()->constrained('training_programs')->nullOnDelete();
            $table->foreignId('third_choice_program_id')->nullable()->constrained('training_programs')->nullOnDelete();
            $table->string('schedule_preference', 20)->default('weekday');
            $table->string('delivery_stream_preference', 40)->nullable();
            $table->string('application_source', 20)->default('online');
            $table->string('status', 40)->default('Submitted')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('stage_entered_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_remarks')->nullable();
            $table->decimal('priority_score', 8, 4)->nullable();
            $table->foreignId('encoded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['training_program_id', 'status'], 'app_prog_status_idx');
        });

        Schema::create('trainee_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->unique()->constrained('applicants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trainee_number', 50)->unique();
            $table->string('status', 30)->default('Active')->index();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('trainee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_application_id')->constrained('applicant_applications')->cascadeOnDelete();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types')->restrictOnDelete();
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('status', 30)->default('Pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('remarks')->nullable();
            $table->json('status_history')->nullable();
            $table->timestamps();
        });

        Schema::create('application_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_application_id')->constrained('applicant_applications')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('batch_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->foreignId('trainee_profile_id')->constrained('trainee_profiles')->cascadeOnDelete();
            $table->foreignId('applicant_application_id')->nullable()->constrained('applicant_applications')->nullOnDelete();
            $table->string('enrollment_status', 30)->default('Enrolled')->index();
            $table->timestamp('enrolled_at');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['training_batch_id', 'trainee_profile_id'], 'batch_trainee_unique');
        });

        Schema::create('batch_waitlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_batch_id')->constrained('training_batches')->cascadeOnDelete();
            $table->foreignId('applicant_application_id')->constrained('applicant_applications')->cascadeOnDelete();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(1);
            $table->string('status', 30)->default('Waiting')->index();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('promoted_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['training_batch_id', 'applicant_application_id'], 'batch_waitlist_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_waitlists');
        Schema::dropIfExists('batch_enrollments');
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('trainee_documents');
        Schema::dropIfExists('trainee_profiles');
        Schema::dropIfExists('applicant_applications');
        Schema::dropIfExists('applicants');
    }
};
