<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlgorithmOverrideLog extends Model
{
    protected $fillable = [
        'user_id', 'algorithm_name', 'record_type', 'record_id',
        'recommended_action', 'overridden_action', 'reason', 'context',
    ];

    protected function casts(): array
    {
        return ['context' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
