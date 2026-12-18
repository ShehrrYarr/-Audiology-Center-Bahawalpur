<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Support\Settings;
use Carbon\Carbon;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 10:00:00'); // Wednesday
        $this->seed(ServiceSeeder::class);
        Settings::set(['working_days' => [1, 2, 3, 4, 5, 6], 'daily_cap' => 5, 'booking_window_days' => 30]);
    }

    private function fillDetails($component)
    {
        return $component
            ->set('patient_name', 'Ayesha Khan')
            ->set('phone', '0300 1234567')
            ->set('age', '6')
            ->set('age_unit', 'months')
            ->set('gender', 'female')
            ->set('referring_doctor', 'Dr. Ahmed');
    }

    public function test_public_pages_render_in_english_and_urdu(): void
    {
        foreach (['/', '/services', '/book', '/track'] as $url) {
            $this->get($url)->assertOk()->assertSee('dir="ltr"', false);
        }

        $this->get('/language/ur')->assertRedirect();
        $this->get('/')->assertOk()->assertSee('dir="rtl"', false)->assertSee('اپوائنٹمنٹ بک کریں');
        $this->get('/services')->assertOk()->assertSee('پیور ٹون آڈیومیٹری (PTA)');
    }

    public function test_customer_can_book_multiple_services_with_a_prescription(): void
    {
        Storage::fake('local');
        $ids = Service::whereIn('slug', ['pure-tone-audiometry-pta', 'tympanometry'])->pluck('id')->map(fn ($id) => (string) $id)->all();

        $c = Volt::test('book')
            ->set('selected', $ids)
            ->call('next')->assertHasNoErrors()->assertSet('step', 2)
            ->set('date', '2026-12-17')
            ->call('next')->assertHasNoErrors()->assertSet('step', 3);

        $this->fillDetails($c)
            ->set('prescription', UploadedFile::fake()->image('rx.jpg'))
            ->call('next')->assertHasNoErrors()->assertSet('step', 4)
            ->call('submit')
            ->assertHasNoErrors();

        $appointment = Appointment::with('services')->sole();
        $c->assertRedirect(route('booking.confirmed', $appointment->reference));

        $this->assertSame('Ayesha Khan', $appointment->patient_name);
        $this->assertSame('months', $appointment->age_unit);
        $this->assertSame('2026-12-17', $appointment->preferred_date->toDateString());
        $this->assertCount(2, $appointment->services);
        $this->assertMatchesRegularExpression('/^HL-[A-Z2-9]{6}$/', $appointment->reference);
        Storage::disk('local')->assertExists($appointment->prescription_path);
    }

    public function test_services_can_be_preselected_from_a_link(): void
    {
        $id = (string) Service::where('slug', 'tympanometry')->value('id');

        // The component state is embedded in the page's Livewire snapshot.
        $this->get('/book?tests=tympanometry,not-a-service')
            ->assertOk()
            ->assertSee('&quot;selected&quot;:[[&quot;'.$id.'&quot;]', false);
    }

    public function test_each_step_is_validated(): void
    {
        $c = Volt::test('book')->call('next')->assertHasErrors(['selected'])->assertSet('step', 1);

        $c->set('selected', [(string) Service::first()->id])->call('next')
            ->call('next')->assertHasErrors(['date'])->assertSet('step', 2);

        $c->set('date', '2026-12-20') // Sunday, closed
            ->call('next')->assertHasErrors(['date']);

        $c->set('date', '2026-12-17')->call('next')->assertSet('step', 3)
            ->set('phone', 'call me')
            ->set('age', '200')
            ->call('next')
            ->assertHasErrors(['patient_name', 'phone', 'age', 'gender'])
            ->assertSet('step', 3);
    }

    public function test_full_day_is_rejected_at_submit_time(): void
    {
        Settings::set(['daily_cap' => 1]);

        $c = Volt::test('book')
            ->set('selected', [(string) Service::first()->id])
            ->call('next')->set('date', '2026-12-17')->call('next');
        $this->fillDetails($c)->call('next')->assertSet('step', 4);

        // Someone else takes the last place meanwhile.
        Appointment::create(['reference' => 'HL-AAAAAA', 'patient_name' => 'B', 'phone' => '0300', 'age' => 40, 'gender' => 'male', 'preferred_date' => '2026-12-17']);

        $c->call('submit')->assertHasErrors(['date'])->assertSet('step', 2);
        $this->assertSame(1, Appointment::count());
    }

    public function test_honeypot_submissions_are_dropped(): void
    {
        $c = Volt::test('book')
            ->set('selected', [(string) Service::first()->id])
            ->set('date', '2026-12-17');
        $this->fillDetails($c)->set('website', 'spam.example')->call('submit');

        $this->assertSame(0, Appointment::count());
    }

    public function test_confirmation_page_is_only_shown_to_the_booking_device(): void
    {
        $a = Appointment::create(['reference' => 'HL-BCDEFG', 'patient_name' => 'Sara Ali', 'phone' => '0300 7654321', 'age' => 30, 'gender' => 'female', 'preferred_date' => '2026-12-17']);

        $this->get('/booking/HL-BCDEFG')->assertRedirect(route('track', ['ref' => 'HL-BCDEFG']));

        $this->withSession(['booked_references' => ['HL-BCDEFG']])
            ->get('/booking/HL-BCDEFG')->assertOk()->assertSee('HL-BCDEFG')->assertSee('Sara');
    }

    public function test_whatsapp_button_appears_only_when_a_number_is_set(): void
    {
        Appointment::create(['reference' => 'HL-BCDEFG', 'patient_name' => 'Sara Ali', 'phone' => '0300 7654321', 'age' => 30, 'gender' => 'female', 'preferred_date' => '2026-12-17']);
        $session = ['booked_references' => ['HL-BCDEFG']];

        $this->withSession($session)->get('/booking/HL-BCDEFG')->assertDontSee('wa.me');

        Settings::set(['whatsapp_number' => '+92 300 1112223']);
        $this->withSession($session)->get('/booking/HL-BCDEFG')->assertSee('https://wa.me/923001112223?text=', false);
    }

    public function test_track_needs_matching_reference_and_phone(): void
    {
        Appointment::create(['reference' => 'HL-BCDEFG', 'patient_name' => 'Sara Ali', 'phone' => '0300 7654321', 'age' => 30, 'gender' => 'female', 'preferred_date' => '2026-12-17']);

        Volt::test('track')->set('reference', 'bcdefg')->set('phone', '03007654321')->call('find')
            ->assertSet('foundId', Appointment::first()->id)->assertSee('Sara Ali');

        Volt::test('track')->set('reference', 'HL-BCDEFG')->set('phone', '03009999999')->call('find')
            ->assertSet('foundId', null)->assertDontSee('Sara Ali');
    }
}
