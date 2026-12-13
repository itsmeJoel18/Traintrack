<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TraineeDocument extends Model
{
    public const STATUSES = ['Pending', 'Verified', 'Rejected', 'Resubmission Required'];

    protected $fillable = [
        'applicant_application_id', 'applicant_id', 'document_type_id',
        'original_filename', 'stored_path', 'mime_type', 'file_size_bytes',
        'status', 'verified_by', 'verified_at', 'remarks', 'status_history',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'status_history' => 'array',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicantApplication::class, 'applicant_application_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
