<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForecastBacktest extends Model
{
    protected $fillable = [
        'forecast_run_id', 'method', 'period_label', 'actual_value',
        'predicted_value', 'absolute_error', 'percentage_error',
    ];

    protected function casts(): array
    {
        return [
            'actual_value' => 'decimal:2',
            'predicted_value' => 'decimal:2',
            'absolute_error' => 'decimal:4',
            'percentage_error' => 'decimal:4',
        ];
    }

    public function forecastRun(): BelongsTo
    {
        return $this->belongsTo(ForecastRun::class);
    }
}
