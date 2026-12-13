<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForecastRun extends Model
{
    protected $fillable = [
        'qualification_id', 'run_by', 'period_type', 'historical_periods_count',
        'horizon_periods', 'selected_method', 'planned_capacity',
        'has_insufficient_data', 'warning_message', 'parameters',
        'recommendation_summary', 'status',
    ];

    protected function casts(): array
    {
        return [
            'has_insufficient_data' => 'boolean',
            'parameters' => 'array',
        ];
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ForecastResult::class);
    }

    public function backtests(): HasMany
    {
        return $this->hasMany(ForecastBacktest::class);
    }
}
