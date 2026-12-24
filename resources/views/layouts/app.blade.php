@php
    use App\Support\Settings;
    $labName = Settings::labName();
    $isUrdu = app()->getLocale() === 'ur';
    $hideBookBar = request()->routeIs('book', 'booking.confirmed');
    $nav = [
        ['route' => 'home', 'label' => __('Home')],
        ['route' => 'services', 'label' => __('Services')],
        ['route' => 'hearing-test', 'label' => __('Free hearing test')],
        ['route' => 'news', 'label' => __('News')],
        ['route' => 'about', 'label' => __('About us')],
        ['route' => 'contact', 'label' => __('Contact us')],
        ['route' => 'track', 'label' => __('Track booking'), 'phoneOnly' => true],
    ];
    $pageTitle = (isset($title) ? __($title).' · ' : '').$labName;
    $pageDescription = $description ?? __('Hearing tests, screening, hearing aids, cochlear implant care and tinnitus therapy. Book your appointment online in under a minute.');
    $facebook = Settings::get('facebook_url');
    $whatsapp = Settings::whatsappLink();
    $phone = Settings::get('lab_phone');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isUrdu ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f7f3ec">
    <meta name="description" content="{{ $pageDescription }}">
    <title>{{ $pageTitle }}</title>
    {{-- How a shared link looks on WhatsApp and Facebook --}}
    <meta property="og:site_name" content="{{ $labName }}">
    <meta property="og:type" content="{{ $pageType ?? 'website' }}">
    <meta property="og:title" content="{{ isset($title) ? __($title) : $labName }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $image ?? asset('images/logo-512.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-paper">{{ __('Skip to content') }}</a>

    {{-- Header --}}
    <header x-data="{ open: false, scrolled: false }"
            x-init="scrolled = window.scrollY > 8"
            @scroll.window.throttle.50ms="scrolled = window.scrollY > 8"
            @keydown.escape.window="open = false"
            class="sticky top-0 z-40 transition-all duration-500"
            :class="scrolled ? 'bg-paper/85 shadow-[0_1px_0_rgba(15,36,39,.06)] backdrop-blur-xl' : 'bg-transparent'">
        <div class="container-x flex h-16 items-center justify-between gap-3 sm:h-20 xl:max-w-7xl">
            <a href="{{ route('home') }}" wire:navigate class="min-w-0 max-w-[12.5rem] sm:max-w-none" aria-label="{{ $labName }}">
                <x-logo :name="$labName" />
            </a>

            <nav class="hidden items-center gap-1 xl:flex" aria-label="{{ __('Main') }}">
                @foreach (array_filter($nav, fn ($item) => ! isset($item['phoneOnly'])) as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate
                       @class([
                           'rounded-full px-3 py-2 text-sm font-semibold whitespace-nowrap transition xl:px-4',
                           'bg-ink/5 text-ink' => request()->routeIs($item['route'], $item['route'].'.show'),
                           'text-ink/60 hover:text-ink' => ! request()->routeIs($item['route'], $item['route'].'.show'),
                       ])>{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('language', $isUrdu ? 'en' : 'ur') }}"
                   class="inline-flex h-10 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-ink/70 ring-1 ring-ink/10 transition hover:bg-white hover:text-ink"
                   hreflang="{{ $isUrdu ? 'en' : 'ur' }}">
                    <x-icon name="globe" class="size-4" />
                    @if ($isUrdu)
                        <span class="latin" aria-label="English"><span class="sm:hidden">EN</span><span class="hidden sm:inline">English</span></span>
                    @else
                        <span class="font-urdu leading-none">اردو</span>
                    @endif
                </a>
                <a href="{{ route('book') }}" wire:navigate class="btn-primary hidden !py-2.5 sm:inline-flex">
                    {{ __('Book appointment') }}
                </a>
                <button type="button" class="grid size-10 place-items-center rounded-full ring-1 ring-ink/10 xl:hidden"
                        @click="open = true" :aria-expanded="open" aria-label="{{ __('Open menu') }}">
                    <x-icon name="menu" />
                </button>
            </div>
        </div>

        {{-- Mobile menu --}}
        <template x-teleport="body">
            <div x-show="open" x-cloak class="fixed inset-0 z-50 xl:hidden" role="dialog" aria-modal="true">
                <div x-show="open" x-transition.opacity.duration.300ms class="absolute inset-0 bg-ink/40 backdrop-blur-sm" @click="open = false"></div>
                <div x-show="open"
                     x-transition:enter="transition duration-500 ease-[cubic-bezier(.22,1,.36,1)]"
                     x-transition:enter-start="translate-y-full"
                     x-transition:leave="transition duration-300"
                     x-transition:leave-end="translate-y-full"
                     class="safe-bottom absolute inset-x-0 bottom-0 rounded-t-[2rem] bg-paper px-5 pt-3">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-ink/15"></div>
                    <nav class="grid gap-1" aria-label="{{ __('Main') }}">
                        @foreach ($nav as $item)
                            <a href="{{ route($item['route']) }}" wire:navigate @click="open = false"
                               class="flex items-center justify-between rounded-2xl px-4 py-4 text-lg font-semibold hover:bg-white">
                                {{ $item['label'] }}
                                <x-icon name="chevron-right" class="size-5 text-ink/30 flip-rtl" />
                            </a>
                        @endforeach
                    </nav>
                    <div class="mt-4 grid gap-2 pb-2">
                        <a href="{{ route('book') }}" wire:navigate @click="open = false" class="btn-primary w-full !py-4 text-base">
                            <x-icon name="calendar-check" /> {{ __('Book appointment') }}
                        </a>
                        @if ($whatsapp)
                            <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn-whatsapp w-full !py-4 text-base">
                                <x-icon name="whatsapp" /> {{ __('Chat on WhatsApp') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </template>
    </header>

    <main id="main" class="{{ $hideBookBar ? '' : 'pb-24 md:pb-0' }}">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="relative overflow-hidden bg-sea-900 text-paper">
        <div class="grain pointer-events-none absolute inset-0"></div>
        <div class="container-x relative grid gap-10 py-14 md:grid-cols-[1.4fr_1fr_1fr] {{ $hideBookBar ? '' : 'pb-32 md:pb-14' }}">
            <div class="max-w-sm">
                <x-logo :name="$labName" light />
                <p class="mt-4 text-sm leading-relaxed text-paper/70">
                    {{ __('Diagnostic hearing tests, newborn screening, hearing aids, cochlear implant care and tinnitus therapy — for every age, under one roof.') }}
                </p>
            </div>
            <div>
                <h2 class="text-xs font-semibold tracking-widest text-paper/50 uppercase">{{ __('Explore') }}</h2>
                <ul class="mt-4 grid gap-2.5 text-sm">
                    <li><a href="{{ route('services') }}" wire:navigate class="text-paper/80 hover:text-white">{{ __('All services') }}</a></li>
                    <li><a href="{{ route('hearing-test') }}" wire:navigate class="text-paper/80 hover:text-white">{{ __('Free hearing test') }}</a></li>
                    <li><a href="{{ route('book') }}" wire:navigate class="text-paper/80 hover:text-white">{{ __('Book appointment') }}</a></li>
                    <li><a href="{{ route('track') }}" wire:navigate class="text-paper/80 hover:text-white">{{ __('Track booking') }}</a></li>
                    <li><a href="{{ route('news') }}" wire:navigate class="text-paper/80 hover:text-white">{{ __('News') }}</a></li>
                    <li><a href="{{ route('about') }}" wire:navigate class="text-paper/80 hover:text-white">{{ __('About us') }}</a></li>
                    <li><a href="{{ route('contact') }}" wire:navigate class="text-paper/80 hover:text-white">{{ __('Contact us') }}</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-xs font-semibold tracking-widest text-paper/50 uppercase">{{ __('Visit us') }}</h2>
                <ul class="mt-4 grid gap-3 text-sm text-paper/80">
                    @if (Settings::get('opening_hours'))
                        <li class="flex gap-2.5"><x-icon name="clock" class="mt-0.5 size-4 text-sea-300" /> <span class="latin">{{ Settings::get('opening_hours') }}</span></li>
                    @endif
                    @if ($phone)
                        <li class="flex gap-2.5"><x-icon name="phone" class="mt-0.5 size-4 text-sea-300" /> <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="latin hover:text-white" dir="ltr">{{ $phone }}</a></li>
                    @endif
                    @if (Settings::get('address'))
                        <li class="flex gap-2.5"><x-icon name="map-pin" class="mt-0.5 size-4 text-sea-300" /> <span>{{ Settings::get('address') }}</span></li>
                    @endif
                    @if ($whatsapp)
                        <li><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-paper/80 hover:text-white"><x-icon name="whatsapp" class="size-4 text-[#3ddc84]" /> {{ __('Chat on WhatsApp') }}</a></li>
                    @endif
                    @if ($facebook)
                        <li><a href="{{ $facebook }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-paper/80 hover:text-white"><x-icon name="facebook" class="size-4 text-[#7fb2ff]" /> {{ __('Find us on Facebook') }}</a></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="relative border-t border-paper/10">
            <div class="container-x flex flex-col gap-2 py-5 text-xs text-paper/50 sm:flex-row sm:justify-between {{ $hideBookBar ? '' : 'pb-28 md:pb-5' }}">
                <p>© {{ now()->year }} {{ $labName }}</p>
                <p>{{ __('Made for hearing, with care.') }}</p>
            </div>
        </div>
    </footer>

    {{-- Mobile sticky booking bar --}}
    @unless ($hideBookBar)
        <div class="safe-bottom fixed inset-x-0 bottom-0 z-30 px-4 pt-3 md:hidden">
            <div class="flex items-center gap-2 rounded-full bg-ink p-1.5 ps-5 shadow-2xl shadow-ink/30">
                <div class="min-w-0 flex-1 text-paper">
                    <p class="truncate text-sm font-semibold">{{ __('Book in under a minute') }}</p>
                </div>
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="grid size-11 place-items-center rounded-full bg-[#1faa53] text-white" aria-label="{{ __('Chat on WhatsApp') }}">
                        <x-icon name="whatsapp" />
                    </a>
                @endif
                <a href="{{ request()->routeIs('services.show') ? route('book', ['tests' => request()->route('slug')]) : route('book') }}" wire:navigate class="btn-primary !px-5 !py-3">
                    {{ __('Book now') }}
                </a>
            </div>
        </div>
    @endunless

    @livewireScripts
</body>
</html>
