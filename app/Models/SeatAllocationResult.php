<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatAllocationResult extends Model
{
    protected $fillable = [
        'seat_allocation_run_id', 'applicant_application_id', 'training_batch_id',
        'recommendation', 'preference_rank', 'score', 'explanation',
        'staff_decision', 'decided_by', 'override_reason',
    ];

    protected function casts(): array
    {
        return ['score' => 'decimal:4'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(SeatAllocationRun::class, 'seat_allocation_run_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicantApplication::class, 'applicant_application_id');
    }

    public function trainingBatch(): BelongsTo
    {
        return $this->belongsTo(TrainingBatch::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
