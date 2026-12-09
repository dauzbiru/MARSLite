<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    public const ENCRYPTED_API_KEYS = [
        'tomtom_api_key',
        'gemini_api_key',
        'proxycheck_api_key',
        'mars_sync_token',
    ];

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        return Cache::remember("setting:{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();

            return $setting ? $setting->value : $default;
        });
    }

    public static function setValue(string $key, ?string $value): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting:{$key}");
    }

    public static function deleteValue(string $key): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        static::where('key', $key)->delete();
        Cache::forget("setting:{$key}");
    }

    public static function getApiKey(string $settingKey, string $configPath): ?string
    {
        $value = static::getValue($settingKey);
        if (! empty($value)) {
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                if (static::isEncryptedPayload($value)) {
                    Log::error('API key setting tidak dapat didekripsi. Periksa APP_KEY.', [
                        'setting' => $settingKey,
                    ]);

                    return config($configPath);
                }

                return $value;
            }
        }

        return config($configPath);
    }

    public static function isEncryptedPayload(?string $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload)
            && isset($payload['iv'], $payload['value'], $payload['mac']);
    }
}
