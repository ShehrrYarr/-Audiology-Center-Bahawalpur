<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Pending => __('Pending', [], $locale),
            self::Confirmed => __('Confirmed', [], $locale),
            self::Completed => __('Completed', [], $locale),
            self::Cancelled => __('Cancelled', [], $locale),
            self::NoShow => __('No-show', [], $locale),
        };
    }

    /** Tailwind classes for a status pill. */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 ring-amber-200',
            self::Confirmed => 'bg-sky-100 text-sky-800 ring-sky-200',
            self::Completed => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            self::Cancelled => 'bg-rose-100 text-rose-700 ring-rose-200',
            self::NoShow => 'bg-stone-200 text-stone-700 ring-stone-300',
        };
    }

    /** Statuses that hold a place in the day's capacity. */
    public static function counting(): array
    {
        return [self::Pending->value, self::Confirmed->value, self::Completed->value];
    }
}
