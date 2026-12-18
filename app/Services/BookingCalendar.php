<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\DateOverride;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Decides which dates customers can book: working days, closures,
 * per-day capacity and how far ahead the booking window reaches.
 */
class BookingCalendar
{
    public const AVAILABLE = 'available';
    public const FULL = 'full';
    public const CLOSED = 'closed';
    public const PAST = 'past';
    public const OUT_OF_RANGE = 'out_of_range';

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::today();
    }

    public function firstBookableDate(): CarbonImmutable
    {
        return Settings::get('allow_same_day') ? $this->today() : $this->today()->addDay();
    }

    public function lastBookableDate(): CarbonImmutable
    {
        return $this->today()->addDays(max(1, (int) Settings::get('booking_window_days', 30)));
    }

    public function capacityFor(CarbonInterface $date, ?DateOverride $override = null): ?int
    {
        if ($override && ! $override->is_closed && $override->max_bookings !== null) {
            return $override->max_bookings;
        }

        $cap = (int) Settings::get('daily_cap', 0);

        return $cap > 0 ? $cap : null; // null = unlimited
    }

    /**
     * Status for every date in [from, to], keyed by Y-m-d.
     *
     * @return array<string, array{status: string, booked: int, capacity: ?int, note: ?string}>
     */
    public function range(CarbonInterface $from, CarbonInterface $to): array
    {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $to = CarbonImmutable::parse($to)->startOfDay();

        $overrides = DateOverride::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->keyBy(fn ($o) => $o->date->toDateString());

        $booked = Appointment::query()
            ->counting()
            ->whereBetween('preferred_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('preferred_date, count(*) as total')
            ->groupBy('preferred_date')
            ->pluck('total', 'preferred_date')
            ->mapWithKeys(fn ($total, $date) => [CarbonImmutable::parse($date)->toDateString() => (int) $total]);

        $workingDays = array_map('intval', (array) Settings::get('working_days', []));
        $first = $this->firstBookableDate();
        $last = $this->lastBookableDate();

        $days = [];
        for ($d = $from; $d->lte($to); $d = $d->addDay()) {
            $key = $d->toDateString();
            $override = $overrides->get($key);
            $count = $booked->get($key, 0);
            $capacity = $this->capacityFor($d, $override);

            $status = match (true) {
                $d->lt($first) => self::PAST,
                $d->gt($last) => self::OUT_OF_RANGE,
                $override?->is_closed => self::CLOSED,
                ! $override && ! in_array($d->dayOfWeekIso, $workingDays, true) => self::CLOSED,
                $capacity !== null && $count >= $capacity => self::FULL,
                default => self::AVAILABLE,
            };

            $days[$key] = [
                'status' => $status,
                'booked' => $count,
                'capacity' => $capacity,
                'note' => $override?->note,
            ];
        }

        return $days;
    }

    public function statusFor(CarbonInterface $date): array
    {
        return $this->range($date, $date)[CarbonImmutable::parse($date)->toDateString()];
    }

    public function isBookable(CarbonInterface $date): bool
    {
        return $this->statusFor($date)['status'] === self::AVAILABLE;
    }

    /**
     * Weeks of a month for a calendar grid (Monday first), each cell a date or null.
     *
     * @return array<int, array<int, ?CarbonImmutable>>
     */
    public function monthGrid(int $year, int $month): array
    {
        $start = CarbonImmutable::create($year, $month, 1);
        $cells = array_fill(0, $start->dayOfWeekIso - 1, null);

        for ($d = $start; $d->month === $month; $d = $d->addDay()) {
            $cells[] = $d;
        }

        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        return array_chunk($cells, 7);
    }
}
