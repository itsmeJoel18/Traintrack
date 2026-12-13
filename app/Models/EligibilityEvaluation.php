<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EligibilityEvaluation extends Model
{
    protected $fillable = [
        'applicant_application_id', 'evaluated_by', 'status',
        'passed_rules', 'failed_rules', 'explanation',
    ];

    protected function casts(): array
    {
        return [
            'passed_rules' => 'array',
            'failed_rules' => 'array',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicantApplication::class, 'applicant_application_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
