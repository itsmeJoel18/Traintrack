<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeatAllocationRun extends Model
{
    protected $fillable = [
        'run_by', 'run_code', 'algorithm', 'eligible_count', 'allocated_count',
        'waitlisted_count', 'unallocated_count', 'blocking_pairs_checked',
        'blocking_pairs_found', 'parameters', 'summary', 'status',
    ];

    protected function casts(): array
    {
        return [
            'blocking_pairs_checked' => 'boolean',
            'parameters' => 'array',
        ];
    }

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(SeatAllocationResult::class);
    }
}
