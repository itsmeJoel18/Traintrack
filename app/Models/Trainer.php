<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trainer extends Model
{
    protected $fillable = [
        'user_id', 'employee_code', 'first_name', 'middle_name', 'last_name',
        'email', 'phone', 'specialization', 'employment_type', 'status', 'bio',
    ];

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.($this->middle_name ? $this->middle_name.' ' : '').$this->last_name);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(TrainerCredential::class);
    }

    public function qualifications(): BelongsToMany
    {
        return $this->belongsToMany(Qualification::class, 'trainer_qualifications')
            ->withPivot(['nttc_number', 'valid_until'])
            ->withTimestamps();
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(TrainerAvailability::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(TrainingBatch::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TrainerAssignment::class);
    }
}
