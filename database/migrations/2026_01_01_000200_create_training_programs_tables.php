<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qualifications', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->string('sector', 120)->nullable()->index();
            $table->string('nc_level', 30)->default('NC II');
            $table->unsignedInteger('nominal_hours')->default(118);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 40)->unique();
            $table->string('description')->nullable();
            $table->boolean('is_required_default')->default(true);
            $table->string('allowed_extensions', 100)->default('pdf,jpg,jpeg,png');
            $table->unsignedInteger('max_size_kb')->default(5120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('training_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qualification_id')->constrained('qualifications')->cascadeOnDelete();
            $table->string('code', 50)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_hours')->default(118);
            $table->unsignedInteger('duration_days')->default(15);
            $table->json('delivery_streams')->nullable();
            $table->unsignedInteger('default_capacity')->default(25);
            $table->decimal('estimated_cost_per_batch', 12, 2)->default(0);
            $table->decimal('estimated_cost_per_trainee', 12, 2)->default(0);
            $table->string('status', 40)->default('Draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_remarks')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('program_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_program_id')->constrained('training_programs')->cascadeOnDelete();
            $table->foreignId('document_type_id')->nullable()->constrained('document_types')->nullOnDelete();
            $table->string('requirement_name', 160);
            $table->string('requirement_type', 30)->default('document');
            $table->string('description')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();
        });

        Schema::create('program_approval_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_program_id')->constrained('training_programs')->cascadeOnDelete();
            $table->foreignId('acted_by')->constrained('users')->restrictOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('action', 60);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_approval_histories');
        Schema::dropIfExists('program_requirements');
        Schema::dropIfExists('training_programs');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('qualifications');
    }
};
