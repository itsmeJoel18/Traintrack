<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssessmentReferral extends Model
{
    protected $fillable = [
        'batch_enrollment_id', 'trainee_profile_id', 'training_batch_id', 'qualification_id',
        'referral_code', 'referred_date', 'assessment_center', 'scheduled_date',
        'status', 'referred_by', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'referred_date' => 'date',
            'scheduled_date' => 'date',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(BatchEnrollment::class, 'batch_enrollment_id');
    }

    public function traineeProfile(): BelongsTo
    {
        return $this->belongsTo(TraineeProfile::class);
    }

    public function trainingBatch(): BelongsTo
    {
        return $this->belongsTo(TrainingBatch::class);
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function result(): HasOne
    {
        return $this->hasOne(AssessmentResult::class);
    }
}
