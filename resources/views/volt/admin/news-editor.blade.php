<?php

use App\Models\NewsImage;
use App\Models\NewsPost;
use App\Support\NewsBody;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Volt\Component;

new #[Layout('layouts.admin')] class extends Component
{
    #[Locked]
    public ?int $postId = null;

    public function mount(?int $id = null): void
    {
        $this->postId = $id ? NewsPost::findOrFail($id)->id : null;
    }

    public function rendering($view): void
    {
        $view->title($this->postId ? 'Edit news' : 'New post');
    }

    /** Fetched when the editor starts, so going back in the browser never shows old text. */
    #[Renderless]
    public function load(): array
    {
        $post = $this->postId ? NewsPost::with('images')->findOrFail($this->postId) : null;

        return [
            'title' => ['en' => $post->title['en'] ?? '', 'ur' => $post->title['ur'] ?? ''],
            'body' => ['en' => $post->body['en'] ?? null, 'ur' => $post->body['ur'] ?? null],
            'pictures' => $post ? $post->images->map->forEditor()->values()->all() : [],
            'post' => $this->describe($post),
        ];
    }

    /**
     * The document comes as a JSON string: it nests deeper than Livewire allows for normal data.
     *
     * @param  string  $action  save (keep as it is), publish or hide
     */
    #[Renderless]
    public function save(string $payload, string $action): array
    {
        $data = strlen($payload) <= 500_000 ? json_decode($payload, true, 64) : null;
        if (! is_array($data) || ! in_array($action, ['save', 'publish', 'hide'], true)) {
            return ['errors' => ['This post is too long to save. Try splitting it into two.']];
        }

        $post = $this->postId ? NewsPost::find($this->postId) : new NewsPost(['is_published' => false]);
        if (! $post) {
            return ['errors' => ['This post was deleted. Your text is still in this browser; copy it into a new post.']];
        }
        if ($post->exists && ($data['revision'] ?? null) !== $post->revision()) {
            return ['errors' => ['This post was changed in another tab or on another device. Reload the page to see that version. Your text is kept in this browser.']];
        }

        $title = array_filter(array_map(fn ($l) => Str::squish((string) ($data['title'][$l] ?? '')), ['en' => 'en', 'ur' => 'ur']), fn ($t) => $t !== '');
        $body = array_filter(array_map(fn ($l) => $data['body'][$l] ?? null, ['en' => 'en', 'ur' => 'ur']), fn ($doc) => is_array($doc) && ($doc['type'] ?? '') === 'doc' && ! NewsBody::isEmpty($doc));
        $live = $action === 'publish' || ($action === 'save' && $post->is_published);
        $imageIds = array_values(array_unique(array_merge(...array_values(array_map(fn ($doc) => NewsBody::imageIds($doc), $body)) ?: [[]])));

        $errors = array_keys(array_filter([
            'Write a title in English.' => ! isset($title['en']),
            'Keep each title under 150 characters.' => collect($title)->contains(fn ($t) => mb_strlen($t) > 150),
            'Write the English text before publishing.' => $live && ! isset($body['en']),
            'The Urdu text needs an Urdu title.' => $live && isset($body['ur']) && ! isset($title['ur']),
            'The Urdu title needs Urdu text. Add it, or clear the Urdu title.' => $live && isset($title['ur']) && ! isset($body['ur']),
            'A post can have up to '.NewsImage::MAX_PER_POST.' pictures.' => count($imageIds) > NewsImage::MAX_PER_POST,
        ]));

        $usable = NewsImage::whereKey($imageIds)->where(fn ($q) => $q->whereNull('news_post_id')->when($post->exists, fn ($q) => $q->orWhere('news_post_id', $post->id)))->count();
        if (! $errors && $usable !== count($imageIds)) {
            $errors[] = 'One of the pictures is no longer available. Remove it and add it again.';
        }
        if ($errors) {
            return ['errors' => $errors];
        }

        $isNew = ! $post->exists;
        $wasLive = (bool) $post->is_published;

        DB::transaction(function () use ($post, $title, $body, $imageIds, $action) {
            // The web address follows the title until the post is first published, then stays put
            if (! $post->published_at) {
                $post->slug = NewsPost::uniqueSlug($title['en'], $post->id);
            }
            $post->fill(['title' => $title, 'body' => $body])->save();

            if ($action === 'publish') {
                $post->publish();
            } elseif ($action === 'hide') {
                $post->update(['is_published' => false]);
            }

            NewsImage::where('news_post_id', $post->id)->whereKeyNot($imageIds)->update(['news_post_id' => null]);
            NewsImage::whereKey($imageIds)->update(['news_post_id' => $post->id]);
        });
        NewsImage::pruneUnused();

        $message = match (true) {
            $action === 'hide' => 'Post hidden from the website.',
            $action === 'publish' && ! $wasLive => 'Published. It’s now on the website.',
            $live => 'Changes are live on the website.',
            default => 'Draft saved. Only you can see it.',
        };

        if ($isNew) {
            // Not flash(): Livewire drops flashed messages when it isn't doing the redirect itself
            session()->put('news-saved', $message);

            return ['redirect' => route('admin.news.edit', $post->id)];
        }

        return ['post' => $this->describe($post->fresh()), 'message' => $message];
    }

    private function describe(?NewsPost $post): array
    {
        return $post
            ? ['id' => $post->id, 'status' => $post->is_published ? 'published' : 'draft', 'revision' => $post->revision(), 'viewUrl' => route('news.show', $post->slug)]
            : ['id' => null, 'status' => 'new', 'revision' => null, 'viewUrl' => null];
    }
}; ?>

