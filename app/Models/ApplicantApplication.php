<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApplicantApplication extends Model
{
    public const STATUSES = [
        'Draft',
        'Submitted',
        'Under Review',
        'Requirements Incomplete',
        'Verified',
        'Eligible',
        'Approved',
        'Waitlisted',
        'Rejected',
        'Withdrawn',
    ];

    protected $fillable = [
        'application_number', 'applicant_id', 'training_program_id', 'training_batch_id',
        'second_choice_program_id', 'third_choice_program_id',
        'schedule_preference', 'delivery_stream_preference', 'application_source',
        'status', 'submitted_at', 'stage_entered_at', 'reviewed_by', 'review_remarks',
        'priority_score', 'encoded_by',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'stage_entered_at' => 'datetime',
            'priority_score' => 'decimal:4',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class);
    }

    public function secondChoiceProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class, 'second_choice_program_id');
    }

    public function thirdChoiceProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class, 'third_choice_program_id');
    }

    public function trainingBatch(): BelongsTo
    {
        return $this->belongsTo(TrainingBatch::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function encoder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encoded_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TraineeDocument::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class)->latest();
    }

    public function eligibilityEvaluations(): HasMany
    {
        return $this->hasMany(EligibilityEvaluation::class)->latest();
    }

    public function latestEligibility(): HasOne
    {
        return $this->hasOne(EligibilityEvaluation::class)->latestOfMany();
    }

    public function enrollment(): HasOne
    {
        return $this->hasOne(BatchEnrollment::class);
    }

    public function waitlistEntry(): HasOne
    {
        return $this->hasOne(BatchWaitlist::class)->latestOfMany();
    }

    public function daysInCurrentStage(): int
    {
        $since = $this->stage_entered_at ?? $this->updated_at ?? $this->created_at;

        return $since ? (int) $since->diffInDays(now()) : 0;
    }
}
