<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\DateOverride;
use App\Models\User;
use App\Support\Settings;
use Carbon\Carbon;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 10:00:00');
        $this->seed(ServiceSeeder::class);
        $this->admin = User::factory()->create(['email' => 'admin@example.com', 'password' => 'secret-pass-123', 'is_admin' => true]);
    }

    private function appointment(array $attrs = []): Appointment
    {
        return Appointment::create($attrs + [
            'reference' => Appointment::newReference(), 'patient_name' => 'Bilal Ahmed', 'phone' => '0300 1234567',
            'age' => 40, 'gender' => 'male', 'preferred_date' => '2026-12-16',
        ]);
    }

    public function test_guests_are_sent_to_login_and_non_admins_are_forbidden(): void
    {
        foreach (['/admin', '/admin/appointments', '/admin/schedule', '/admin/settings'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_admin_can_sign_in(): void
    {
        Volt::test('admin.login')->set('email', 'admin@example.com')->set('password', 'wrong')->call('login')->assertHasErrors('email');
        $this->assertGuest();

        Volt::test('admin.login')->set('email', 'admin@example.com')->set('password', 'secret-pass-123')->call('login')
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_non_admin_users_cannot_sign_in(): void
    {
        User::factory()->create(['email' => 'staff@example.com', 'password' => 'secret-pass-123']);
        Volt::test('admin.login')->set('email', 'staff@example.com')->set('password', 'secret-pass-123')->call('login')->assertHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_pages_render(): void
    {
        $this->appointment();
        $this->actingAs($this->admin);

        $this->get('/admin')->assertOk()->assertSee('Bilal Ahmed');
        $this->get('/admin/appointments')->assertOk()->assertSee('Bilal Ahmed');
        $this->get('/admin/schedule')->assertOk();
        $this->get('/admin/settings')->assertOk();
    }

    public function test_bookings_can_be_filtered_and_updated(): void
    {
        $today = $this->appointment(['patient_name' => 'Today Patient']);
        $this->appointment(['patient_name' => 'Later Patient', 'preferred_date' => '2026-12-22']);
        $this->actingAs($this->admin);

        Volt::test('admin.appointments')->call('setWhen', 'today')
            ->assertSee('Today Patient')->assertDontSee('Later Patient');

        Volt::test('admin.appointments')->set('q', 'Later')
            ->assertSee('Later Patient')->assertDontSee('Today Patient');

        Volt::test('admin.appointments')->call('show', $today->id)
            ->call('setStatus', 'confirmed')
            ->set('adminNote', 'Called, 11:30')->call('saveNote');

        $today->refresh();
        $this->assertSame(AppointmentStatus::Confirmed, $today->status);
        $this->assertSame('Called, 11:30', $today->admin_note);
    }

    public function test_schedule_rules_and_holidays_can_be_saved(): void
    {
        $this->actingAs($this->admin);

        Volt::test('admin.schedule')
            ->set('workingDays', ['1', '2', '3'])
            ->set('dailyCap', 12)
            ->call('saveRules')->assertHasNoErrors();

        $this->assertSame([1, 2, 3], Settings::get('working_days'));
        $this->assertSame(12, Settings::get('daily_cap'));

        Volt::test('admin.schedule')
            ->set('exDate', '2026-12-25')->set('exType', 'closed')->set('exNote', 'Holiday')
            ->call('saveException')->assertHasNoErrors();

        $this->assertTrue(DateOverride::whereDate('date', '2026-12-25')->first()->is_closed);
    }

    public function test_settings_can_be_saved(): void
    {
        $this->actingAs($this->admin);

        Volt::test('admin.settings')
            ->set('lab_name', 'City Hearing Centre')
            ->set('whatsapp_number', '+92 300 1112223')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('City Hearing Centre', Settings::labName());
        $this->get('/')->assertSee('City Hearing Centre');
    }

    public function test_prescriptions_are_only_served_to_admins(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('prescriptions/rx.pdf', 'pdf');
        $a = $this->appointment(['prescription_path' => 'prescriptions/rx.pdf']);

        $this->get(route('admin.prescription', $a))->assertRedirect('/admin/login');
        $this->actingAs($this->admin)->get(route('admin.prescription', $a))->assertOk();
    }
}
