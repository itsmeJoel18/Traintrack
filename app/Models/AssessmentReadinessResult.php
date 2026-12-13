<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentReadinessResult extends Model
{
    protected $fillable = [
        'batch_enrollment_id', 'trainee_profile_id', 'evaluated_by',
        'readiness_status', 'criteria_breakdown', 'explanation',
    ];

    protected function casts(): array
    {
        return ['criteria_breakdown' => 'array'];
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
