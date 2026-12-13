<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtRiskEvaluation extends Model
{
    protected $fillable = [
        'batch_enrollment_id', 'trainee_profile_id', 'evaluated_by',
        'risk_level', 'attendance_percentage', 'absences_count', 'pace_index',
        'reasons', 'explanation',
    ];

    protected function casts(): array
    {
        return [
            'attendance_percentage' => 'decimal:2',
            'pace_index' => 'decimal:3',
            'reasons' => 'array',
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
}
