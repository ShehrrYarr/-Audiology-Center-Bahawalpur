<?php

namespace Tests\Feature;

use App\Models\Service;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ServiceSeeder::class);
    }

    public function test_every_service_has_page_text_in_both_languages_and_a_photo(): void
    {
        $pages = require database_path('seeders/data/service-pages.php');

        $this->assertCount(24, Service::all());
        $this->assertEqualsCanonicalizing(Service::pluck('slug')->all(), array_keys($pages), 'Page text keys must match the service slugs.');

        foreach (Service::all() as $service) {
            foreach (['en', 'ur'] as $locale) {
                $this->assertNotEmpty($service->details[$locale] ?? null, "{$service->slug} has no {$locale} details");
                $this->assertNotEmpty($service->audience[$locale] ?? null, "{$service->slug} has no {$locale} audience");
            }
            $this->assertCount(count($service->audience['en']), $service->audience['ur'], "{$service->slug}: Urdu list length differs");
            $this->assertNotNull($service->photoUrl(), "{$service->slug} has no photo");
        }
    }

    public function test_service_page_shows_text_photo_and_booking_link(): void
    {
        $service = Service::where('slug', 'tympanometry')->firstOrFail();

        $this->get(route('services.show', 'tympanometry'))
            ->assertOk()
            ->assertSee('<title>Tympanometry · ', false)
            ->assertSee('<meta name="description" content="'.e($service->tr('summary')).'"', false)
            ->assertSee('images/services/tympanometry.webp', false)
            ->assertSee('About this service')
            ->assertSee('Who it’s for')
            ->assertSee($service->audience['en'][0])
            ->assertSee(e(route('book', ['tests' => 'tympanometry'])), false);
    }

    public function test_service_page_in_urdu(): void
    {
        $service = Service::where('slug', 'ear-mould')->firstOrFail();

        $this->withSession(['locale' => 'ur'])
            ->get(route('services.show', 'ear-mould'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee($service->name['ur'])
            ->assertSee($service->audience['ur'][0])
            ->assertSee('یہ کس کے لیے ہے');
    }

    public function test_unknown_or_hidden_service_is_not_found(): void
    {
        $this->get(route('services.show', 'no-such-service'))->assertNotFound();

        Service::where('slug', 'tympanometry')->update(['is_active' => false]);
        $this->get(route('services.show', 'tympanometry'))->assertNotFound();
    }

    public function test_services_page_links_each_card_to_its_page(): void
    {
        $response = $this->get(route('services'))->assertOk();

        foreach (Service::all() as $service) {
            $response->assertSee('href="'.route('services.show', $service->slug).'"', false);
        }
    }
}
