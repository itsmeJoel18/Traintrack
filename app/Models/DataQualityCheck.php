<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataQualityCheck extends Model
{
    protected $fillable = [
        'run_by', 'overall_score', 'total_checks', 'passed_checks',
        'issues_count', 'findings', 'summary',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'decimal:2',
            'findings' => 'array',
        ];
    }

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }
}
