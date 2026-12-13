<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchedulingRecommendation extends Model
{
    protected $fillable = [
        'training_program_id', 'trainer_id', 'requested_by', 'schedule_preference',
        'proposed_start_date', 'calculated_end_date', 'session_days',
        'daily_start_time', 'daily_end_time', 'room_name',
        'has_conflicts', 'conflicts', 'explanation', 'status',
    ];

    protected function casts(): array
    {
        return [
            'proposed_start_date' => 'date',
            'calculated_end_date' => 'date',
            'session_days' => 'array',
            'has_conflicts' => 'boolean',
            'conflicts' => 'array',
        ];
    }

    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }
}
