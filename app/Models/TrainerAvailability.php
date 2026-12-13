<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainerAvailability extends Model
{
    protected $table = 'trainer_availability';

    protected $fillable = [
        'trainer_id', 'day_of_week', 'start_time', 'end_time',
        'schedule_type', 'is_available', 'effective_from', 'effective_until', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }
}
