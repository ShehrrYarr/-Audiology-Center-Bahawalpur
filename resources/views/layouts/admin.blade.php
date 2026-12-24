@php
    $labName = \App\Support\Settings::labName();
    $unreadMessages = auth()->check() ? \App\Models\ContactMessage::unread()->count() : 0;
    $nav = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'chart'],
        ['route' => 'admin.appointments', 'label' => 'Bookings', 'icon' => 'list'],
        ['route' => 'admin.schedule', 'label' => 'Schedule', 'icon' => 'calendar'],
        ['route' => 'admin.news', 'label' => 'News', 'icon' => 'news'],
        ['route' => 'admin.certificates', 'label' => 'Certificates', 'short' => 'Certs', 'icon' => 'award'],
        ['route' => 'admin.messages', 'label' => 'Messages', 'icon' => 'message'],
        ['route' => 'admin.settings', 'label' => 'Settings', 'icon' => 'settings'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0e3a36">
    <title>{{ isset($title) ? $title.' · ' : '' }}Admin · {{ $labName }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (request()->routeIs('admin.news.create', 'admin.news.edit'))
        @vite('resources/js/news-editor.js')
    @endif
    @livewireStyles
</head>
<body class="min-h-dvh bg-[#f3f1ec]">
    @auth
        <div class="lg:grid lg:min-h-dvh lg:grid-cols-[16rem_1fr]">
            {{-- Sidebar (desktop) --}}
            <aside class="sticky top-0 hidden h-dvh flex-col bg-sea-900 p-5 text-paper lg:flex">
                <a href="{{ route('admin.dashboard') }}" wire:navigate class="mb-8 block"><x-logo :name="$labName" light /></a>
                <nav class="grid gap-1" aria-label="Admin">
                    @foreach ($nav as $item)
                        <a href="{{ route($item['route']) }}" wire:navigate
                           @class([
                               'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                               'bg-white/10 text-white' => request()->routeIs($item['route'], $item['route'].'.*'),
                               'text-paper/60 hover:bg-white/5 hover:text-white' => ! request()->routeIs($item['route'], $item['route'].'.*'),
                           ])>
                            <x-icon :name="$item['icon']" class="size-5" /> {{ $item['label'] }}
                            @if ($item['route'] === 'admin.messages' && $unreadMessages)
                                <span class="ms-auto rounded-full bg-coral-500 px-2 py-0.5 text-xs font-bold text-white">{{ $unreadMessages }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
                <div class="mt-auto grid gap-1 border-t border-white/10 pt-4">
                    <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-paper/60 hover:bg-white/5 hover:text-white">
                        <x-icon name="external" class="size-5" /> View website
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-paper/60 hover:bg-white/5 hover:text-white">
                            <x-icon name="logout" class="size-5" /> Log out
                        </button>
                    </form>
                    <p class="mt-2 truncate px-3 text-xs text-paper/40">{{ auth()->user()->email }}</p>
                </div>
            </aside>

            {{-- Top bar (mobile) --}}
            <header class="sticky top-0 z-30 flex h-14 items-center justify-between bg-sea-900 px-4 text-paper lg:hidden">
                <x-logo :name="$labName" light class="scale-90 origin-left" />
                <div class="flex items-center">
                    <a href="{{ route('admin.settings') }}" wire:navigate @class(['grid size-10 place-items-center rounded-full hover:bg-white/10', 'bg-white/10 text-white' => request()->routeIs('admin.settings'), 'text-paper/70' => ! request()->routeIs('admin.settings')]) aria-label="Settings"><x-icon name="settings" /></a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="grid size-10 place-items-center rounded-full text-paper/70 hover:bg-white/10" aria-label="Log out"><x-icon name="logout" /></button>
                    </form>
                </div>
            </header>

            <main class="min-w-0 px-4 pt-5 pb-28 sm:px-6 lg:px-10 lg:pt-8 lg:pb-12">
                {{ $slot }}
            </main>

            {{-- Bottom tabs (mobile). Settings is in the top bar, to leave room for the rest --}}
            <nav class="safe-bottom fixed inset-x-0 bottom-0 z-30 grid grid-cols-6 border-t border-ink/5 bg-white/95 pt-1.5 backdrop-blur lg:hidden" aria-label="Admin">
                @foreach (array_filter($nav, fn ($item) => $item['route'] !== 'admin.settings') as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate
                       @class([
                           'flex flex-col items-center gap-0.5 py-1.5 text-[11px] font-semibold',
                           'text-sea-700' => request()->routeIs($item['route'], $item['route'].'.*'),
                           'text-ink/45' => ! request()->routeIs($item['route'], $item['route'].'.*'),
                       ])>
                        <span @class(['relative grid h-7 w-12 place-items-center rounded-full transition', 'bg-sea-100' => request()->routeIs($item['route'], $item['route'].'.*')])>
                            <x-icon :name="$item['icon']" class="size-5" />
                            @if ($item['route'] === 'admin.messages' && $unreadMessages)
                                <span class="absolute -end-0.5 -top-1 min-w-4 rounded-full bg-coral-500 px-1 text-center text-[10px] leading-4 font-bold text-white">{{ $unreadMessages }}</span>
                            @endif
                        </span>
                        {{ $item['short'] ?? $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    @else
        <main>{{ $slot }}</main>
    @endauth

    @livewireScripts
</body>
</html>
