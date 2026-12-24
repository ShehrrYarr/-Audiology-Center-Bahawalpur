<?php

use App\Models\NewsPost;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public NewsPost $post;

    public function mount(string $slug): void
    {
        // The admin can preview a post before it is published
        $this->post = NewsPost::with('images')->where('slug', $slug)
            ->when(! auth()->user()?->is_admin, fn ($q) => $q->published())
            ->firstOrFail();
    }

    public function with(): array
    {
        return ['more' => NewsPost::published()->with('images')->whereKeyNot($this->post->id)->latest('published_at')->latest('id')->limit(3)->get()];
    }

    public function rendering($view): void
    {
        $view->title($this->post->heading())->layoutData([
            'description' => $this->post->excerpt(160),
            'image' => $this->post->cover()?->url(),
            'pageType' => 'article',
        ]);
    }
}; ?>

@php
    $locale = $post->shownLocale();
    $url = route('news.show', $post->slug);
@endphp

<div>
    <article class="container-x pt-6 sm:pt-10">
        <div class="mx-auto max-w-3xl">
            <a href="{{ route('news') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink/55 transition hover:text-sea-700">
                <x-icon name="arrow-left" class="size-4 flip-rtl" /> {{ __('All news') }}
            </a>

            @unless ($post->is_published)
                <p class="mt-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900 ring-1 ring-amber-200">{{ __('Preview: this post isn’t on the website yet. Only you can see it.') }}</p>
            @endunless

            <div lang="{{ $locale }}" dir="{{ $locale === 'ur' ? 'rtl' : 'ltr' }}" class="news-lang">
                <h1 class="font-display mt-5 text-3xl leading-tight font-semibold tracking-tight text-balance break-words animate-pop sm:text-5xl">{{ $post->heading() }}</h1>
            </div>
            @if ($post->published_at)
                <time datetime="{{ $post->published_at->toDateString() }}" class="mt-3 block text-sm font-semibold text-ink/50">{{ $post->published_at->translatedFormat('l, j F Y') }}</time>
            @endif

            <div lang="{{ $locale }}" dir="{{ $locale === 'ur' ? 'rtl' : 'ltr' }}" class="prose-news mt-7">{!! $post->html() !!}</div>

            {{-- Share --}}
            @if ($post->is_published)
                <div class="mt-10 flex flex-wrap items-center gap-2 border-t border-ink/10 pt-6" x-data="{ copied: false }">
                    <p class="me-1 text-sm font-semibold text-ink/60">{{ __('Share this') }}</p>
                    <a href="https://wa.me/?text={{ rawurlencode($post->heading()."\n".$url) }}" target="_blank" rel="noopener" class="btn-whatsapp !px-4 !py-2"><x-icon name="whatsapp" class="size-4" /> {{ __('WhatsApp') }}</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($url) }}" target="_blank" rel="noopener" class="btn bg-[#1467d6] !px-4 !py-2 text-white hover:bg-[#0f57b8]"><x-icon name="facebook" class="size-4" /> {{ __('Facebook') }}</a>
                    <button type="button" @click="navigator.clipboard.writeText(@js($url)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })" class="btn-ghost !px-4 !py-2">
                        <x-icon name="link" class="size-4" /> <span x-text="copied ? @js(__('Link copied')) : @js(__('Copy link'))">{{ __('Copy link') }}</span>
                    </button>
                </div>
            @endif

            {{-- Book --}}
            <div class="card mt-8 flex flex-col items-start gap-5 bg-sea-50 p-6 ring-sea-100 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-semibold tracking-tight">{{ __('Ready for a hearing check?') }}</h2>
                    <p class="mt-1 text-ink/60">{{ __('Book online in under a minute, or get in touch with any question.') }}</p>
                </div>
                <a href="{{ route('book') }}" wire:navigate class="btn-primary shrink-0">{{ __('Book appointment') }} <x-icon name="arrow-right" class="size-4 flip-rtl" /></a>
            </div>
        </div>
    </article>

    <section class="container-x pt-14 pb-32 sm:pb-24">
        @if ($more->isNotEmpty())
            <h2 class="font-display text-3xl font-semibold tracking-tight">{{ __('More news') }}</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($more as $item)
                    <x-news-card :post="$item" :delay="$loop->index * 90" />
                @endforeach
            </div>
        @endif
    </section>
</div>
