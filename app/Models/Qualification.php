<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Qualification extends Model
{
    protected $fillable = [
        'code', 'name', 'sector', 'nc_level', 'nominal_hours', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function trainingPrograms(): HasMany
    {
        return $this->hasMany(TrainingProgram::class);
    }

    public function trainers(): BelongsToMany
    {
        return $this->belongsToMany(Trainer::class, 'trainer_qualifications')
            ->withPivot(['nttc_number', 'valid_until'])
            ->withTimestamps();
    }

    public function historicalData(): HasMany
    {
        return $this->hasMany(HistoricalTrainingData::class);
    }

    public function forecastRuns(): HasMany
    {
        return $this->hasMany(ForecastRun::class);
    }

    public function communityRequests(): HasMany
    {
        return $this->hasMany(CommunityTrainingRequest::class);
    }
}
