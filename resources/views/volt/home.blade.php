<?php

use App\Models\NewsPost;
use App\Models\Service;
use App\Models\ServiceCategory;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Hearing tests & care')] class extends Component
{
    public function with(): array
    {
        return [
            'categories' => ServiceCategory::query()
                ->with('activeServices')
                ->orderBy('sort')
                ->get(),
            'news' => NewsPost::published()->with('images')->latest('published_at')->latest('id')->limit(3)->get(),
            'ticker' => Service::active()->orderBy('service_category_id')->orderBy('sort')->get(),
        ];
    }
}; ?>

<div>
    {{-- ───────────── Hero ───────────── --}}
    <section class="relative -mt-16 overflow-hidden pt-16 sm:-mt-20 sm:pt-20">
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute -top-40 end-[-10rem] size-[36rem] rounded-full bg-sea-200/50 blur-3xl"></div>
            <div class="absolute top-60 start-[-12rem] size-[28rem] rounded-full bg-coral-200/40 blur-3xl"></div>
            <div class="grain absolute inset-0"></div>
        </div>

        <div class="container-x grid items-center gap-10 pt-8 pb-14 md:grid-cols-[1.1fr_1fr] md:pt-14 md:pb-24">
            <div>
                <p class="eyebrow animate-pop" style="animation-delay:.05s">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-sea-500 opacity-60"></span><span class="relative inline-flex size-2 rounded-full bg-sea-500"></span></span>
                    {{ __('Audiology & hearing care for all ages') }}
                </p>
                <h1 class="font-display mt-5 text-[2.6rem] leading-[1.02] font-semibold tracking-tight text-balance sm:text-6xl lg:text-7xl">
                    <span class="block animate-pop" style="animation-delay:.12s">{{ __('Every sound') }}</span>
                    <span class="block animate-pop" style="animation-delay:.2s">{{ __('deserves to be') }}
                        <span class="relative whitespace-nowrap text-sea-700 italic">
                            {{ __('heard.') }}
                            <svg class="absolute -bottom-2 start-0 h-3 w-full text-coral-400" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true">
                                <path class="draw-path" style="--d:700ms;animation:var(--animate-draw);animation-delay:.7s" d="M2 8 Q 25 2 50 7 T 100 7 T 150 6 T 198 5" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </span>
                </h1>
                <p class="mt-6 max-w-lg text-base leading-relaxed text-ink/70 animate-pop sm:text-lg" style="animation-delay:.3s">
                    {{ __('From a newborn’s first hearing screen to hearing aids, cochlear implant mapping and tinnitus therapy — accurate tests, explained clearly.') }}
                </p>
                <div class="mt-8 flex flex-col gap-3 animate-pop sm:flex-row" style="animation-delay:.4s">
                    <a href="{{ route('book') }}" wire:navigate class="btn-primary !px-7 !py-4 text-base">
                        <x-icon name="calendar-check" /> {{ __('Book an appointment') }}
                    </a>
                    <a href="{{ route('services') }}" wire:navigate class="btn-ghost !px-7 !py-4 text-base">
                        {{ __('See all services') }} <x-icon name="arrow-right" class="size-4 flip-rtl" />
                    </a>
                </div>
                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-3 text-sm font-medium text-ink/65 animate-pop" style="animation-delay:.5s">
                    <li class="flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full bg-sea-100 text-sea-700"><x-icon name="check" class="size-3.5" stroke="2.6" /></span>{{ __('No account needed') }}</li>
                    <li class="flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full bg-sea-100 text-sea-700"><x-icon name="check" class="size-3.5" stroke="2.6" /></span>{{ __('Newborn to senior') }}</li>
                    <li class="flex items-center gap-2"><span class="grid size-6 place-items-center rounded-full bg-sea-100 text-sea-700"><x-icon name="check" class="size-3.5" stroke="2.6" /></span>{{ __('We call to confirm') }}</li>
                </ul>
            </div>

            {{-- Hero illustration: sound rings reaching an ear, with floating cards --}}
            <div class="relative mx-auto aspect-square w-full max-w-[30rem]" aria-hidden="true">
                <div class="absolute inset-[6%] rounded-full bg-gradient-to-br from-sea-600 to-sea-900 shadow-2xl shadow-sea-900/30"></div>
                @foreach ([0, 1.2, 2.4] as $delay)
                    <div class="absolute inset-[6%] rounded-full border-2 border-sea-400/60 animate-ring" style="animation-delay: {{ $delay }}s"></div>
                @endforeach
                <svg viewBox="0 0 200 200" class="absolute inset-[6%] text-paper" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <g opacity=".35" stroke-width="2.4">
                        <path d="M58 82a26 26 0 0 0 0 36"><animate attributeName="opacity" values=".2;1;.2" dur="2.4s" repeatCount="indefinite"/></path>
                        <path d="M46 72a40 40 0 0 0 0 56"><animate attributeName="opacity" values=".2;1;.2" dur="2.4s" begin=".3s" repeatCount="indefinite"/></path>
                        <path d="M34 62a54 54 0 0 0 0 76"><animate attributeName="opacity" values=".2;1;.2" dur="2.4s" begin=".6s" repeatCount="indefinite"/></path>
                    </g>
                    <path class="draw-path" style="animation:var(--animate-draw);animation-delay:.3s" stroke-width="7" d="M84 82a32 32 0 1 1 64 0c0 16-8 22-15 30-6 7-8 12-8 20a19 19 0 0 1-35 9"/>
                    <path class="draw-path" style="animation:var(--animate-draw);animation-delay:.9s" stroke-width="6" d="M104 84a12 12 0 0 1 24 0c0 9-9 11-9 19"/>
                </svg>

                <div class="card absolute start-0 top-[12%] w-44 p-3.5 animate-float sm:w-48" style="animation-delay:-2s">
                    <div class="flex items-center gap-2 text-xs font-semibold text-ink/60"><x-icon name="chart" class="size-4 text-sea-600" /> {{ __('Audiogram') }}</div>
                    <svg viewBox="0 0 160 60" class="mt-2 w-full" fill="none" stroke-linecap="round">
                        @foreach ([12, 28, 44] as $y)<path d="M4 {{ $y }}h152" stroke="#0f2427" stroke-opacity=".07"/>@endforeach
                        <path class="draw-path" style="animation:var(--animate-draw);animation-delay:1.1s" d="M6 14 L38 16 L70 22 L102 34 L134 44 L154 46" stroke="#187168" stroke-width="2.5"/>
                        <path class="draw-path" style="animation:var(--animate-draw);animation-delay:1.4s" d="M6 10 L38 12 L70 16 L102 26 L134 34 L154 38" stroke="#ee5a30" stroke-width="2.5"/>
                    </svg>
                </div>

                <div class="card absolute end-0 bottom-[14%] flex w-52 items-center gap-3 p-3.5 animate-float" style="animation-delay:-4s">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-coral-100 text-coral-600"><x-icon name="calendar-check" /></span>
                    <div class="min-w-0">
                        <p class="text-xs text-ink/55">{{ __('Booking received') }}</p>
                        <p class="latin truncate text-sm font-bold tracking-wide">HL-7K3F9Q</p>
                    </div>
                </div>

                <div class="card absolute start-[8%] bottom-[2%] flex items-center gap-2 px-3.5 py-2.5 animate-float" style="animation-delay:-1s">
                    <span class="flex -space-x-1.5 rtl:space-x-reverse">
                        <span class="size-6 rounded-full bg-sea-300 ring-2 ring-white"></span>
                        <span class="size-6 rounded-full bg-coral-300 ring-2 ring-white"></span>
                        <span class="size-6 rounded-full bg-amber-300 ring-2 ring-white"></span>
                    </span>
                    <span class="text-xs font-semibold">{{ __('All ages welcome') }}</span>
                </div>
            </div>
        </div>

        {{-- Moving sound wave divider --}}
        <div class="relative h-16 overflow-hidden text-sea-700/15 sm:h-20" aria-hidden="true">
            <svg class="absolute inset-y-0 start-0 h-full w-[200%] animate-wave" viewBox="0 0 1600 80" preserveAspectRatio="none" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M0 40 Q 50 0 100 40 T 200 40 T 300 40 T 400 40 T 500 40 T 600 40 T 700 40 T 800 40 T 900 40 T 1000 40 T 1100 40 T 1200 40 T 1300 40 T 1400 40 T 1500 40 T 1600 40"/>
                <path d="M0 40 Q 50 70 100 40 T 200 40 T 300 40 T 400 40 T 500 40 T 600 40 T 700 40 T 800 40 T 900 40 T 1000 40 T 1100 40 T 1200 40 T 1300 40 T 1400 40 T 1500 40 T 1600 40" opacity=".6"/>
            </svg>
        </div>
    </section>

    {{-- ───────────── Service ticker ───────────── --}}
    <section class="marquee-mask overflow-hidden border-y border-ink/5 bg-white/60 py-4" aria-label="{{ __('Services') }}">
        <div class="flex w-max animate-marquee gap-3 hover:[animation-play-state:paused]">
            @foreach ([1, 2] as $copy)
                @foreach ($ticker as $service)
                    <a href="{{ route('book', ['tests' => $service->slug]) }}" wire:navigate
                       @if ($copy === 2) aria-hidden="true" tabindex="-1" @endif
                       class="inline-flex shrink-0 items-center gap-2 rounded-full bg-paper px-4 py-2 text-sm font-semibold text-ink/75 ring-1 ring-ink/5 transition hover:bg-sea-700 hover:text-paper">
                        <x-icon name="wave" class="size-4 text-coral-500" />
                        {{ $service->tr('name') }}
                    </a>
                @endforeach
            @endforeach
        </div>
    </section>

    {{-- ───────────── Categories ───────────── --}}
    <section class="container-x py-20 sm:py-28">
        <div class="max-w-2xl reveal" x-data x-intersect.once="$el.classList.add('is-visible')">
            <p class="eyebrow">{{ __('What we do') }}</p>
            <h2 class="font-display mt-4 text-4xl leading-tight font-semibold tracking-tight text-balance sm:text-5xl">{{ __('Complete hearing care, from first test to lifelong support.') }}</h2>
        </div>

        <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @php
                // Where the subject sits in each photo, so the crop keeps it in view.
                $photoFocus = ['audiology' => '58% 50%', 'screening' => '50% 35%', 'cochlear-implant' => '78% 45%', 'hearing-aid' => '55% 40%', 'therapy' => '50% 55%'];
            @endphp
            @foreach ($categories as $i => $category)
                <a href="{{ route('services', ['category' => $category->slug]) }}" wire:navigate
                   x-data x-intersect.once="$el.classList.add('is-visible')"
                   style="--d: {{ $i * 90 }}ms"
                   @class([
                       'reveal card group relative flex flex-col overflow-hidden p-5 transition-all duration-500 hover:-translate-y-1.5 hover:shadow-2xl hover:shadow-sea-900/10 sm:p-6',
                       'lg:row-span-2' => $i === 0,
                   ])>
                    <div @class(['relative w-full overflow-hidden rounded-2xl bg-sand', 'aspect-[4/3] lg:aspect-[4/5]' => $i === 0, 'aspect-[16/9]' => $i !== 0])>
                        <img src="{{ asset('images/photos/'.$category->slug.'.webp') }}" alt="{{ $category->tr('name') }}"
                             loading="lazy" decoding="async"
                             class="absolute inset-0 size-full object-cover transition-transform duration-700 group-hover:scale-[1.05]"
                             style="object-position: {{ $photoFocus[$category->slug] ?? '50% 50%' }}">
                        <div class="absolute inset-0 bg-gradient-to-t from-ink/35 via-transparent to-transparent"></div>
                        <span class="absolute start-3 bottom-3 block size-12 overflow-hidden rounded-xl shadow-lg ring-2 ring-white">
                            <x-category-art :icon="$category->icon" :tone="$category->tone" class="size-full !rounded-none" />
                        </span>
                    </div>
                    <div class="mt-5 flex items-start justify-between gap-4">
                        <div>
                            <h3 class="font-display text-2xl font-semibold tracking-tight">{{ $category->tr('name') }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-ink/60">{{ $category->tr('tagline') }}</p>
                        </div>
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-paper text-ink transition-all duration-500 group-hover:bg-coral-500 group-hover:text-white">
                            <x-icon name="arrow-right" class="size-4 flip-rtl" />
                        </span>
                    </div>
                    @if ($i === 0)
                        <ul class="mt-5 flex flex-wrap gap-2">
                            @foreach ($category->activeServices->take(6) as $s)
                                <li class="rounded-full bg-sea-50 px-3 py-1 text-xs font-semibold text-sea-800">{{ $s->code ?: $s->tr('name') }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-auto pt-5 text-xs font-semibold text-ink/45">{{ trans_choice(':count service|:count services', $category->activeServices->count(), ['count' => $category->activeServices->count()]) }}</p>
                </a>
            @endforeach

            {{-- CTA tile --}}
            <div x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: 450ms"
                 class="reveal relative flex flex-col justify-between overflow-hidden rounded-3xl bg-coral-500 p-6 text-white">
                <div class="pointer-events-none absolute -end-10 -top-10 size-40 rounded-full border-[18px] border-white/15"></div>
                <div class="pointer-events-none absolute -end-2 -top-2 size-20 rounded-full border-[10px] border-white/15"></div>
                <h3 class="font-display relative text-2xl leading-snug font-semibold">{{ __('Not sure which test you need?') }}</h3>
                <p class="relative mt-2 text-sm text-white/85">{{ __('Pick the closest one and add a note — our audiologist will guide you when we call.') }}</p>
                <a href="{{ route('book') }}" wire:navigate class="btn relative mt-6 self-start bg-white text-coral-600 hover:-translate-y-0.5">
                    {{ __('Start booking') }} <x-icon name="arrow-right" class="size-4 flip-rtl" />
                </a>
            </div>
        </div>
    </section>

    {{-- ───────────── Free hearing test ───────────── --}}
    <section class="container-x pb-20 sm:pb-28">
        <div x-data x-intersect.once="$el.classList.add('is-visible')"
             class="reveal relative grid items-center gap-8 overflow-hidden rounded-[2.5rem] bg-white p-6 ring-1 ring-ink/5 sm:p-10 md:grid-cols-[1.2fr_1fr]">
            <div class="relative">
                <p class="eyebrow">{{ __('Free · about 3 minutes') }}</p>
                <h2 class="font-display mt-4 text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-4xl">{{ __('Not sure about your hearing? Try our free online test.') }}</h2>
                <p class="mt-3 max-w-md text-ink/65">{{ __('Seven quick questions and a few soft beeps in each ear, on your own phone with headphones. You’ll see straight away whether a full test would help.') }}</p>
                <a href="{{ route('hearing-test') }}" wire:navigate class="btn-primary mt-6 !px-6 !py-3.5">
                    <x-icon name="ear" /> {{ __('Take the free test') }}
                </a>
            </div>
            {{-- Headphones with sound rings --}}
            <div class="relative mx-auto grid aspect-square w-full max-w-[16rem] place-items-center" aria-hidden="true">
                @foreach ([0, 1, 2] as $ring)
                    <div class="absolute size-full rounded-full border-2 border-sea-500/20 animate-ring" style="animation-delay: {{ $ring * 1.1 }}s"></div>
                @endforeach
                <div class="grid size-36 place-items-center rounded-full bg-sea-600 text-white shadow-xl animate-float">
                    <svg viewBox="0 0 64 64" class="size-20" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 38v-6a20 20 0 0 1 40 0v6"/>
                        <rect x="8" y="36" width="12" height="18" rx="5" fill="currentColor" fill-opacity=".25"/>
                        <rect x="44" y="36" width="12" height="18" rx="5" fill="currentColor" fill-opacity=".25"/>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    {{-- ───────────── How it works ───────────── --}}
    <section class="relative overflow-hidden bg-sea-900 py-20 text-paper sm:py-28">
        <div class="grain pointer-events-none absolute inset-0"></div>
        <svg class="pointer-events-none absolute -end-24 top-10 size-[28rem] text-sea-700/50" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
            @foreach ([20, 40, 60, 80, 100] as $r)<circle cx="100" cy="100" r="{{ $r - 1 }}"/>@endforeach
        </svg>
        <div class="container-x relative">
            <div class="max-w-xl reveal" x-data x-intersect.once="$el.classList.add('is-visible')">
                <p class="eyebrow !bg-white/10 !text-sea-200">{{ __('How booking works') }}</p>
                <h2 class="font-display mt-4 text-4xl leading-tight font-semibold tracking-tight sm:text-5xl">{{ __('Three taps from your phone.') }}</h2>
            </div>
            <ol class="mt-12 grid gap-4 md:grid-cols-3">
                @foreach ([
                    ['icon' => 'clipboard', 'title' => __('Choose your tests'), 'body' => __('Select one or more services. Not sure? Choose the closest and tell us in a note.')],
                    ['icon' => 'calendar', 'title' => __('Pick a day'), 'body' => __('See which days are open and choose the one that suits you.')],
                    ['icon' => 'phone', 'title' => __('We call to confirm'), 'body' => __('Get your booking reference instantly. Our team calls to fix the exact time.')],
                ] as $i => $step)
                    <li x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: {{ $i * 120 }}ms"
                        class="reveal relative rounded-3xl bg-white/[.06] p-6 ring-1 ring-white/10 backdrop-blur">
                        <div class="flex items-center justify-between">
                            <span class="grid size-12 place-items-center rounded-2xl bg-coral-500 text-white"><x-icon :name="$step['icon']" /></span>
                            <span class="font-display text-5xl font-semibold text-white/10 latin">0{{ $i + 1 }}</span>
                        </div>
                        <h3 class="mt-6 text-xl font-semibold">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-paper/65">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ───────────── Who we see ───────────── --}}
    <section class="container-x py-20 sm:py-28">
        <div class="grid items-end gap-6 md:grid-cols-2">
            <div class="reveal" x-data x-intersect.once="$el.classList.add('is-visible')">
                <p class="eyebrow">{{ __('Care for every stage') }}</p>
                <h2 class="font-display mt-4 text-4xl leading-tight font-semibold tracking-tight text-balance sm:text-5xl">{{ __('Tests chosen for the person, not just the ear.') }}</h2>
            </div>
            <p class="reveal text-ink/65 md:pb-2" x-data x-intersect.once="$el.classList.add('is-visible')" style="--d:120ms">
                {{ __('Babies, children, adults and seniors each need a different approach. We pick the tests that give a clear answer at every age.') }}
            </p>
        </div>

        <div class="no-scrollbar -mx-5 mt-10 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-4 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 lg:grid-cols-4">
            @foreach ([
                ['label' => __('Newborns'), 'age' => __('0–12 months'), 'body' => __('Gentle screening while baby sleeps: OAEs and ABR/BERA.'), 'photo' => 'age-newborns', 'focus' => '50% 35%', 'fg' => 'text-coral-600'],
                ['label' => __('Children'), 'age' => __('1–12 years'), 'body' => __('Play-based behavioural tests, tympanometry and school screening.'), 'photo' => 'age-children', 'focus' => '50% 30%', 'fg' => 'text-amber-700'],
                ['label' => __('Adults'), 'age' => __('13–59 years'), 'body' => __('PTA, speech tests, pre-employment checks and tinnitus care.'), 'photo' => 'age-adults', 'focus' => '50% 30%', 'fg' => 'text-sea-700'],
                ['label' => __('Seniors'), 'age' => __('60+ years'), 'body' => __('Full hearing loss assessment, hearing aid fitting and after-care.'), 'photo' => 'age-seniors', 'focus' => '50% 40%', 'fg' => 'text-indigo-700'],
            ] as $i => $group)
                <div x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: {{ $i * 100 }}ms"
                     class="reveal card w-[78%] shrink-0 snap-start p-5 sm:w-auto">
                    <div class="group relative h-44 overflow-hidden rounded-2xl bg-sand">
                        <img src="{{ asset('images/photos/'.$group['photo'].'.webp') }}" alt="{{ $group['label'] }}"
                             loading="lazy" decoding="async"
                             class="absolute inset-0 size-full object-cover transition-transform duration-700 group-hover:scale-[1.05]"
                             style="object-position: {{ $group['focus'] }}">
                        <span class="absolute top-3 start-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-bold shadow-sm {{ $group['fg'] }}">{{ $group['age'] }}</span>
                    </div>
                    <h3 class="mt-4 text-lg font-semibold">{{ $group['label'] }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-ink/60">{{ $group['body'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ───────────── Latest news ───────────── --}}
    @if ($news->isNotEmpty())
        <section class="container-x pb-20 sm:pb-28" aria-labelledby="news-title">
            <div class="reveal flex flex-wrap items-end justify-between gap-4" x-data x-intersect.once="$el.classList.add('is-visible')">
                <div>
                    <p class="eyebrow">{{ __('News') }}</p>
                    <h2 id="news-title" class="font-display mt-4 text-4xl leading-tight font-semibold tracking-tight sm:text-5xl">{{ __('Latest from the centre') }}</h2>
                </div>
                <a href="{{ route('news') }}" wire:navigate class="btn-ghost">{{ __('All news') }} <x-icon name="arrow-right" class="size-4 flip-rtl" /></a>
            </div>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($news as $post)
                    <x-news-card :post="$post" :delay="$loop->index * 90" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───────────── Brands ───────────── --}}
    <x-brands class="pb-20 sm:pb-28" />

    {{-- ───────────── Final CTA ───────────── --}}
    <section class="container-x pb-20 sm:pb-28">
        <div x-data x-intersect.once="$el.classList.add('is-visible')"
             class="reveal relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-sea-600 via-sea-700 to-sea-900 px-6 py-14 text-center text-paper sm:px-12 sm:py-20">
            <div class="pointer-events-none absolute inset-0 grid place-items-center" aria-hidden="true">
                @foreach ([0, 1.2, 2.4] as $delay)
                    <div class="absolute size-72 rounded-full border border-white/25 animate-ring" style="animation-delay: {{ $delay }}s"></div>
                @endforeach
            </div>
            <h2 class="font-display relative mx-auto max-w-2xl text-4xl leading-tight font-semibold tracking-tight text-balance sm:text-5xl">{{ __('Ready to hear what you’ve been missing?') }}</h2>
            <p class="relative mx-auto mt-4 max-w-md text-paper/75">{{ __('Book now — it takes less than a minute and there’s nothing to pay online.') }}</p>
            <div class="relative mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('book') }}" wire:navigate class="btn-primary !px-8 !py-4 text-base">
                    <x-icon name="calendar-check" /> {{ __('Book an appointment') }}
                </a>
                @if ($wa = \App\Support\Settings::whatsappLink(__('Hello, I would like to ask about a hearing test.')))
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn-whatsapp !px-8 !py-4 text-base">
                        <x-icon name="whatsapp" /> {{ __('Ask on WhatsApp') }}
                    </a>
                @endif
            </div>
        </div>
    </section>
</div>
