<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BatchEnrollment extends Model
{
    protected $fillable = [
        'training_batch_id', 'trainee_profile_id', 'applicant_application_id',
        'enrollment_status', 'enrolled_at', 'completed_at', 'approved_by', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function trainingBatch(): BelongsTo
    {
        return $this->belongsTo(TrainingBatch::class);
    }

    public function traineeProfile(): BelongsTo
    {
        return $this->belongsTo(TraineeProfile::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicantApplication::class, 'applicant_application_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class)->orderBy('attendance_date');
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(TraineeProgress::class)->orderBy('recorded_date');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(TraineeObservation::class)->latest('observation_date');
    }

    public function withdrawal(): HasOne
    {
        return $this->hasOne(TraineeWithdrawal::class);
    }

    public function assessmentReferrals(): HasMany
    {
        return $this->hasMany(AssessmentReferral::class);
    }

    public function latestAtRisk(): HasOne
    {
        return $this->hasOne(AtRiskEvaluation::class)->latestOfMany();
    }

    public function latestAssessmentReadiness(): HasOne
    {
        return $this->hasOne(AssessmentReadinessResult::class)->latestOfMany();
    }
}
