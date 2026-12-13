<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchSchedule extends Model
{
    protected $fillable = [
        'training_batch_id', 'session_number', 'session_date',
        'start_time', 'end_time', 'topic', 'room_name', 'status',
    ];

    protected function casts(): array
    {
        return ['session_date' => 'date'];
    }

    public function trainingBatch(): BelongsTo
    {
        return $this->belongsTo(TrainingBatch::class);
    }
}
