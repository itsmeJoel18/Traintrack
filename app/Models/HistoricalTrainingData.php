<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricalTrainingData extends Model
{
    protected $table = 'historical_training_data';

    protected $fillable = [
        'qualification_id', 'period_label', 'period_year', 'period_number', 'period_type',
        'applicant_count', 'enrolled_count', 'completed_count', 'withdrawn_count',
        'planned_capacity', 'data_source', 'is_demo', 'notes', 'recorded_by',
    ];

    protected function casts(): array
    {
        return ['is_demo' => 'boolean'];
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
