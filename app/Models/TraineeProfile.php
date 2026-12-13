<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TraineeProfile extends Model
{
    protected $fillable = [
        'applicant_id', 'user_id', 'trainee_number', 'status', 'enrolled_at',
    ];

    protected function casts(): array
    {
        return ['enrolled_at' => 'datetime'];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(BatchEnrollment::class)->latest('enrolled_at');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class)->latest('attendance_date');
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(TraineeProgress::class)->orderBy('recorded_date');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(TraineeObservation::class)->latest('observation_date');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(TraineeWithdrawal::class)->latest();
    }

    public function assessmentReferrals(): HasMany
    {
        return $this->hasMany(AssessmentReferral::class)->latest();
    }

    public function assessmentResults(): HasMany
    {
        return $this->hasMany(AssessmentResult::class)->latest();
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(CertificationRecord::class)->latest();
    }
}