@php
    $button = 'grid size-9 shrink-0 place-items-center rounded-lg text-ink/70 transition hover:bg-ink/5 hover:text-ink disabled:pointer-events-none disabled:opacity-30';
    $groups = [
        [['h2', 'Heading', 'toggleHeading', "{ level: 2 }"], ['h3', 'Small heading', 'toggleHeading', "{ level: 3 }"]],
        [['bold', 'Bold', 'toggleBold'], ['italic', 'Italic', 'toggleItalic'], ['underline', 'Underline', 'toggleUnderline'], ['strike', 'Strikethrough', 'toggleStrike']],
        'colours',
        [['bulletList', 'Bullet list', 'toggleBulletList', null, 'list-bullet'], ['orderedList', 'Numbered list', 'toggleOrderedList', null, 'list-number'], ['blockquote', 'Quote', 'toggleBlockquote', null, 'quote'], ['hr', 'Divider line', 'setHorizontalRule', null, 'minus']],
        'inserts',
        [['undo', 'Undo', 'undo'], ['redo', 'Redo', 'redo']],
    ];
@endphp

<div>
    <div wire:ignore x-data="newsEditor({ userId: {{ auth()->id() }}, uploadUrl: @js(route('admin.news.images')) })" class="mx-auto max-w-4xl">
        {{-- Heading and actions --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <a href="{{ route('admin.news') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink/55 hover:text-sea-700"><x-icon name="arrow-left" class="size-4" /> All news</a>
                <h1 class="font-display mt-1 flex items-center gap-3 text-3xl font-semibold tracking-tight sm:text-4xl">
                    {{ $postId ? 'Edit post' : 'New post' }}
                    <span x-cloak x-show="post.status === 'published'" class="rounded-full bg-sea-100 px-2.5 py-1 font-sans text-xs font-bold tracking-normal text-sea-800">Published</span>
                    <span x-cloak x-show="post.status === 'draft'" class="rounded-full bg-amber-100 px-2.5 py-1 font-sans text-xs font-bold tracking-normal text-amber-800">Draft</span>
                </h1>
            </div>
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <a x-cloak x-show="post.viewUrl" :href="post.viewUrl" target="_blank" class="btn-ghost !px-4 !py-2.5"><x-icon name="eye" class="size-4" /> <span x-text="post.status === 'published' ? 'View' : 'Preview'"></span></a>
                <button type="button" @click="save(post.status === 'published' ? 'hide' : 'save')" :disabled="!!busy || !ready" class="btn-ghost flex-1 !px-4 !py-2.5 sm:flex-none"
                        x-text="post.status === 'published' ? 'Hide' : (busy === 'save' ? 'Saving…' : 'Save draft')">Save draft</button>
                <button type="button" @click="save(post.status === 'published' ? 'save' : 'publish')" :disabled="!!busy || !ready" class="btn-primary flex-1 !px-5 !py-2.5 sm:flex-none"
                        x-text="post.status === 'published' ? (busy === 'save' ? 'Saving…' : 'Save changes') : (busy === 'publish' ? 'Publishing…' : 'Publish')">Publish</button>
            </div>
        </div>

        @if ($saved = session()->pull('news-saved'))
            <p class="mt-4 flex items-center gap-2 rounded-2xl bg-sea-50 px-4 py-3 text-sm font-semibold text-sea-800 ring-1 ring-sea-100"><x-icon name="check" class="size-4" stroke="2.6" /> {{ $saved }}</p>
        @endif

        {{-- Messages --}}
        <div x-ref="errors" x-cloak x-show="errors.length" role="alert" class="mt-4 rounded-2xl bg-coral-50 px-4 py-3 text-sm font-medium text-coral-600 ring-1 ring-coral-200">
            <template x-for="error in errors" :key="error"><p x-text="error"></p></template>
        </div>
        <div x-cloak x-show="restored" class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
            <p>Picked up where you left off. These changes are only in this browser until you save.</p>
            <button type="button" @click="discard()" class="font-bold underline underline-offset-2">Discard them</button>
        </div>
        <div x-cloak x-show="older" class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
            <p>This browser also has unsaved text from <span x-text="older?.when"></span>. The post was changed after that.</p>
            <span class="flex gap-4"><button type="button" @click="useOlder()" class="font-bold underline underline-offset-2">Use that text</button><button type="button" @click="dropOlder()" class="font-bold underline underline-offset-2">Delete it</button></span>
        </div>

        <div class="card mt-5">
            {{-- Language --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink/8 px-4 py-3 sm:px-6">
                <div class="flex rounded-full bg-paper p-1" role="tablist" aria-label="Language">
                    <button type="button" role="tab" @click="switchTo('en')" :aria-selected="lang === 'en'" class="rounded-full px-4 py-1.5 text-sm font-semibold transition" :class="lang === 'en' ? 'bg-ink text-paper' : 'text-ink/60'">English</button>
                    <button type="button" role="tab" @click="switchTo('ur')" :aria-selected="lang === 'ur'" class="rounded-full px-4 py-1.5 text-sm font-semibold transition" :class="lang === 'ur' ? 'bg-ink text-paper' : 'text-ink/60'">Urdu <span class="font-normal opacity-70">(optional)</span></button>
                </div>
                <p class="text-xs text-ink/50" aria-live="polite">
                    <span x-show="!draftState">Your draft is saved in this browser as you type</span>
                    <span x-cloak x-show="draftState === 'typing'">Saving in this browser…</span>
                    <span x-cloak x-show="draftState === 'saved'" class="inline-flex items-center gap-1"><x-icon name="check" class="size-3.5 text-sea-600" stroke="2.6" /> Draft saved in this browser, <span x-text="draftTime"></span></span>
                    <span x-cloak x-show="draftState === 'failed'" class="font-semibold text-coral-600">This browser can’t keep drafts. Use Save draft often.</span>
                </p>
            </div>

            {{-- Titles --}}
            <div class="px-4 pt-5 sm:px-8">
                {{-- Grow with the text, so a long title is never cut off --}}
                <div x-show="lang === 'en'">
                    <textarea x-model="title.en" x-effect="title.en, lang, ready; grow($el)" @keydown.enter.prevent rows="1" maxlength="150" placeholder="Title" aria-label="Title in English" :disabled="!!busy"
                              class="font-display block w-full resize-none overflow-hidden border-0 bg-transparent px-0 py-1 text-2xl leading-[1.35] font-semibold tracking-tight placeholder:text-ink/30 focus:ring-0 focus:outline-none sm:text-4xl"></textarea>
                </div>
                <div x-cloak x-show="lang === 'ur'" lang="ur" dir="rtl">
                    <textarea x-model="title.ur" x-effect="title.ur, lang, ready; grow($el)" @keydown.enter.prevent rows="1" maxlength="150" placeholder="عنوان" aria-label="Title in Urdu" :disabled="!!busy"
                              class="block w-full resize-none overflow-hidden border-0 bg-transparent p-0 text-2xl leading-[2.2] font-bold placeholder:text-ink/30 focus:ring-0 focus:outline-none sm:text-3xl"></textarea>
                </div>
            </div>

            {{-- Toolbar --}}
            <div class="sticky top-14 z-20 mt-4 border-y border-ink/8 bg-white lg:top-0">
                <div class="no-scrollbar flex items-center gap-0.5 overflow-x-auto px-2 py-1.5 sm:flex-wrap sm:px-4" role="toolbar" aria-label="Formatting" @mousedown.prevent>
                    @foreach ($groups as $group)
                        @if (! $loop->first) <span class="mx-1 h-6 w-px shrink-0 bg-ink/10"></span> @endif
                        @if ($group === 'colours')
                            <button type="button" class="{{ $button }}" title="Text colour" aria-label="Text colour" :aria-expanded="panel === 'color'" @click="toggle('color')">
                                <span class="grid place-items-center"><x-icon name="text-color" class="size-4" /><span class="mt-0.5 h-1 w-4 rounded-full" :style="`background:${active.color ?? '#0f2427'}`"></span></span>
                            </button>
                            <button type="button" class="{{ $button }}" title="Highlight" aria-label="Highlight" :aria-expanded="panel === 'highlight'" @click="toggle('highlight')">
                                <span class="grid place-items-center"><x-icon name="highlight" class="size-4" /><span class="mt-0.5 h-1 w-4 rounded-full" :style="`background:${active.highlight ?? '#d9dcdc'}`"></span></span>
                            </button>
                        @elseif ($group === 'inserts')
                            <button type="button" class="{{ $button }}" title="Link" aria-label="Link" :class="active.link && '!bg-sea-100 !text-sea-800'" :aria-expanded="panel === 'link'" @click="toggle('link')"><x-icon name="link" class="size-[18px]" /></button>
                            <button type="button" class="{{ $button }}" title="Picture" aria-label="Add picture" @click="$refs.file.click()"><x-icon name="image" class="size-[18px]" /></button>
                            <button type="button" class="{{ $button }}" title="YouTube video" aria-label="YouTube video" :aria-expanded="panel === 'video'" @click="toggle('video')"><x-icon name="video" class="size-[18px]" /></button>
                            <button type="button" class="{{ $button }}" title="Table" aria-label="Table" :class="active.table && '!bg-sea-100 !text-sea-800'" @click="active.table || run('insertTable', { rows: 3, cols: 3, withHeaderRow: true })"><x-icon name="table" class="size-[18px]" /></button>
                        @else
                            @foreach ($group as $item)
                                <button type="button" class="{{ $button }}" title="{{ $item[1] }}" aria-label="{{ $item[1] }}"
                                        @if (in_array($item[0], ['undo', 'redo'])) :disabled="!active.{{ $item[0] }}" @elseif ($item[0] !== 'hr') :aria-pressed="!!active.{{ $item[0] }}" :class="active.{{ $item[0] }} && '!bg-sea-100 !text-sea-800'" @endif
                                        @click="run('{{ $item[2] }}'{{ ($item[3] ?? null) ? ', '.$item[3] : '' }})">
                                    @if (in_array($item[0], ['h2', 'h3']))
                                        <span class="text-sm font-bold">{{ strtoupper($item[0]) }}</span>
                                    @else
                                        <x-icon :name="$item[4] ?? $item[0]" class="size-[18px]" />
                                    @endif
                                </button>
                            @endforeach
                        @endif
                    @endforeach
                    <input type="file" x-ref="file" class="hidden" accept="image/jpeg,image/png,image/webp" multiple @change="addPictures($event.target.files); $event.target.value = ''">
                </div>

                {{-- Options for the chosen tool --}}
                <div x-cloak x-show="panel === 'link'" class="flex flex-wrap items-center gap-2 border-t border-ink/8 bg-paper/60 px-4 py-2.5">
                    <input x-ref="linkField" x-model="field" @keydown.enter.prevent="applyLink()" @keydown.escape="panel = null" placeholder="Paste a link, email or phone number" aria-label="Link address" dir="ltr" class="field !w-auto min-w-0 flex-1 !rounded-xl !px-3 !py-2 text-sm">
                    <button type="button" @click="applyLink()" class="btn-dark !px-4 !py-2">Apply</button>
                    <button type="button" x-show="active.link" @click="field = ''; applyLink()" class="btn-ghost !px-4 !py-2">Remove link</button>
                </div>
                <div x-cloak x-show="panel === 'video'" class="flex flex-wrap items-center gap-2 border-t border-ink/8 bg-paper/60 px-4 py-2.5">
                    <input x-ref="videoField" x-model="field" @keydown.enter.prevent="applyVideo()" @keydown.escape="panel = null" placeholder="Paste a YouTube link" aria-label="YouTube link" dir="ltr" class="field !w-auto min-w-0 flex-1 !rounded-xl !px-3 !py-2 text-sm">
                    <button type="button" @click="applyVideo()" class="btn-dark !px-4 !py-2">Add video</button>
                </div>
                <div x-cloak x-show="panel === 'color'" @mousedown.prevent class="flex flex-wrap items-center gap-2 border-t border-ink/8 bg-paper/60 px-4 py-2.5">
                    <button type="button" @click="setColor(null)" class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold ring-1 ring-ink/10">Normal</button>
                    @foreach (NewsBody::COLORS as $hex => $name)
                        <button type="button" @click="setColor('{{ $hex }}')" title="{{ $name }}" aria-label="{{ $name }} text" class="size-8 rounded-full ring-2 ring-white ring-offset-1" :class="active.color === '{{ $hex }}' && '!ring-ink'" style="background:{{ $hex }}"></button>
                    @endforeach
                </div>
                <div x-cloak x-show="panel === 'highlight'" @mousedown.prevent class="flex flex-wrap items-center gap-2 border-t border-ink/8 bg-paper/60 px-4 py-2.5">
                    <button type="button" @click="setHighlight(null)" class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold ring-1 ring-ink/10">None</button>
                    @foreach (NewsBody::HIGHLIGHTS as $hex => $name)
                        <button type="button" @click="setHighlight('{{ $hex }}')" title="{{ $name }}" aria-label="{{ $name }} highlight" class="size-8 rounded-full ring-2 ring-white ring-offset-1" :class="active.highlight === '{{ $hex }}' && '!ring-ink'" style="background:{{ $hex }}"></button>
                    @endforeach
                </div>
                <div x-cloak x-show="active.table" @mousedown.prevent class="no-scrollbar flex items-center gap-1.5 overflow-x-auto border-t border-ink/8 bg-paper/60 px-4 py-2 text-xs font-semibold whitespace-nowrap">
                    @foreach (['addRowAfter' => 'Add row', 'addColumnAfter' => 'Add column', 'deleteRow' => 'Delete row', 'deleteColumn' => 'Delete column', 'toggleHeaderRow' => 'Header row', 'deleteTable' => 'Delete table'] as $command => $label)
                        <button type="button" @click="run('{{ $command }}')" class="rounded-full bg-white px-3 py-1.5 ring-1 ring-ink/10 hover:ring-ink/30 {{ $command === 'deleteTable' ? 'text-coral-600' : '' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div x-cloak x-show="caption !== null" class="flex items-center gap-2 border-t border-ink/8 bg-paper/60 px-4 py-2.5">
                    <label for="caption" class="shrink-0 text-xs font-semibold text-ink/60">Caption</label>
                    <input id="caption" :value="caption" @input="setCaption($event.target.value)" maxlength="200" placeholder="Describe the picture (optional)" :dir="lang === 'ur' ? 'rtl' : 'ltr'" class="field min-w-0 flex-1 !rounded-xl !px-3 !py-2 text-sm">
                </div>
            </div>

            {{-- Text --}}
            <div class="px-4 py-6 sm:px-8">
                <p x-show="!ready" class="min-h-72 text-ink/40">Loading the editor…</p>
                <div x-show="lang === 'en'"><div x-ref="en" class="news-editor"></div></div>
                <div x-cloak x-show="lang === 'ur'"><div x-ref="ur" class="news-editor"></div></div>
            </div>

            {{-- Pictures --}}
            <div class="border-t border-ink/8 px-4 py-5 sm:px-8">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-sm font-semibold">Pictures <span class="font-normal text-ink/50"><span x-text="pictures.length">0</span> of {{ NewsImage::MAX_PER_POST }}</span></h2>
                    <p class="text-xs text-ink/50">Large photos are shrunk to {{ NewsImage::MAX_KB }} KB for you. The first one is also the cover.</p>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-3 sm:max-w-md">
                    <template x-for="picture in pictures" :key="picture.id">
                        <div class="relative">
                            <button type="button" @click="insertPicture(picture)" class="block aspect-[4/3] w-full overflow-hidden rounded-xl bg-sand" title="Add to the text again" aria-label="Add this picture to the text">
                                <img :src="picture.src" alt="" class="size-full object-cover" :class="!used.includes(picture.id) && 'opacity-40'">
                            </button>
                            <span x-show="!used.includes(picture.id)" class="pointer-events-none absolute inset-x-1 bottom-1 rounded-lg bg-ink/75 px-1.5 py-1 text-center text-[10px] font-semibold text-paper">Not used, tap to add</span>
                            <button type="button" @click="removePicture(picture.id)" class="absolute -end-2 -top-2 grid size-7 place-items-center rounded-full bg-ink text-paper shadow" aria-label="Remove this picture"><x-icon name="x" class="size-3.5" stroke="2.6" /></button>
                        </div>
                    </template>
                    <button type="button" x-show="pictures.length + uploading < {{ NewsImage::MAX_PER_POST }}" @click="$refs.file.click()" class="grid aspect-[4/3] place-items-center content-center gap-1 rounded-xl border-2 border-dashed border-ink/15 text-xs font-semibold text-ink/50 hover:border-sea-500 hover:text-sea-700">
                        <x-icon name="image" class="size-5" /> Add picture
                    </button>
                    <div x-cloak x-show="uploading" class="grid aspect-[4/3] animate-pulse place-items-center rounded-xl bg-sand text-xs font-semibold text-ink/50">Uploading…</div>
                </div>
            </div>
        </div>

        {{-- Short message --}}
        <div x-cloak x-show="notice" x-transition role="status" class="fixed inset-x-4 bottom-24 z-40 mx-auto w-fit max-w-md rounded-2xl bg-ink px-4 py-3 text-sm font-semibold text-paper shadow-2xl lg:bottom-8" x-text="notice"></div>
    </div>
</div>
