<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TraineeObservation extends Model
{
    protected $fillable = [
        'batch_enrollment_id', 'trainee_profile_id', 'training_batch_id',
        'trainer_id', 'recorded_by', 'observation_date', 'category', 'rating', 'notes',
    ];

    protected function casts(): array
    {
        return ['observation_date' => 'date'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(BatchEnrollment::class, 'batch_enrollment_id');
    }

    public function traineeProfile(): BelongsTo
    {
        return $this->belongsTo(TraineeProfile::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
