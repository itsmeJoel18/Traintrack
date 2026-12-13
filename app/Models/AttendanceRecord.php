<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    public const STATUSES = ['Present', 'Absent', 'Late', 'Excused'];

    protected $fillable = [
        'training_batch_id', 'batch_enrollment_id', 'trainee_profile_id',
        'attendance_date', 'status', 'remarks', 'recorded_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    public function trainingBatch(): BelongsTo
    {
        return $this->belongsTo(TrainingBatch::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(BatchEnrollment::class, 'batch_enrollment_id');
    }

    public function traineeProfile(): BelongsTo
    {
        return $this->belongsTo(TraineeProfile::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
