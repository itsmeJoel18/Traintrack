<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MLReadinessRecord extends Model
{
    protected $table = 'ml_readiness_records';

    protected $fillable = [
        'evaluated_by', 'historical_records_count', 'completed_batches_count',
        'applicant_records_count', 'forecast_periods_count', 'missing_value_percentage',
        'data_completeness_score', 'consistency_score', 'readiness_score',
        'meets_threshold', 'threshold_config', 'recommendations',
    ];

    protected function casts(): array
    {
        return [
            'missing_value_percentage' => 'decimal:2',
            'data_completeness_score' => 'decimal:2',
            'consistency_score' => 'decimal:2',
            'readiness_score' => 'decimal:2',
            'meets_threshold' => 'boolean',
            'threshold_config' => 'array',
            'recommendations' => 'array',
        ];
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
