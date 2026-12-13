<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TraineeWithdrawal extends Model
{
    protected $fillable = [
        'batch_enrollment_id', 'trainee_profile_id', 'training_batch_id',
        'withdrawal_date', 'reason_category', 'reason_details', 'recorded_by', 'approved_by',
    ];

    protected function casts(): array
    {
        return ['withdrawal_date' => 'date'];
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

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
