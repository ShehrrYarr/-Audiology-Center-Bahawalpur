<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Appointment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'status' => AppointmentStatus::class,
            'age' => 'integer',
            'screening' => 'array',
        ];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->orderBy('sort');
    }

    public function scopeCounting(Builder $query): void
    {
        $query->whereIn('status', AppointmentStatus::counting());
    }

    public static function newReference(): string
    {
        // No 0/O/1/I so references are easy to read out over the phone.
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = 'HL-';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('reference', $code)->exists());

        return $code;
    }

    public function ageLabel(?string $locale = null): string
    {
        return $this->age_unit === 'months'
            ? trans_choice(':count month|:count months', $this->age, ['count' => $this->age], $locale)
            : trans_choice(':count year|:count years', $this->age, ['count' => $this->age], $locale);
    }

    public function genderLabel(?string $locale = null): string
    {
        return match ($this->gender) {
            'male' => __('Male', [], $locale),
            'female' => __('Female', [], $locale),
            default => __('Other', [], $locale),
        };
    }

    /** Digits-only phone for tel:/wa.me links. */
    public function phoneDigits(): string
    {
        return preg_replace('/\D+/', '', $this->phone);
    }

    public function firstName(): string
    {
        return Str::before(trim($this->patient_name), ' ');
    }
}
