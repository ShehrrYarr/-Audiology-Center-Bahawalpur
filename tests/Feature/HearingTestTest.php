<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Support\HearingScreen;
use App\Support\Settings;
use Carbon\Carbon;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class HearingTestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 10:00:00'); // Wednesday
        $this->seed(ServiceSeeder::class);
        Settings::set(['working_days' => [1, 2, 3, 4, 5, 6], 'daily_cap' => 5, 'booking_window_days' => 30]);
    }

    /** @return array<string, int> */
    private function answers(int $value = HearingScreen::NO, array $overrides = []): array
    {
        return array_merge(array_fill_keys(array_keys(HearingScreen::QUESTIONS), $value), $overrides);
    }

    /** @param array<string, array<int>> $missed ear => missed frequencies */
    private function tones(array $missed = []): array
    {
        $tones = [];
        foreach (HearingScreen::EARS as $ear) {
            foreach (HearingScreen::FREQUENCIES as $hz) {
                $tones[$ear][(string) $hz] = ! in_array($hz, $missed[$ear] ?? [], true);
            }
        }

        return $tones;
    }

    public function test_scoring_rules(): void
    {
        $this->assertSame(HearingScreen::CLEAR, HearingScreen::evaluate($this->answers(), $this->tones())['level']);

        // One missed beep, or a few everyday difficulties: worth checking.
        $this->assertSame(HearingScreen::CHECK, HearingScreen::evaluate($this->answers(), $this->tones(['left' => [4000]]))['level']);
        $this->assertSame(HearingScreen::CHECK, HearingScreen::evaluate($this->answers(HearingScreen::NO, ['repeat' => 2, 'noise' => 1]), $this->tones())['level']);

        // Two misses in one ear, three in total, or many difficulties: see us soon.
        $this->assertSame(HearingScreen::SOON, HearingScreen::evaluate($this->answers(), $this->tones(['right' => [2000, 4000]]))['level']);
        $this->assertSame(HearingScreen::SOON, HearingScreen::evaluate($this->answers(), $this->tones(['right' => [4000], 'left' => [500, 4000]]))['level']);
        $this->assertSame(HearingScreen::SOON, HearingScreen::evaluate($this->answers(HearingScreen::SOMETIMES, ['repeat' => 2, 'noise' => 2]), $this->tones())['level']);

        // Ringing and dizziness are flagged but don't change the hearing level by themselves.
        $result = HearingScreen::evaluate($this->answers(HearingScreen::NO, ['tinnitus' => 2, 'dizzy' => 1]), $this->tones());
        $this->assertSame(HearingScreen::CLEAR, $result['level']);
        $this->assertTrue($result['tinnitus']);
        $this->assertTrue($result['dizzy']);
        $this->assertContains('tinnitus-evaluation-therapy', HearingScreen::suggestedServices($result));
    }

    public function test_malformed_input_is_rejected(): void
    {
        $this->assertNull(HearingScreen::evaluate($this->answers(HearingScreen::NO, ['repeat' => 5]), $this->tones()));
        $this->assertNull(HearingScreen::evaluate(['repeat' => 0], $this->tones()));

        $tones = $this->tones();
        unset($tones['left']['500']);
        $this->assertNull(HearingScreen::evaluate($this->answers(), $tones));

        $tones = $this->tones();
        $tones['right']['1000'] = 'yes';
        $this->assertNull(HearingScreen::evaluate($this->answers(), $tones));
    }

    public function test_page_renders_and_is_linked_from_the_site(): void
    {
        $this->get('/hearing-test')->assertOk()->assertSee('Free online hearing test')->assertSee('Start the test');
        $this->get('/')->assertOk()->assertSee(route('hearing-test'), false)->assertSee('Take the free test');
        $this->get('/services')->assertOk()->assertSee(route('hearing-test'), false);

        $this->get('/language/ur');
        $this->get('/hearing-test')->assertOk()->assertSee('dir="rtl"', false)->assertSee('مفت آن لائن سماعت ٹیسٹ');
    }

    public function test_finishing_shows_a_result_without_saving_anything(): void
    {
        Volt::test('hearing-test')
            ->call('finish', $this->answers(), $this->tones(['right' => [2000, 4000]]))
            ->assertHasNoErrors()
            ->assertSet('result.level', HearingScreen::SOON)
            ->assertSee('A full hearing test is recommended')
            ->assertSee('Book a full hearing test');

        $this->assertSame(0, Appointment::count());
        $this->assertNull(session('hearing_screen'));
    }

    public function test_bad_input_shows_an_error(): void
    {
        Volt::test('hearing-test')
            ->call('finish', ['repeat' => 9], [])
            ->assertHasErrors('test')
            ->assertSet('result', null);
    }

    public function test_result_is_attached_to_the_booking_that_follows(): void
    {
        $test = Volt::test('hearing-test')
            ->call('finish', $this->answers(HearingScreen::NO, ['tinnitus' => 1]), $this->tones(['left' => [4000]]))
            ->call('bookFullTest');

        $test->assertRedirect(route('book', ['tests' => 'pure-tone-audiometry-pta,tympanometry,tinnitus-evaluation-therapy']));
        $this->assertSame(HearingScreen::CHECK, session('hearing_screen')['level']);

        // The suggested tests arrive ticked (checked in the page's Livewire snapshot).
        $ids = Service::whereIn('slug', ['pure-tone-audiometry-pta', 'tympanometry', 'tinnitus-evaluation-therapy'])->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
        $page = $this->get(route('book', ['tests' => 'pure-tone-audiometry-pta,tympanometry,tinnitus-evaluation-therapy']))
            ->assertOk()
            ->assertSee('Your online hearing test result will be sent with this booking');
        preg_match('/&quot;selected&quot;:\[\[([^\]]*)\]/', $page->getContent(), $m);
        $ticked = collect(explode(',', str_replace('&quot;', '', $m[1] ?? '')))->sort()->values()->all();
        $this->assertSame($ids, $ticked);

        Volt::test('book')
            ->assertSet('withScreening', true)
            ->set('selected', Service::where('slug', 'tympanometry')->pluck('id')->map(fn ($id) => (string) $id)->all())
            ->set('date', '2026-12-17')
            ->set('patient_name', 'Sara Ali')->set('phone', '0300 7654321')->set('age', '28')->set('gender', 'female')
            ->call('submit')->assertHasNoErrors();

        $appointment = Appointment::sole();
        $this->assertSame(HearingScreen::CHECK, $appointment->screening['level']);
        $this->assertFalse($appointment->screening['tones']['left'][4000]);
        $this->assertNull(session('hearing_screen'), 'The result is only sent with one booking.');
    }

    public function test_patient_can_choose_not_to_send_the_result(): void
    {
        session()->put('hearing_screen', HearingScreen::evaluate($this->answers(), $this->tones()));

        Volt::test('book')
            ->assertSet('withScreening', true)
            ->call('removeScreening')
            ->assertSet('withScreening', false)
            ->set('selected', Service::where('slug', 'tympanometry')->pluck('id')->map(fn ($id) => (string) $id)->all())
            ->set('date', '2026-12-17')
            ->set('patient_name', 'Sara Ali')->set('phone', '0300 7654321')->set('age', '28')->set('gender', 'female')
            ->call('submit')->assertHasNoErrors();

        $this->assertNull(Appointment::sole()->screening);
    }

    public function test_old_results_are_not_attached(): void
    {
        session()->put('hearing_screen', HearingScreen::evaluate($this->answers(), $this->tones()));
        Carbon::setTestNow(now()->addHours(HearingScreen::ATTACH_HOURS + 1));

        Volt::test('book')->assertSet('withScreening', false)->assertDontSee('Your online hearing test result');
    }

    public function test_admin_sees_the_attached_result(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $appointment = Appointment::create([
            'reference' => Appointment::newReference(), 'patient_name' => 'Sara Ali', 'phone' => '0300 7654321',
            'age' => 28, 'gender' => 'female', 'preferred_date' => '2026-12-17',
            'screening' => HearingScreen::evaluate($this->answers(HearingScreen::NO, ['noise' => 2]), $this->tones(['right' => [4000]])),
        ]);

        $this->actingAs($admin);
        $this->get('/admin/appointments')->assertOk()->assertSee('Online test');
        Volt::test('admin.appointments')->call('show', $appointment->id)
            ->assertSee('Online hearing test')
            ->assertSee('Some signs worth checking')
            ->assertSee('Is it hard to follow talk in a busy room or a group?')
            ->assertSee('Missed');
    }
}
