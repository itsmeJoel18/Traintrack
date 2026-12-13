<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EligibilityRule extends Model
{
    protected $fillable = [
        'qualification_id', 'rule_code', 'rule_name', 'rule_type',
        'rule_config', 'is_mandatory', 'is_active', 'pending_tesda_confirmation', 'description',
    ];

    protected function casts(): array
    {
        return [
            'rule_config' => 'array',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
            'pending_tesda_confirmation' => 'boolean',
        ];
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }
}
