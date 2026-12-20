@props(['name' => null, 'light' => false])
<span {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center gap-2.5']) }}>
    <img src="{{ asset('images/logo-128.png') }}" srcset="{{ asset('images/logo-128.png') }} 1x, {{ asset('images/logo-256.png') }} 2x"
         alt="" width="48" height="48" decoding="async"
         class="size-11 shrink-0 rounded-full sm:size-12 {{ $light ? 'ring-2 ring-paper/90' : '' }}">
    <span class="logo-name font-display min-w-0 text-[15px] leading-[1.15] font-semibold tracking-tight sm:text-lg sm:leading-tight {{ $light ? 'text-paper' : 'text-ink' }}">{{ $name ?? \App\Support\Settings::labName() }}</span>
</span>
