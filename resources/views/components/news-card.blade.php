@props(['post', 'delay' => 0])

@php
    $cover = $post->cover();
    $locale = $post->shownLocale();
@endphp

<article x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: {{ $delay }}ms" class="reveal group card relative flex flex-col overflow-hidden">
    <div class="relative aspect-[16/10] overflow-hidden bg-sea-50">
        @if ($cover)
            <img src="{{ $cover->url() }}" alt="" width="{{ $cover->width }}" height="{{ $cover->height }}" loading="lazy" decoding="async"
                 class="absolute inset-0 size-full object-cover transition-transform duration-700 group-hover:scale-[1.04]">
        @else
            <div class="absolute inset-0 grid place-items-center bg-gradient-to-br from-sea-100 to-sea-200"><img src="{{ asset('images/logo-256.png') }}" alt="" class="size-20 opacity-90"></div>
        @endif
        @if ($post->is_pinned && request()->routeIs('news'))
            <span class="absolute start-3 top-3 inline-flex items-center gap-1 rounded-full bg-ink px-2.5 py-1 text-[11px] font-bold text-paper"><x-icon name="pin" class="size-3" /> {{ __('Important') }}</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-5">
        @if ($post->published_at)
            <time datetime="{{ $post->published_at->toDateString() }}" class="text-xs font-semibold text-ink/50">{{ $post->published_at->translatedFormat('j F Y') }}</time>
        @endif
        <div lang="{{ $locale }}" dir="{{ $locale === 'ur' ? 'rtl' : 'ltr' }}" class="news-lang flex-1">
            <h3 class="font-display mt-1.5 text-xl leading-snug font-semibold tracking-tight break-words">
                <a href="{{ route('news.show', $post->slug) }}" wire:navigate class="after:absolute after:inset-0">{{ $post->heading() }}</a>
            </h3>
            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-ink/60">{{ $post->excerpt() }}</p>
        </div>
        <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-sea-700">{{ __('Read more') }} <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1 flip-rtl rtl:group-hover:translate-x-0" /></span>
    </div>
</article>
