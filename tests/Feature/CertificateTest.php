<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function add(string $person, string $title): Certificate
    {
        return Certificate::fromUpload($person, $title, UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 320, 240));
    }

    private function payload(array $changes = []): array
    {
        return $changes + ['person' => 'safdar-ali', 'title' => 'Mapping course', 'image' => UploadedFile::fake()->image('a.jpg', 1200, 900), 'thumb' => UploadedFile::fake()->image('b.jpg', 640, 480)];
    }

    private function admin(): self
    {
        return $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_only_admins_can_manage_certificates(): void
    {
        $this->get('/admin/certificates')->assertRedirect('/admin/login');
        $this->postJson('/admin/certificates', $this->payload())->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson('/admin/certificates', $this->payload())->assertForbidden();
        $this->assertSame(0, Certificate::count());

        $this->admin()->get('/admin/certificates')->assertOk()->assertSee('certificateUploader(', false)->assertSee('No certificates yet.');
    }

    public function test_upload_stores_both_sizes(): void
    {
        $this->admin()->postJson('/admin/certificates', $this->payload())->assertCreated();

        $c = Certificate::sole();
        $this->assertSame(['safdar-ali', 'Mapping course', 1200, 900], [$c->person, $c->title, $c->width, $c->height]);
        Storage::disk('public')->assertExists([$c->path, $c->thumb_path]);
    }

    public function test_bad_uploads_are_refused(): void
    {
        $this->admin();
        foreach ([
            'title' => ['title' => ' '],
            'person' => ['person' => 'someone-else'],
            'image' => ['image' => UploadedFile::fake()->image('big.jpg')->size(Certificate::MAX_KB + 1)],
            'thumb' => ['thumb' => UploadedFile::fake()->create('x.php', 5, 'application/x-php')],
        ] as $field => $change) {
            $this->postJson('/admin/certificates', $this->payload($change))->assertJsonValidationErrors($field);
        }
        $this->assertSame(0, Certificate::count());
    }

    public function test_about_page_hides_the_section_until_there_is_a_certificate(): void
    {
        $this->get('/about')->assertOk()->assertDontSee('certificates-title');

        $this->add('safdar-ali', 'Tinnitus <b>care</b>');
        $this->get('/about')->assertOk()->assertSee('certificates-title')->assertSee('Tinnitus <b>care</b>')
            ->assertDontSee("filter('all')", false); // nothing to filter with one person
        $this->withSession(['locale' => 'ur'])->get('/about')->assertSee('اسناد')->assertSee('صفدر علی');
    }

    public function test_wall_takes_turns_between_founders(): void
    {
        foreach (['S1', 'S2', 'S3'] as $t) {
            $this->add('safdar-ali', $t);
        }
        $this->add('adnan-anwar', 'A1');
        $this->add('left-the-centre', 'X1');

        $this->assertSame(['S1', 'A1', 'S2', 'S3'], Certificate::wall()->pluck('title')->all());
        $this->get('/about')->assertSee("filter('adnan-anwar')", false)->assertDontSee('X1');
    }

    public function test_admin_can_reorder_edit_and_delete(): void
    {
        [$a, $b, $c] = [$this->add('safdar-ali', 'A'), $this->add('safdar-ali', 'B'), $this->add('safdar-ali', 'C')];
        $order = fn () => Certificate::byPerson()['safdar-ali']->pluck('title')->implode('');

        $this->admin();
        $page = Volt::test('admin.certificates');
        $page->call('move', $a->id, '1');
        $this->assertSame('BAC', $order());
        $page->call('move', $c->id, 'first');
        $this->assertSame('CBA', $order());
        $page->call('move', $c->id, '-1');
        $this->assertSame('CBA', $order());

        $page->call('edit', $b->id)->set('title', '  ')->call('update')->assertHasErrors('title');
        $page->set('title', 'B2')->set('person', 'adnan-anwar')->call('update')->assertHasNoErrors()->assertSet('editing', null);
        $this->assertSame('CA', $order());
        $this->assertSame('B2', Certificate::byPerson()['adnan-anwar']->sole()->title);

        $page->call('delete', $a->id);
        $this->assertSame('C', $order());
        Storage::disk('public')->assertMissing([$a->path, $a->thumb_path]);
    }
}
