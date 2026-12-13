<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificationRecord extends Model
{
    protected $fillable = [
        'assessment_result_id', 'trainee_profile_id', 'qualification_id',
        'certificate_number', 'certificate_type', 'status',
        'issued_date', 'expiry_date', 'released_at', 'recorded_by', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'expiry_date' => 'date',
            'released_at' => 'datetime',
        ];
    }

    public function assessmentResult(): BelongsTo
    {
        return $this->belongsTo(AssessmentResult::class);
    }

    public function traineeProfile(): BelongsTo
    {
        return $this->belongsTo(TraineeProfile::class);
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }
}
