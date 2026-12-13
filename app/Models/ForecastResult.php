<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForecastResult extends Model
{
    protected $fillable = [
        'forecast_run_id', 'method', 'target_period_label', 'projected_demand',
        'planned_capacity', 'capacity_gap', 'mae', 'mape', 'mape_note',
        'is_supported', 'is_recommended', 'explanation', 'details',
    ];

    protected function casts(): array
    {
        return [
            'projected_demand' => 'decimal:2',
            'capacity_gap' => 'decimal:2',
            'mae' => 'decimal:4',
            'mape' => 'decimal:4',
            'is_supported' => 'boolean',
            'is_recommended' => 'boolean',
            'details' => 'array',
        ];
    }

    public function forecastRun(): BelongsTo
    {
        return $this->belongsTo(ForecastRun::class);
    }
}
