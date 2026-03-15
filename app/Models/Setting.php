<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = [
        'setting_group',
        'key',
        'value',
        'type',
        'description',
    ];

    /**
     * Einstellung lesen (mit Cache).
     */
    public static function get(string $group, string $key, mixed $default = null): mixed
    {
        $cacheKey = "settings.{$group}.{$key}";

        return Cache::rememberForever($cacheKey, function () use ($group, $key, $default) {
            $setting = self::where('setting_group', $group)
                ->where('key', $key)
                ->first();

            if (! $setting) {
                return $default;
            }

            return $setting->castValue();
        });
    }

    /**
     * Einstellung setzen (Cache wird invalidiert).
     */
    public static function set(string $group, string $key, mixed $value, string $type = 'string', ?string $description = null): void
    {
        $data = [
            'value' => $type === 'encrypted' ? Crypt::encryptString((string) $value) : (string) $value,
            'type' => $type,
        ];

        if ($description !== null) {
            $data['description'] = $description;
        }

        self::updateOrCreate(
            ['setting_group' => $group, 'key' => $key],
            $data,
        );

        Cache::forget("settings.{$group}.{$key}");
    }

    /**
     * Alle Einstellungen einer Gruppe laden.
     */
    public static function getGroup(string $group): array
    {
        $settings = self::where('setting_group', $group)->get();

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->key] = $setting->castValue();
        }

        return $result;
    }

    /**
     * Wert basierend auf dem Typ casten.
     */
    public function castValue(): mixed
    {
        return match ($this->type) {
            'integer' => (int) $this->value,
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($this->value, true),
            'encrypted' => $this->decryptValue(),
            default => $this->value,
        };
    }

    private function decryptValue(): ?string
    {
        if ($this->value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($this->value);
        } catch (\Exception $e) {
            return $this->value;
        }
    }
}
