<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('employee_code', 40)->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->string('email', 150)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('specialization', 160)->nullable();
            $table->string('employment_type', 40)->default('Full-Time');
            $table->string('status', 30)->default('Active')->index();
            $table->text('bio')->nullable();
            $table->timestamps();
        });

        Schema::create('trainer_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->string('credential_type', 80);
            $table->string('credential_number', 100)->nullable();
            $table->string('issuing_body', 120)->default('TESDA');
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status', 30)->default('Valid');
            $table->timestamps();
        });

        Schema::create('trainer_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->foreignId('qualification_id')->constrained('qualifications')->cascadeOnDelete();
            $table->string('nttc_number', 100)->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamps();
            $table->unique(['trainer_id', 'qualification_id'], 'trainer_qual_unique');
        });

        Schema::create('trainer_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->string('day_of_week', 20);
            $table->time('start_time')->default('08:00:00');
            $table->time('end_time')->default('17:00:00');
            $table->string('schedule_type', 20)->default('weekday');
            $table->boolean('is_available')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['trainer_id', 'day_of_week'], 'trainer_avail_day_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_availability');
        Schema::dropIfExists('trainer_qualifications');
        Schema::dropIfExists('trainer_credentials');
        Schema::dropIfExists('trainers');
    }
};
