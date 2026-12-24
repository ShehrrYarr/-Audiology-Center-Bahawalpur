<?php

use App\Models\NewsPost;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('News')] class extends Component
{
    use WithPagination;

    #[Url(except: 'all')]
    public string $show = 'all';

    public function updatedShow(): void
    {
        $this->resetPage();
    }

    public function togglePin(int $id): void
    {
        NewsPost::findOrFail($id)->togglePin();
    }

    public function hide(int $id): void
    {
        NewsPost::findOrFail($id)->update(['is_published' => false]);
    }

    public function delete(int $id): void
    {
        NewsPost::findOrFail($id)->delete();
    }

    public function with(): array
    {
        return [
            'posts' => NewsPost::with('images')
                ->when($this->show === 'published', fn ($q) => $q->published())
                ->when($this->show === 'drafts', fn ($q) => $q->where('is_published', false))
                ->orderByDesc('is_pinned')->latest('updated_at')->latest('id')
                ->paginate(15),
        ];
    }
}; ?>

<div class="max-w-4xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">News</h1>
            <p class="mt-1 text-sm text-ink/55">Posts shown on the News page of your website.</p>
        </div>
        <a href="{{ route('admin.news.create') }}" class="btn-primary !py-2.5"><x-icon name="plus" class="size-4" stroke="2.4" /> New post</a>
    </div>

    {{-- An unfinished new post kept in this browser --}}
    <div x-data="{
            title: null,
            init() {
                try {
                    const draft = JSON.parse(localStorage.getItem('news-draft:{{ auth()->id() }}:new'));
                    if (draft) this.title = draft.title.en.trim() || draft.title.ur.trim() || 'Untitled';
                } catch { /* no readable draft */ }
            },
         }"
         x-cloak x-show="title !== null" class="mt-5 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
        <p>You have an unfinished post in this browser: <strong x-text="title"></strong></p>
        <a href="{{ route('admin.news.create') }}" class="font-bold underline underline-offset-2">Continue writing</a>
    </div>

    <div class="mt-5 flex w-fit rounded-full bg-white p-1 ring-1 ring-ink/10">
        @foreach (['all' => 'All', 'published' => 'Published', 'drafts' => 'Drafts'] as $value => $label)
            <button type="button" wire:click="$set('show', '{{ $value }}')"
                    @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold transition', 'bg-ink text-paper' => $show === $value, 'text-ink/60 hover:text-ink' => $show !== $value])>{{ $label }}</button>
        @endforeach
    </div>

    <div class="mt-4 grid gap-3">
        @php $action = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold text-ink/65 ring-1 ring-ink/10 transition hover:text-ink hover:ring-ink/30'; @endphp
        @forelse ($posts as $post)
            <article wire:key="post-{{ $post->id }}" class="card flex gap-4 p-4 sm:p-5">
                <div class="size-20 shrink-0 overflow-hidden rounded-2xl bg-sea-50 sm:h-24 sm:w-32">
                    @if ($cover = $post->cover())
                        <img src="{{ $cover->url() }}" alt="" class="size-full object-cover">
                    @else
                        <span class="grid size-full place-items-center text-sea-300"><x-icon name="news" class="size-8" /></span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                        <span @class(['rounded-full px-2 py-0.5', 'bg-sea-100 text-sea-800' => $post->is_published, 'bg-amber-100 text-amber-800' => ! $post->is_published])>{{ $post->is_published ? 'Published' : ($post->published_at ? 'Hidden' : 'Draft') }}</span>
                        @if ($post->is_pinned) <span class="inline-flex items-center gap-1 rounded-full bg-ink px-2 py-0.5 text-paper"><x-icon name="pin" class="size-3" /> Pinned</span> @endif
                        @if (isset($post->body['ur'])) <span class="rounded-full bg-sand px-2 py-0.5 text-ink/60">+ Urdu</span> @endif
                    </div>
                    <h2 class="mt-1.5 font-semibold break-words"><a href="{{ route('admin.news.edit', $post->id) }}" class="hover:text-sea-700">{{ $post->title['en'] }}</a></h2>
                    <p class="mt-0.5 text-xs text-ink/50">{{ $post->is_published ? 'Published '.$post->published_at->format('j M Y') : 'Last saved '.$post->updated_at->format('j M Y, g:i a') }}</p>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <a href="{{ route('admin.news.edit', $post->id) }}" class="{{ $action }}"><x-icon name="edit" class="size-3.5" /> Edit</a>
                        <a href="{{ route('news.show', $post->slug) }}" target="_blank" class="{{ $action }}"><x-icon name="eye" class="size-3.5" /> {{ $post->is_published ? 'View' : 'Preview' }}</a>
                        <button type="button" wire:click="togglePin({{ $post->id }})" class="{{ $action }}"><x-icon name="pin" class="size-3.5" /> {{ $post->is_pinned ? 'Unpin' : 'Pin' }}</button>
                        @if ($post->is_published)
                            <button type="button" wire:click="hide({{ $post->id }})" class="{{ $action }}"><x-icon name="eye-off" class="size-3.5" /> Hide</button>
                        @endif
                        <button type="button" wire:click="delete({{ $post->id }})" wire:confirm="Delete “{{ $post->title['en'] }}” and its pictures? This can’t be undone." class="{{ $action }} !text-coral-600"><x-icon name="trash" class="size-3.5" /> Delete</button>
                    </div>
                </div>
            </article>
        @empty
            <div class="card p-10 text-center">
                <x-icon name="news" class="mx-auto size-8 text-ink/30" />
                <p class="mt-3 font-semibold">{{ ['published' => 'Nothing published yet.', 'drafts' => 'No drafts.'][$show] ?? 'No news yet.' }}</p>
                @if ($show === 'all') <p class="mt-1 text-sm text-ink/55">Press New post to write your first update.</p> @endif
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $posts->links() }}</div>
</div>
