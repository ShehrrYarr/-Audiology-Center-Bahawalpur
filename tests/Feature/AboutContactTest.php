<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Volt\Volt;
use Tests\TestCase;

class AboutContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_shows_both_founders_with_contact_buttons(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Safdar Ali')
            ->assertSee('M. Adnan Anwar')
            ->assertSee('Bahawal Victoria Hospital')
            ->assertSee('Gold Medalist')
            ->assertSee('images/team/safdar-ali.webp', false)
            ->assertSee('href="tel:+923007862185"', false)
            ->assertSee('href="https://wa.me/923138747770"', false);
    }

    public function test_about_page_lists_former_positions(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Previously')
            ->assertSeeInOrder(['Safdar Ali', 'DHQ Hospital Bahawalnagar', 'Audiology Centre Lahore', 'M. Adnan Anwar', 'Children Hospital Faisalabad', 'Audiology Centre Lahore']);
    }

    public function test_brand_logos_show_on_home_and_about(): void
    {
        foreach (['home', 'about'] as $page) {
            $response = $this->get(route($page))->assertOk()->assertSee('Brands we fit');
            foreach (['oticon', 'signia', 'rexton', 'interton', 'medel'] as $brand) {
                $response->assertSee("images/brands/{$brand}.webp", false);
            }
            foreach (['https://www.oticon.global/', 'https://www.signia.net/en/', 'https://www.rexton.com/en/', 'https://www.interton.com/en/', 'https://www.medel.com/'] as $url) {
                $response->assertSee('href="'.$url.'" target="_blank" rel="noopener noreferrer"', false);
                $this->assertFileExists(public_path("images/brands/{$brand}.webp"));
            }
        }
    }

    public function test_about_page_in_urdu(): void
    {
        $this->withSession(['locale' => 'ur'])->get(route('about'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('صفدر علی')
            ->assertSee('ہمارے بانی');
    }

    public function test_contact_page_shows_address_map_and_links(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Noor Mahal Road, Opposite F.G Inter College, Bahawalpur')
            ->assertSee('https://maps.google.com/maps?q=', false)
            ->assertSee(e(Settings::get('google_review_url')), false)
            ->assertSee(e(Settings::get('facebook_url')), false)
            ->assertSee(e(Settings::get('maps_url')), false);
    }

    public function test_menu_and_footer_link_to_both_pages(): void
    {
        $this->get(route('home'))
            ->assertSee('href="'.route('about').'"', false)
            ->assertSee('href="'.route('contact').'"', false);
    }

    public function test_message_is_saved(): void
    {
        Volt::test('contact')
            ->set('name', 'Ayesha Khan')
            ->set('phone', '0300 1234567')
            ->set('message', 'Do you test hearing for a 2 year old?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('sent', true)
            ->assertSet('name', '');

        $this->assertDatabaseHas('contact_messages', ['name' => 'Ayesha Khan', 'phone' => '0300 1234567', 'read_at' => null]);
    }

    public function test_message_needs_valid_fields(): void
    {
        Volt::test('contact')
            ->set('name', '')
            ->set('phone', 'abc')
            ->set('message', 'hi')
            ->call('send')
            ->assertHasErrors(['name', 'phone', 'message'])
            ->assertSet('sent', false);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_bot_filled_honeypot_is_ignored(): void
    {
        Volt::test('contact')
            ->set('name', 'Bot')
            ->set('phone', '0300 1234567')
            ->set('message', 'Buy cheap things now')
            ->set('website', 'http://spam.example')
            ->call('send')
            ->assertSet('sent', true);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_too_many_messages_are_blocked(): void
    {
        RateLimiter::clear('contact:127.0.0.1');

        for ($i = 0; $i < 6; $i++) {
            $component = Volt::test('contact')
                ->set('name', 'Visitor '.$i)
                ->set('phone', '0300 1234567')
                ->set('message', 'Question number '.$i)
                ->call('send');
        }

        $component->assertHasErrors('message');
        $this->assertDatabaseCount('contact_messages', 5);
    }

    public function test_admin_sees_messages_and_marks_them_read(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $message = ContactMessage::create(['name' => 'Bilal', 'phone' => '0312 7654321', 'message' => 'Is Saturday open?']);

        $this->actingAs($admin)->get(route('admin.messages'))
            ->assertOk()
            ->assertSee('Bilal')
            ->assertSee('Is Saturday open?')
            ->assertSee('https://wa.me/923127654321', false);

        $this->actingAs($admin);
        Volt::test('admin.messages')->call('toggleRead', $message->id);
        $this->assertNotNull($message->fresh()->read_at);

        Volt::test('admin.messages')->call('toggleRead', $message->id);
        $this->assertNull($message->fresh()->read_at);
    }

    public function test_guests_cannot_see_messages(): void
    {
        $this->get(route('admin.messages'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_change_contact_links(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Volt::test('admin.settings')
            ->set('facebook_url', 'https://www.facebook.com/example')
            ->set('google_review_url', 'not a link')
            ->call('save')
            ->assertHasErrors('google_review_url');

        Volt::test('admin.settings')
            ->set('facebook_url', 'https://www.facebook.com/example')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('https://www.facebook.com/example', Settings::get('facebook_url'));
    }
}
