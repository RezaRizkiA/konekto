<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

final class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'is_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    /**
     * Get a setting option value by key.
     */
    public static function getOption(string $key, mixed $default = null): mixed
    {
        $setting = self::where('key', $key)->first();

        if ($setting === null) {
            return $default;
        }

        if ($setting->value === null) {
            return null;
        }

        if ($setting->is_encrypted) {
            try {
                return Crypt::decryptString($setting->value);
            } catch (\Exception $e) {
                Log::error("Failed to decrypt system setting '{$key}': " . $e->getMessage());
                return $default;
            }
        }

        return $setting->value;
    }

    /**
     * Set a setting option value by key.
     */
    public static function setOption(string $key, ?string $value, bool $encrypt = false): self
    {
        $storedValue = $value;

        if ($value !== null && $encrypt) {
            $storedValue = Crypt::encryptString($value);
        }

        return self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'is_encrypted' => $encrypt,
            ]
        );
    }
}
