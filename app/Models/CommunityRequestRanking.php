<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityRequestRanking extends Model
{
    protected $fillable = [
        'community_training_request_id', 'run_by', 'priority_score',
        'rank_position', 'criteria_breakdown', 'explanation',
    ];

    protected function casts(): array
    {
        return [
            'priority_score' => 'decimal:4',
            'criteria_breakdown' => 'array',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CommunityTrainingRequest::class, 'community_training_request_id');
    }
}
