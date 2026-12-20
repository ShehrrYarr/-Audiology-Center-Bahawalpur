<?php

use App\Models\Service;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public Service $service;

    public function mount(string $slug): void
    {
        $this->service = Service::query()->active()->with('category')->where('slug', $slug)->firstOrFail();
    }

    public function rendering($view): void
    {
        $view->title($this->service->tr('name'))
            ->layoutData(['description' => $this->service->tr('summary')]);
    }
}; ?>

@php
    $slug = $service->slug;
    $photo = $service->photoUrl();
    $paragraphs = $service->detailParagraphs();
    $audience = $service->audienceList();
@endphp

<div x-data="{
        slug: @js($slug),
        picked: $persist([]).using(sessionStorage).as('picked-services'),
        toggle(slug) { this.picked.includes(slug) ? this.picked = this.picked.filter(s => s !== slug) : this.picked.push(slug) },
        has(slug) { return this.picked.includes(slug) },
        bookUrl() { return '{{ route('book') }}' + (this.picked.length ? '?tests=' + this.picked.join(',') : '') },
     }">
    <section class="container-x pt-6 sm:pt-10">
        <a href="{{ route('services') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink/55 transition hover:text-sea-700">
            <x-icon name="arrow-left" class="size-4 flip-rtl" /> {{ __('All services') }}
        </a>

        <div class="mt-5 grid gap-7 lg:grid-cols-[1fr_1.05fr] lg:items-center lg:gap-14">
            <div class="order-2 lg:order-1">
                <div class="flex flex-wrap items-center gap-2 animate-pop">
                    <a href="{{ route('services', ['category' => $service->category->slug]) }}" wire:navigate class="eyebrow transition hover:bg-sea-100">{{ $service->category->tr('name') }}</a>
                    @if ($service->code)
                        <span class="latin rounded-full bg-coral-100 px-2.5 py-1 text-xs font-bold tracking-wide text-coral-600">{{ $service->code }}</span>
                    @endif
                </div>
                <h1 class="font-display mt-4 text-4xl leading-tight font-semibold tracking-tight text-balance animate-pop sm:text-5xl" style="animation-delay:.06s">{{ $service->tr('name') }}</h1>
                <p class="mt-4 max-w-xl text-lg leading-relaxed text-ink/65 animate-pop" style="animation-delay:.12s">{{ $service->tr('summary') }}</p>

                <div class="mt-7 flex flex-wrap gap-3 animate-pop" style="animation-delay:.18s">
                    <a href="{{ route('book', ['tests' => $slug]) }}" wire:navigate class="btn-primary">
                        {{ __('Book this service') }} <x-icon name="arrow-right" class="size-4 flip-rtl" />
                    </a>
                    <button type="button" @click="toggle(slug)" :aria-pressed="has(slug)" class="btn-ghost"
                            :class="has(slug) && '!bg-sea-50 !text-sea-800 !ring-sea-600'">
                        <x-icon name="check" class="size-4" stroke="2.6" x-show="has(slug)" x-cloak />
                        <x-icon name="plus" class="size-4" stroke="2.2" x-show="!has(slug)" />
                        <span x-text="has(slug) ? @js(__('Added to my list')) : @js(__('Add to my list'))">{{ __('Add to my list') }}</span>
                    </button>
                </div>
                <p class="mt-3 text-sm text-ink/50">{{ __('No payment needed. We’ll call you to confirm the time.') }}</p>
            </div>

            <div class="order-1 lg:order-2">
                <div class="relative aspect-[4/3] overflow-hidden rounded-3xl bg-sand shadow-xl shadow-sea-900/10 animate-pop">
                    @if ($photo)
                        <img src="{{ $photo }}" alt="{{ $service->tr('name') }}" fetchpriority="high" decoding="async"
                             class="absolute inset-0 size-full object-cover">
                    @else
                        <x-category-art :icon="$service->category->icon" :tone="$service->category->tone" class="absolute inset-0 size-full !rounded-none" />
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if ($paragraphs || $audience)
        <section class="container-x mt-12 grid gap-5 pb-32 sm:mt-16 lg:grid-cols-[1.5fr_1fr] lg:items-start">
            @if ($paragraphs)
                <div x-data x-intersect.once="$el.classList.add('is-visible')" class="reveal card p-6 sm:p-8">
                    <h2 class="font-display text-2xl font-semibold tracking-tight">{{ __('About this service') }}</h2>
                    <div class="mt-4 space-y-4 leading-relaxed text-ink/75">
                        @foreach ($paragraphs as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($audience)
                <div x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: 120ms" class="reveal card bg-sea-50 p-6 ring-sea-100 sm:p-8">
                    <h2 class="font-display text-2xl font-semibold tracking-tight">{{ __('Who it’s for') }}</h2>
                    <ul class="mt-5 space-y-3.5">
                        @foreach ($audience as $item)
                            <li class="flex gap-3 leading-snug">
                                <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-sea-600 text-white"><x-icon name="check" class="size-3.5" stroke="2.8" /></span>
                                <span class="text-ink/80">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @else
        <div class="pb-32"></div>
    @endif

    <x-selection-tray />
</div>
