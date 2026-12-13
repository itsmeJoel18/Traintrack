<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationStatusHistory extends Model
{
    protected $fillable = [
        'applicant_application_id', 'changed_by', 'from_status', 'to_status', 'remarks',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicantApplication::class, 'applicant_application_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
