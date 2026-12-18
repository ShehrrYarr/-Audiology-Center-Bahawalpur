<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Sample bookings so the admin panel has something to show in local development.
 * Only runs in the local environment.
 */
class DemoAppointmentSeeder extends Seeder
{
    public function run(): void
    {
        if (Appointment::exists()) {
            return;
        }

        $faker = fake();
        $services = Service::pluck('id')->all();
        $today = CarbonImmutable::today();

        for ($i = 0; $i < 60; $i++) {
            $date = $today->addDays(random_int(-20, 14));
            if ($date->isSunday()) {
                $date = $date->addDay();
            }

            $status = $date->isPast() && ! $date->isToday()
                ? $faker->randomElement([AppointmentStatus::Completed, AppointmentStatus::Completed, AppointmentStatus::Completed, AppointmentStatus::NoShow, AppointmentStatus::Cancelled])
                : $faker->randomElement([AppointmentStatus::Pending, AppointmentStatus::Pending, AppointmentStatus::Confirmed]);

            $child = $faker->boolean(35);

            $appointment = Appointment::create([
                'reference' => Appointment::newReference(),
                'patient_name' => $faker->name(),
                'phone' => '0300'.$faker->numerify('#######'),
                'age' => $child ? random_int(1, 11) : random_int(18, 80),
                'age_unit' => $child ? 'months' : 'years',
                'gender' => $faker->randomElement(['male', 'female']),
                'referring_doctor' => $faker->boolean(50) ? 'Dr. '.$faker->lastName() : null,
                'preferred_date' => $date->toDateString(),
                'notes' => $faker->boolean(25) ? $faker->sentence() : null,
                'status' => $status,
                'locale' => $faker->randomElement(['en', 'ur']),
                'created_at' => $date->subDays(random_int(1, 6))->min(now())->subHours(random_int(1, 48)),
            ]);

            $appointment->services()->sync($faker->randomElements($services, random_int(1, 3)));
        }
    }
}
