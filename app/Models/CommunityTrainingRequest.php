<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityTrainingRequest extends Model
{
    protected $fillable = [
        'request_code', 'barangay_or_org', 'contact_person', 'contact_number',
        'qualification_id', 'requested_participants', 'preferred_schedule',
        'justification', 'status', 'recorded_by', 'reviewed_by', 'review_remarks',
    ];

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function rankings(): HasMany
    {
        return $this->hasMany(CommunityRequestRanking::class)->latest();
    }
}
