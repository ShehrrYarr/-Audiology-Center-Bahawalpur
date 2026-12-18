<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\DateOverride;
use App\Services\BookingCalendar;
use App\Support\Settings;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 10:00:00'); // a Wednesday
        Settings::set(['working_days' => [1, 2, 3, 4, 5, 6], 'daily_cap' => 2, 'booking_window_days' => 30, 'allow_same_day' => true]);
    }

    private function dayStatus(string $date): string
    {
        return app(BookingCalendar::class)->statusFor(CarbonImmutable::parse($date))['status'];
    }

    private function book(string $date, AppointmentStatus $status = AppointmentStatus::Pending): void
    {
        Appointment::create([
            'reference' => Appointment::newReference(), 'patient_name' => 'A', 'phone' => '03001234567',
            'age' => 30, 'gender' => 'male', 'preferred_date' => $date, 'status' => $status,
        ]);
    }

    public function test_open_working_day_is_available(): void
    {
        $this->assertSame(BookingCalendar::AVAILABLE, $this->dayStatus('2026-12-17'));
    }

    public function test_today_follows_same_day_setting(): void
    {
        $this->assertSame(BookingCalendar::AVAILABLE, $this->dayStatus('2026-12-16'));
        Settings::set(['allow_same_day' => false]);
        $this->assertSame(BookingCalendar::PAST, $this->dayStatus('2026-12-16'));
    }

    public function test_past_and_out_of_window_dates_are_not_bookable(): void
    {
        $this->assertSame(BookingCalendar::PAST, $this->dayStatus('2026-12-15'));
        $this->assertSame(BookingCalendar::OUT_OF_RANGE, $this->dayStatus('2027-01-20'));
    }

    public function test_non_working_weekday_is_closed(): void
    {
        $this->assertSame(BookingCalendar::CLOSED, $this->dayStatus('2026-12-20')); // Sunday
    }

    public function test_overrides_close_and_open_days(): void
    {
        DateOverride::create(['date' => '2026-12-18', 'is_closed' => true, 'note' => 'Holiday']);
        DateOverride::create(['date' => '2026-12-20', 'is_closed' => false]);

        $this->assertSame(BookingCalendar::CLOSED, $this->dayStatus('2026-12-18'));
        $this->assertSame(BookingCalendar::AVAILABLE, $this->dayStatus('2026-12-20'));
    }

    public function test_day_is_full_at_capacity_and_cancelled_bookings_free_a_place(): void
    {
        $this->book('2026-12-17');
        $this->book('2026-12-17', AppointmentStatus::Cancelled);
        $this->assertSame(BookingCalendar::AVAILABLE, $this->dayStatus('2026-12-17'));

        $this->book('2026-12-17');
        $this->assertSame(BookingCalendar::FULL, $this->dayStatus('2026-12-17'));
    }

    public function test_override_limit_and_unlimited_cap(): void
    {
        DateOverride::create(['date' => '2026-12-17', 'is_closed' => false, 'max_bookings' => 1]);
        $this->book('2026-12-17');
        $this->assertSame(BookingCalendar::FULL, $this->dayStatus('2026-12-17'));

        Settings::set(['daily_cap' => 0]);
        foreach (range(1, 5) as $i) {
            $this->book('2026-12-19');
        }
        $this->assertSame(BookingCalendar::AVAILABLE, $this->dayStatus('2026-12-19'));
    }
}
