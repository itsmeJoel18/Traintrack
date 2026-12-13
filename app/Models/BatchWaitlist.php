<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchWaitlist extends Model
{
    protected $fillable = [
        'training_batch_id', 'applicant_application_id', 'applicant_id',
        'position', 'status', 'added_by', 'promoted_at', 'remarks',
    ];

    protected function casts(): array
    {
        return ['promoted_at' => 'datetime'];
    }

    public function trainingBatch(): BelongsTo
    {
        return $this->belongsTo(TrainingBatch::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicantApplication::class, 'applicant_application_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
