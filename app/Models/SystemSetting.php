<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = [
        'group', 'key', 'value', 'value_type', 'label',
        'description', 'pending_tesda_confirmation', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['pending_tesda_confirmation' => 'boolean'];
    }

    public static function getVal(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        if (! $setting) {
            return $default;
        }

        return match ($setting->value_type) {
            'integer' => (int) $setting->value,
            'float' => (float) $setting->value,
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $setting->value, true),
            default => $setting->value,
        };
    }

    public static function setVal(string $key, mixed $value, ?int $userId = null): void
    {
        $valStr = is_array($value) ? json_encode($value) : (string) $value;
        static::where('key', $key)->update([
            'value' => $valStr,
            'updated_by' => $userId,
        ]);
    }
}
