<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoursePriorityCriterion extends Model
{
    protected $table = 'course_priority_criteria';

    protected $fillable = [
        'code', 'name', 'description', 'direction', 'weight', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }
}
