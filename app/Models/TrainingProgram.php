<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingProgram extends Model
{
    public const STATUSES = [
        'Draft',
        'Pending Approval',
        'Approved',
        'Returned for Revision',
        'Rejected',
        'Archived',
    ];

    public const DELIVERY_STREAMS = [
        'Institution-Based',
        'LBE',
        'Community-Based',
    ];

    protected $fillable = [
        'qualification_id', 'code', 'title', 'description',
        'duration_hours', 'duration_days', 'delivery_streams',
        'default_capacity', 'estimated_cost_per_batch', 'estimated_cost_per_trainee',
        'status', 'created_by', 'approved_by', 'approved_at', 'approval_remarks', 'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'delivery_streams' => 'array',
            'approved_at' => 'datetime',
            'is_demo' => 'boolean',
            'estimated_cost_per_batch' => 'decimal:2',
            'estimated_cost_per_trainee' => 'decimal:2',
        ];
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(ProgramRequirement::class);
    }

    public function approvalHistories(): HasMany
    {
        return $this->hasMany(ProgramApprovalHistory::class)->latest();
    }

    public function batches(): HasMany
    {
        return $this->hasMany(TrainingBatch::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ApplicantApplication::class);
    }

    public function priorityRankings(): HasMany
    {
        return $this->hasMany(CoursePriorityRanking::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'Approved');
    }
}
