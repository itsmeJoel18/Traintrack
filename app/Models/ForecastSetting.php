<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForecastSetting extends Model
{
    protected $fillable = ['key', 'value', 'description', 'updated_by'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::where('key', $key)->value('value') ?? $default;
    }
}
