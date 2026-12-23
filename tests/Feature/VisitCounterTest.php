<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Volt\Volt;
use Tests\TestCase;

class VisitCounterTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-24 10:00:00'));
        $this->withHeader('User-Agent', self::PHONE);
    }

    public function test_new_visitor_gets_a_cookie_and_is_counted(): void
    {
        $this->post('/visit')->assertNoContent()->assertCookie(Visit::COOKIE);

        $this->assertSame(['visitors' => 1, 'views' => 1], Visit::totals());
        $this->assertTrue(Str::isUuid(Visit::first()->visitor_id));
    }

    public function test_same_visitor_is_one_person_with_many_views(): void
    {
        $id = (string) Str::uuid();
        $this->withCookie(Visit::COOKIE, $id)->post('/visit');
        $this->withCookie(Visit::COOKIE, $id)->post('/visit');
        $this->travel(1)->days();
        $this->withCookie(Visit::COOKIE, $id)->post('/visit');

        $this->assertSame(2, Visit::count());
        $this->assertSame(['visitors' => 1, 'views' => 3], Visit::totals());
        $this->assertSame(['visitors' => 1, 'views' => 1], Visit::totals(CarbonImmutable::today()));
    }

    public function test_admins_and_bots_are_not_counted(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')->post('/visit')->assertNoContent();
        $this->withHeader('User-Agent', self::PHONE)->actingAs(User::factory()->create(['is_admin' => true]))->post('/visit')->assertNoContent();

        $this->assertSame(0, Visit::count());
    }

    public function test_a_tampered_cookie_is_replaced(): void
    {
        $this->withCookie(Visit::COOKIE, 'not-a-uuid')->post('/visit')->assertNoContent();

        $this->assertTrue(Str::isUuid(Visit::first()->visitor_id));
    }

    public function test_daily_fills_quiet_days_with_zero(): void
    {
        Visit::create(['visitor_id' => Str::uuid(), 'visited_on' => '2026-12-22', 'views' => 4]);
        Visit::create(['visitor_id' => Str::uuid(), 'visited_on' => '2026-12-22', 'views' => 1]);

        $days = Visit::daily(14);

        $this->assertCount(14, $days);
        $this->assertSame('2026-12-24', $days->last()['date']->toDateString());
        $this->assertSame([2, 5], [$days[11]['visitors'], $days[11]['views']]);
        $this->assertSame(0, $days->last()['visitors']);
    }

    public function test_dashboard_shows_visitor_numbers(): void
    {
        $id = (string) Str::uuid();
        foreach (['2026-12-24' => 3, '2026-12-20' => 2, '2026-12-01' => 1, '2026-10-01' => 5] as $date => $views) {
            Visit::create(['visitor_id' => $id, 'visited_on' => $date, 'views' => $views]);
        }
        Visit::create(['visitor_id' => Str::uuid(), 'visited_on' => '2026-10-01', 'views' => 1]);

        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Volt::test('admin.dashboard')
            ->assertSee('Website visitors')
            ->assertSee('Counting since 1 Oct 2026')
            ->assertViewHas('visitStats', fn ($s) => array_column($s, 'visitors') === [1, 1, 1, 2]
                && array_column($s, 'views') === [3, 5, 6, 12]);
    }

    public function test_dashboard_works_before_any_visits(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin')->assertOk()->assertSee('No visits counted yet');
    }
}
