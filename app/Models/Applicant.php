<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Applicant extends Model
{
    protected $fillable = [
        'user_id', 'applicant_code', 'first_name', 'middle_name', 'last_name', 'suffix',
        'birth_date', 'sex', 'civil_status', 'email', 'phone',
        'address', 'barangay', 'municipality', 'province',
        'highest_education', 'employment_status',
        'emergency_contact_name', 'emergency_contact_phone',
        'normalized_name', 'is_walk_in',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_walk_in' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Applicant $applicant) {
            $applicant->normalized_name = self::normalizeName(
                $applicant->first_name,
                $applicant->middle_name,
                $applicant->last_name
            );
        });
    }

    public static function normalizeName(?string $first, ?string $middle, ?string $last): string
    {
        $raw = strtolower(trim(implode(' ', array_filter([$first, $middle, $last]))));

        return preg_replace('/[^a-z0-9\s]/', '', preg_replace('/\s+/', ' ', $raw));
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
            $this->suffix,
        ])));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ApplicantApplication::class)->latest();
    }

    public function traineeProfile(): HasOne
    {
        return $this->hasOne(TraineeProfile::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TraineeDocument::class);
    }

    public function duplicateFlags(): HasMany
    {
        return $this->hasMany(DuplicateDetectionResult::class, 'applicant_id');
    }
}
