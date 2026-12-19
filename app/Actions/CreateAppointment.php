<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Services\BookingCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateAppointment
{
    public function __construct(private BookingCalendar $calendar) {}

    /**
     * @param  array{patient_name: string, phone: string, age: int, age_unit: string, gender: string, referring_doctor: ?string, notes: ?string, preferred_date: string, screening?: ?array}  $data
     * @param  array<int>  $serviceIds
     */
    public function handle(array $data, array $serviceIds, ?UploadedFile $prescription = null): Appointment
    {
        $date = CarbonImmutable::parse($data['preferred_date'])->startOfDay();

        // Serialize bookings for the same day so the daily cap can't be overshot.
        return Cache::lock('booking-day:'.$date->toDateString(), 10)->block(5, function () use ($data, $serviceIds, $prescription, $date) {
            if (! $this->calendar->isBookable($date)) {
                throw ValidationException::withMessages([
                    'preferred_date' => __('Sorry, this date is no longer available. Please choose another day.'),
                ]);
            }

            return DB::transaction(function () use ($data, $serviceIds, $prescription, $date) {
                $path = $prescription?->store('prescriptions', 'local');

                $appointment = Appointment::create([
                    'reference' => Appointment::newReference(),
                    'patient_name' => trim($data['patient_name']),
                    'phone' => trim($data['phone']),
                    'age' => (int) $data['age'],
                    'age_unit' => $data['age_unit'],
                    'gender' => $data['gender'],
                    'referring_doctor' => filled($data['referring_doctor'] ?? null) ? trim($data['referring_doctor']) : null,
                    'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
                    'preferred_date' => $date->toDateString(),
                    'prescription_path' => $path,
                    'screening' => $data['screening'] ?? null,
                    'status' => AppointmentStatus::Pending,
                    'locale' => app()->getLocale(),
                ]);

                $appointment->services()->sync($serviceIds);

                return $appointment;
            });
        });
    }
}
