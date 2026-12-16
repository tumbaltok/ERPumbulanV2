<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (! Schema::hasTable('app_settings')) {
            return $default;
        }

        $record = static::where('key', $key)->first();

        return $record?->value ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value !== null ? (string) $value : null]
        );
    }

    public static function adminWhatsappRaw(): string
    {
        $fromDb = trim((string) static::getValue('admin_whatsapp_number', ''));
        if ($fromDb !== '') {
            return $fromDb;
        }

        return trim((string) config('app.admin_whatsapp', ''));
    }

    public static function normalizeWhatsappDigits(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (! is_string($digits) || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public static function adminWhatsappUrl(?string $message = null): ?string
    {
        $digits = static::normalizeWhatsappDigits(static::adminWhatsappRaw());
        if ($digits === null) {
            return null;
        }

        $url = 'https://wa.me/'.$digits;
        if ($message !== null && trim($message) !== '') {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }
}
