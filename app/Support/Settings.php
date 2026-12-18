<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value lab settings editable from the admin panel.
 */
class Settings
{
    public const DEFAULTS = [
        'lab_name' => 'Audiology Center Bahawalpur',
        'lab_phone' => '',
        'whatsapp_number' => '',
        'address' => '',
        'opening_hours' => 'Mon – Sat, 9:00 am – 6:00 pm',
        // ISO weekdays: 1 = Monday … 7 = Sunday
        'working_days' => [1, 2, 3, 4, 5, 6],
        // Bookings accepted per day; 0 means no limit.
        'daily_cap' => 20,
        // How many days ahead customers can book.
        'booking_window_days' => 30,
        'allow_same_day' => true,
    ];

    private const CACHE_KEY = 'lab-settings';

    public static function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')->all();
        });

        return array_merge(self::DEFAULTS, $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    public static function labName(): string
    {
        return (string) (self::get('lab_name') ?: config('app.name'));
    }

    /** Digits only, international format expected (e.g. 923001234567). */
    public static function whatsappDigits(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) self::get('whatsapp_number'));

        return $digits !== '' ? $digits : null;
    }

    public static function whatsappLink(string $message = ''): ?string
    {
        $number = self::whatsappDigits();

        if (! $number) {
            return null;
        }

        return 'https://wa.me/'.$number.($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}
