<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingBatch extends Model
{
    public const STATUSES = [
        'Draft',
        'Pending Approval',
        'Approved',
        'Open for Application',
        'Enrollment Closed',
        'Ongoing',
        'Completed',
        'Cancelled',
        'Archived',
    ];

    protected $fillable = [
        'batch_code', 'training_program_id', 'trainer_id', 'delivery_stream',
        'schedule_type', 'session_days', 'daily_start_time', 'daily_end_time',
        'start_date', 'end_date', 'room_name', 'max_capacity', 'status',
        'created_by', 'approved_by', 'approved_at', 'approval_remarks', 'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'session_days' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(BatchSchedule::class)->orderBy('session_number');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(BatchEnrollment::class);
    }

    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(BatchEnrollment::class)
            ->whereIn('enrollment_status', ['Enrolled', 'Ongoing', 'Completed']);
    }

    public function waitlists(): HasMany
    {
        return $this->hasMany(BatchWaitlist::class)->orderBy('position');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BatchStatusHistory::class)->latest();
    }

    public function trainerAssignments(): HasMany
    {
        return $this->hasMany(TrainerAssignment::class)->latest();
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function enrolledCount(): int
    {
        return $this->enrollments()
            ->whereIn('enrollment_status', ['Enrolled', 'Ongoing', 'Completed'])
            ->count();
    }

    public function availableSlots(): int
    {
        return max(0, $this->max_capacity - $this->enrolledCount());
    }

    public function fillRate(): float
    {
        if ($this->max_capacity <= 0) {
            return 0.0;
        }

        return round(($this->enrolledCount() / $this->max_capacity) * 100, 2);
    }
}
