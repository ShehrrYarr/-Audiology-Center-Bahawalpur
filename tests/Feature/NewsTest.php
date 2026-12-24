<?php

namespace Tests\Feature;

use App\Models\NewsImage;
use App\Models\NewsPost;
use App\Models\User;
use App\Support\NewsBody;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function admin(): self
    {
        return $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    private function doc(string $text, array $more = []): array
    {
        return ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]], ...$more]];
    }

    private function news(array $attrs = []): NewsPost
    {
        static $n = 0;
        $title = $attrs['title'] ?? ['en' => 'Post '.++$n];

        return NewsPost::create($attrs + ['slug' => NewsPost::uniqueSlug($title['en']), 'title' => $title, 'body' => ['en' => $this->doc('Some news text.')], 'is_published' => true, 'published_at' => now()]);
    }

    private function image(?int $postId = null): NewsImage
    {
        $image = NewsImage::fromUpload(UploadedFile::fake()->image('p.jpg', 400, 300));
        $image->update(['news_post_id' => $postId]);

        return $image;
    }

    private function picture(NewsImage $image, string $caption = ''): array
    {
        return ['type' => 'picture', 'attrs' => ['id' => $image->id, 'src' => 'x', 'caption' => $caption]];
    }

    /** Calls save() the way the editor does and returns its answer. */
    private function saveAs(?NewsPost $post, array $title, array $body, string $action): array
    {
        $payload = json_encode(['title' => $title + ['en' => '', 'ur' => ''], 'body' => $body + ['en' => null, 'ur' => null], 'revision' => $post?->fresh()->revision()]);

        return Volt::test('admin.news-editor', ['id' => $post?->id])->call('save', $payload, $action)->effects['returns'][0];
    }

    public function test_menu_footer_and_empty_news_page(): void
    {
        $html = $this->get('/news')->assertOk()->assertSee('No news yet')->getContent();
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'href="'.route('news').'"')); // top menu, phone menu, footer

        preg_match('~<nav class="hidden.*?</nav>~s', $html, $desktop);
        $this->assertStringNotContainsString(route('track'), $desktop[0]);
        $this->assertStringContainsString(route('track'), $html);
    }

    public function test_only_admins_reach_the_editor_and_upload(): void
    {
        $post = $this->news();
        foreach (['/admin/news', '/admin/news/create', "/admin/news/{$post->id}/edit"] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->postJson('/admin/news/images')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->get('/admin/news')->assertForbidden();

        $this->admin()->get('/admin/news')->assertOk()->assertSee($post->title['en']);
        $this->get('/admin/news/create')->assertOk()->assertSee('newsEditor(', false)->assertSee('build/assets/news-editor', false);
        $this->get("/admin/news/{$post->id}/edit")->assertOk();
        $this->get('/admin/news/999/edit')->assertNotFound();
    }

    public function test_pictures_over_250_kb_or_not_pictures_are_refused(): void
    {
        $this->admin();
        $this->postJson('/admin/news/images', ['image' => UploadedFile::fake()->image('ok.jpg', 800, 600)->size(250)])
            ->assertCreated()->assertJsonStructure(['id', 'src', 'width', 'height']);
        $this->postJson('/admin/news/images', ['image' => UploadedFile::fake()->image('big.jpg', 800, 600)->size(251)])->assertJsonValidationErrors('image');
        $this->postJson('/admin/news/images', ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertJsonValidationErrors('image');
        $this->postJson('/admin/news/images', ['image' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])->assertJsonValidationErrors('image');

        $this->assertSame(1, NewsImage::count());
    }

    public function test_draft_is_saved_then_published(): void
    {
        $this->admin();
        $image = $this->image();
        $result = $this->saveAs(null, ['en' => 'Free camp on Sunday'], ['en' => $this->doc('Join us.', [$this->picture($image, 'Our team')])], 'save');

        $post = NewsPost::sole();
        $this->assertSame(route('admin.news.edit', $post->id), $result['redirect']);
        $this->assertFalse($post->is_published);
        $this->get($result['redirect'])->assertSee('Draft saved. Only you can see it.');
        $this->get($result['redirect'])->assertDontSee('Draft saved. Only you can see it.');
        $this->assertSame($post->id, $image->fresh()->news_post_id);
        auth()->logout();
        $this->get('/news/free-camp-on-sunday')->assertNotFound();
        $this->get('/news')->assertDontSee('Free camp');

        $this->admin()->get('/news/free-camp-on-sunday')->assertOk()->assertSee('Only you can see it');
        $this->assertSame('published', $this->saveAs($post, ['en' => 'Free camp on Sunday'], $post->body, 'publish')['post']['status']);
        auth()->logout();

        $this->get('/news/free-camp-on-sunday')->assertOk()
            ->assertSee('Join us.')->assertSee('<figcaption>Our team</figcaption>', false)
            ->assertSee('property="og:image" content="'.$image->url().'"', false)
            ->assertSee('https://wa.me/?text=', false)->assertSee('Book appointment');
        $this->get('/')->assertSee('Latest from the centre')->assertSee('Free camp on Sunday');
    }

    public function test_address_stays_the_same_after_publishing(): void
    {
        $this->admin();
        $this->saveAs(null, ['en' => 'First title'], ['en' => $this->doc('Text')], 'save');
        $post = NewsPost::sole();
        $this->saveAs($post, ['en' => 'Second title'], ['en' => $this->doc('Text')], 'publish');
        $this->assertSame('second-title', $post->fresh()->slug);
        $this->saveAs($post, ['en' => 'Third title'], ['en' => $this->doc('Text')], 'save');
        $this->assertSame('second-title', $post->fresh()->slug);
        $this->assertSame('second-title-2', NewsPost::uniqueSlug('Second title'));
        $this->assertSame('news', NewsPost::uniqueSlug('؟؟؟'));
    }

    public function test_save_rules(): void
    {
        $this->admin();
        $text = $this->doc('Text');
        $this->assertSame(['Write a title in English.'], $this->saveAs(null, [], ['en' => $text], 'save')['errors']);
        $this->assertSame(['Write the English text before publishing.'], $this->saveAs(null, ['en' => 'T'], ['en' => $this->doc('  ')], 'publish')['errors']);
        $this->assertSame(['The Urdu text needs an Urdu title.'], $this->saveAs(null, ['en' => 'T'], ['en' => $text, 'ur' => $text], 'publish')['errors']);

        $four = array_map(fn () => $this->picture($this->image()), range(1, 4));
        $this->assertSame(['A post can have up to 3 pictures.'], $this->saveAs(null, ['en' => 'T'], ['en' => $this->doc('x', $four)], 'save')['errors']);
        // Also when they are split over the two languages
        $split = ['en' => $this->doc('x', array_slice($four, 0, 2)), 'ur' => $this->doc('x', array_slice($four, 2))];
        $this->assertSame(['A post can have up to 3 pictures.'], $this->saveAs(null, ['en' => 'T'], $split, 'save')['errors']);

        // The same picture in both languages counts once, but another post's picture can't be taken
        $three = array_slice($four, 0, 3);
        $this->assertArrayHasKey('redirect', $this->saveAs(null, ['en' => 'T'], ['en' => $this->doc('x', $three), 'ur' => $this->doc('x', $three)], 'save'));
        $this->assertStringContainsString('no longer available', $this->saveAs(null, ['en' => 'U'], ['en' => $this->doc('x', [$three[0]])], 'save')['errors'][0]);
        $this->assertSame(1, NewsPost::count());
    }

    public function test_a_change_made_elsewhere_is_not_overwritten(): void
    {
        $this->admin();
        $post = $this->news();
        $payload = json_encode(['title' => ['en' => 'Mine', 'ur' => ''], 'body' => ['en' => $this->doc('Mine')], 'revision' => 'older']);
        $result = Volt::test('admin.news-editor', ['id' => $post->id])->call('save', $payload, 'save')->effects['returns'][0];

        $this->assertStringContainsString('changed in another tab', $result['errors'][0]);
        $this->assertNotSame('Mine', $post->fresh()->title['en']);
    }

    public function test_urdu_shows_when_written_and_falls_back_to_english(): void
    {
        $this->news(['title' => ['en' => 'English only']]);
        $this->news(['title' => ['en' => 'Both', 'ur' => 'دونوں'], 'body' => ['en' => $this->doc('English body'), 'ur' => $this->doc('اردو متن')]]);

        $this->get('/news/both')->assertSee('English body')->assertDontSee('اردو متن');
        $this->withSession(['locale' => 'ur']);
        $this->get('/news/both')->assertSee('اردو متن')->assertSee('lang="ur" dir="rtl" class="prose-news', false);
        $this->get('/news/english-only')->assertOk()->assertSee('lang="en" dir="ltr" class="prose-news', false);
    }

    public function test_pinned_post_comes_first_and_only_one_is_pinned(): void
    {
        $old = $this->news(['title' => ['en' => 'Holiday notice'], 'published_at' => now()->subMonth()]);
        $new = $this->news(['title' => ['en' => 'Newest story']]);
        $this->get('/news')->assertSeeInOrder(['Newest story', 'Holiday notice']);

        $this->admin();
        Volt::test('admin.news')->call('togglePin', $new->id)->call('togglePin', $old->id);
        $this->assertSame([$old->id], NewsPost::where('is_pinned', true)->pluck('id')->all());
        $this->get('/news')->assertSeeInOrder(['Holiday notice', 'Newest story']);

        Volt::test('admin.news')->call('togglePin', $old->id);
        $this->assertSame(0, NewsPost::where('is_pinned', true)->count());
    }

    public function test_hide_and_delete(): void
    {
        $post = $this->news(['title' => ['en' => 'Going away']]);
        $image = $this->image($post->id);
        Storage::disk('public')->assertExists($image->path);
        $this->admin();

        Volt::test('admin.news')->call('hide', $post->id)->assertSee('Hidden');
        $this->get('/news')->assertDontSee('Going away');

        Volt::test('admin.news')->call('delete', $post->id);
        $this->assertSame(0, NewsPost::count() + NewsImage::count());
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_unused_pictures_are_cleaned_up_only_after_two_months(): void
    {
        $this->image();
        $old = $this->image();
        NewsImage::whereKey($old->id)->update(['updated_at' => now()->subDays(61)]);
        NewsImage::pruneUnused();

        $this->assertSame(1, NewsImage::count());
        Storage::disk('public')->assertMissing($old->path);
    }

    public function test_summary_leaves_out_headings(): void
    {
        $heading = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Who should come']]];
        $doc = $this->doc('Everyone.');
        array_unshift($doc['content'], $heading);

        $this->assertSame('Everyone.', $this->news(['body' => ['en' => $doc]])->excerpt());
        $this->assertSame('Who should come', $this->news(['body' => ['en' => ['type' => 'doc', 'content' => [$heading]]]])->excerpt());
    }

    public function test_body_only_outputs_safe_html(): void
    {
        $text = fn (string $t, array $marks = []) => ['type' => 'text', 'text' => $t, 'marks' => $marks];
        $html = NewsBody::render(['type' => 'doc', 'content' => [
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [$text('<script>alert(1)</script>')]],
            ['type' => 'paragraph', 'content' => [
                $text('bad', [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']]]),
                $text('good', [['type' => 'link', 'attrs' => ['href' => 'https://example.com/?a="b']]]),
                $text('teal', [['type' => 'textStyle', 'attrs' => ['color' => '#187168']]]),
                $text('pasted', [['type' => 'textStyle', 'attrs' => ['color' => 'rgb(194, 58, 23)']]]),
                $text('evil', [['type' => 'textStyle', 'attrs' => ['color' => 'red;background:url(x)']]]),
            ]],
            ['type' => 'paragraph'],
            ['type' => 'video', 'attrs' => ['id' => 'dQw4w9WgXcQ']],
            ['type' => 'video', 'attrs' => ['id' => '"><script>']],
            ['type' => 'picture', 'attrs' => ['id' => 12345]],
            ['type' => 'iframe', 'attrs' => ['src' => 'https://evil.test']],
            ['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [['type' => 'tableCell', 'attrs' => ['colspan' => 2], 'content' => []]]]]],
        ]], collect());

        $this->assertStringContainsString('<h2>&lt;script&gt;alert(1)&lt;/script&gt;</h2>', $html);
        $this->assertStringContainsString('<p>bad<a href="https://example.com/?a=&quot;b" target="_blank" rel="noopener">good</a><span style="color:#187168">teal</span><span style="color:#c23a17">pasted</span>evil</p>', $html);
        $this->assertStringNotContainsString('<p></p>', $html);
        $this->assertSame(1, substr_count($html, '<iframe'));
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ"', $html);
        $this->assertStringContainsString('<td colspan="2"></td>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('evil.test', $html);
    }
}
