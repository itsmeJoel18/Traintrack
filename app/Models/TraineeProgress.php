<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TraineeProgress extends Model
{
    protected $table = 'trainee_progress';

    protected $fillable = [
        'batch_enrollment_id', 'trainee_profile_id', 'training_batch_id',
        'recorded_date', 'expected_percentage', 'actual_percentage',
        'competencies_completed', 'total_competencies', 'pace_index', 'remarks', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'recorded_date' => 'date',
            'expected_percentage' => 'decimal:2',
            'actual_percentage' => 'decimal:2',
            'pace_index' => 'decimal:3',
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
}
