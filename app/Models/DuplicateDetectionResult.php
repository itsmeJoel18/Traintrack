<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DuplicateDetectionResult extends Model
{
    protected $fillable = [
        'applicant_id', 'matched_applicant_id', 'similarity_score',
        'matched_fields', 'status', 'reviewed_by', 'review_remarks', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'similarity_score' => 'decimal:4',
            'matched_fields' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class, 'applicant_id');
    }

    public function matchedApplicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class, 'matched_applicant_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
