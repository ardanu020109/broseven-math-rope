<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
    ];

    /**
     * Nilai sesuai tipe: text, textarea, image, boolean, integer, json.
     */
    public function castedValue(): mixed
    {
        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->value,
            'json' => $this->value === null ? null : json_decode($this->value, true),
            default => $this->value,
        };
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return $setting->castedValue() ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public static function allAsArray(): array
    {
        return static::query()
            ->get()
            ->mapWithKeys(fn (self $setting) => [$setting->key => $setting->castedValue()])
            ->all();
    }
}