<?php

use App\Support\Team;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('About us')] class extends Component
{
    public function with(): array
    {
        return ['founders' => Team::founders()];
    }
}; ?>

<div>
    <section class="container-x pt-8 pb-6 sm:pt-14">
        <div class="grid gap-10 lg:grid-cols-[1.25fr_1fr] lg:items-center">
            <div>
                <p class="eyebrow animate-pop">{{ __('About us') }}</p>
                <h1 class="font-display mt-4 max-w-3xl text-4xl leading-tight font-semibold tracking-tight text-balance animate-pop sm:text-6xl" style="animation-delay:.08s">
                    {{ __('Expert hearing care, close to home.') }}
                </h1>
                <div class="mt-5 max-w-2xl space-y-4 text-lg leading-relaxed text-ink/65 animate-pop" style="animation-delay:.16s">
                    <p>{{ __(':name is a dedicated hearing centre on Noor Mahal Road, founded by two consultant audiologists who also head the audiology departments of Bahawal Victoria Hospital and Sadiq Abbasi Hospital.', ['name' => \App\Support\Settings::labName()]) }}</p>
                    <p>{{ __('We bring hospital-level hearing tests, hearing aids and cochlear implant care together in one welcoming clinic — for newborns, children, adults and seniors.') }}</p>
                </div>
            </div>
            <div class="mx-auto w-full max-w-xs animate-pop lg:max-w-sm" style="animation-delay:.2s">
                <div class="relative">
                    <div class="absolute inset-6 rounded-full bg-sea-200/50 blur-3xl" aria-hidden="true"></div>
                    <img src="{{ asset('images/logo-512.png') }}" alt="{{ \App\Support\Settings::labName() }}" width="512" height="512"
                         class="relative w-full drop-shadow-xl animate-float">
                </div>
            </div>
        </div>
    </section>

    {{-- What we stand for --}}
    <section class="container-x py-10 sm:py-14">
        @php
            $values = [
                ['icon' => 'search', 'title' => __('Accurate diagnosis'), 'body' => __('A full range of tests on calibrated equipment, so every decision starts from the right answer.')],
                ['icon' => 'users', 'title' => __('Care for every age'), 'body' => __('From newborn screening to hearing aids for grandparents, with tests designed for each stage of life.')],
                ['icon' => 'heart', 'title' => __('Support for life'), 'body' => __('Fitting, mapping, therapy and after-care — we stay with you long after the first visit.')],
            ];
        @endphp
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($values as $i => $value)
                <div x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: {{ $i * 90 }}ms" class="reveal card p-6">
                    <span class="grid size-11 place-items-center rounded-2xl bg-sea-100 text-sea-700"><x-icon :name="$value['icon']" /></span>
                    <h2 class="mt-4 text-lg font-semibold">{{ $value['title'] }}</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink/60">{{ $value['body'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Founders --}}
    <section class="container-x py-10 sm:py-14" aria-labelledby="founders-title">
        <p class="eyebrow">{{ __('Our founders') }}</p>
        <h2 id="founders-title" class="font-display mt-4 max-w-2xl text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-5xl">{{ __('Meet the audiologists behind the centre.') }}</h2>

        <div class="mt-10 grid gap-6 md:grid-cols-2">
            @foreach ($founders as $i => $person)
                <article x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: {{ $i * 120 }}ms"
                         class="reveal card flex flex-col overflow-hidden">
                    <div class="relative aspect-[4/5] overflow-hidden bg-sand sm:aspect-[5/5]">
                        <img src="{{ asset($person['photo']) }}" alt="{{ Team::tr($person['name']) }}" loading="lazy" decoding="async"
                             class="absolute inset-0 size-full object-cover object-top">
                        <div class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-ink/55 to-transparent"></div>
                        @if ($person['honour'])
                            <span class="absolute end-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 shadow">
                                <x-icon name="award" class="size-4" /> {{ Team::tr($person['honour']) }}
                            </span>
                        @endif
                        <h3 class="font-display absolute start-5 bottom-4 text-3xl font-semibold text-white drop-shadow">{{ Team::tr($person['name']) }}</h3>
                    </div>
                    <div class="flex flex-1 flex-col p-6">
                        <ul class="space-y-2">
                            @foreach (Team::tr($person['roles']) as $role)
                                <li class="flex gap-2.5 leading-snug">
                                    <x-icon name="check" class="mt-0.5 size-4 text-sea-600" stroke="2.6" />
                                    <span class="text-ink/80">{{ $role }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if (! empty($person['former']))
                            <div class="mt-4 border-t border-ink/8 pt-4">
                                <p class="text-xs font-bold tracking-wide text-ink/45 uppercase">{{ __('Previously') }}</p>
                                <ul class="mt-2 space-y-1.5">
                                    @foreach (Team::tr($person['former']) as $role)
                                        <li class="flex gap-2.5 text-sm leading-snug text-ink/65">
                                            <x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-ink/35" />
                                            <span>{{ __('Former') }} {{ $role }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-1.5" dir="ltr">
                            @foreach ($person['qualifications'] as $q)
                                <span class="latin rounded-full bg-sea-50 px-2.5 py-1 text-xs font-semibold text-sea-800 ring-1 ring-sea-100">{{ $q }}</span>
                            @endforeach
                        </div>
                        <div class="mt-auto flex flex-wrap gap-2 pt-6">
                            <a href="tel:{{ Team::telLink($person['phone']) }}" class="btn-dark !py-2.5">
                                <x-icon name="phone" class="size-4" /> <span class="latin" dir="ltr">{{ $person['phone'] }}</span>
                            </a>
                            <a href="{{ Team::whatsappLink($person['phone']) }}" target="_blank" rel="noopener" class="btn-whatsapp !py-2.5">
                                <x-icon name="whatsapp" class="size-4" /> {{ __('WhatsApp') }}
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <x-certificates class="py-10 sm:py-14" />

    {{-- Brands --}}
    <x-brands class="py-10 sm:py-14" />

    {{-- Call to action --}}
    <section class="container-x pt-6 pb-32 sm:pb-20">
        <div class="card flex flex-col items-start gap-5 bg-sea-50 p-6 ring-sea-100 sm:flex-row sm:items-center sm:justify-between sm:p-8">
            <div>
                <h2 class="font-display text-2xl font-semibold tracking-tight">{{ __('Ready for a hearing check?') }}</h2>
                <p class="mt-1 text-ink/60">{{ __('Book online in under a minute, or get in touch with any question.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('book') }}" wire:navigate class="btn-primary">{{ __('Book appointment') }} <x-icon name="arrow-right" class="size-4 flip-rtl" /></a>
                <a href="{{ route('contact') }}" wire:navigate class="btn-ghost">{{ __('Contact us') }}</a>
            </div>
        </div>
    </section>
</div>
