<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoursePriorityRanking extends Model
{
    protected $fillable = [
        'run_code', 'training_program_id', 'run_by', 'pairwise_matrix', 'ahp_weights',
        'consistency_index', 'consistency_ratio', 'is_consistent', 'criteria_values',
        'ideal_best_distance', 'ideal_worst_distance', 'closeness_coefficient',
        'rank_position', 'explanation',
    ];

    protected function casts(): array
    {
        return [
            'pairwise_matrix' => 'array',
            'ahp_weights' => 'array',
            'criteria_values' => 'array',
            'is_consistent' => 'boolean',
            'consistency_index' => 'decimal:6',
            'consistency_ratio' => 'decimal:6',
            'ideal_best_distance' => 'decimal:6',
            'ideal_worst_distance' => 'decimal:6',
            'closeness_coefficient' => 'decimal:6',
        ];
    }

    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class);
    }

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }
}
