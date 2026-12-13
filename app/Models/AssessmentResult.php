<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssessmentResult extends Model
{
    protected $fillable = [
        'assessment_referral_id', 'trainee_profile_id', 'assessment_date',
        'assessor_name', 'outcome', 'score', 'remarks', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'score' => 'decimal:2',
        ];
    }

    public function referral(): BelongsTo
    {
        return $this->belongsTo(AssessmentReferral::class, 'assessment_referral_id');
    }

    public function traineeProfile(): BelongsTo
    {
        return $this->belongsTo(TraineeProfile::class);
    }

    public function certification(): HasOne
    {
        return $this->hasOne(CertificationRecord::class);
    }
}
