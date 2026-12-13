<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlgorithmConfiguration extends Model
{
    protected $fillable = [
        'algorithm_key', 'name', 'parameters', 'description',
        'pending_tesda_confirmation', 'is_active', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'pending_tesda_confirmation' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public static function getParams(string $key, array $defaults = []): array
    {
        $config = static::where('algorithm_key', $key)->first();

        return array_merge($defaults, $config?->parameters ?? []);
    }
}
