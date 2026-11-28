<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    use HasPublicUuid;

    protected $fillable = [
        'setting_group',
        'key',
        'value',
        'type',
        'description',
    ];

    /**
     * Read a setting (cached).
     *
     * The cache holds the stored value as it is in the database. For encrypted settings (SMTP password)
     * that is the ciphertext, so no secret ends up in the cache table in clear text; it is decrypted
     * on every read. Missing settings are cached as "missing", never together with a default.
     */
    public static function get(string $group, string $key, mixed $default = null): mixed
    {
        $stored = Cache::rememberForever(self::cacheKey($group, $key), function () use ($group, $key) {
            $setting = self::where('setting_group', $group)
                ->where('key', $key)
                ->first();

            return $setting ? ['value' => $setting->getRawOriginal('value'), 'type' => $setting->type] : false;
        });

        if ($stored === false) {
            return $default;
        }

        return (new self)->forceFill($stored)->castValue();
    }

    private static function cacheKey(string $group, string $key): string
    {
        // "v2": older entries held decrypted values; they are removed by a migration
        return "settings.v2.{$group}.{$key}";
    }

    /**
     * Set a setting (invalidates the cache).
     *
     * Without an explicit type the type of the existing setting is kept, so that
     * updating a value (e.g. a counter) never changes how it is stored and cast.
     */
    public static function set(string $group, string $key, mixed $value, ?string $type = null, ?string $description = null): void
    {
        $existing = self::where('setting_group', $group)->where('key', $key)->first();
        $type ??= $existing->type ?? 'string';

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

        Cache::forget(self::cacheKey($group, $key));
    }

    /**
     * Load all settings of a group.
     *
     * @return array<string, mixed>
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
     * Cast the value based on its type.
     */
    public function castValue(): mixed
    {
        return match ($this->type) {
            'integer' => (int) $this->value,
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $this->value, true),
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
