@props(['name' => null, 'light' => false])
<span {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center gap-2.5']) }}>
    <span class="relative grid size-10 shrink-0 place-items-center rounded-2xl {{ $light ? 'bg-paper text-sea-800' : 'bg-sea-700 text-paper' }}">
        <svg viewBox="0 0 32 32" class="size-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
            <path d="M11 13a6 6 0 1 1 12 0c0 3-2 4-3 5.5S19 22 19 23a3.5 3.5 0 0 1-6.5 1.6"/>
            <path d="M15 13.5a2 2 0 0 1 4 0c0 1.3-1.4 1.8-1.4 3"/>
            <path d="M6 11.5a8 8 0 0 0 0 9" class="text-coral-400" stroke="currentColor"/>
        </svg>
        <span class="absolute -end-0.5 -top-0.5 size-2.5 rounded-full bg-coral-400 ring-2 {{ $light ? 'ring-sea-900' : 'ring-paper' }}"></span>
    </span>
    <span class="logo-name font-display min-w-0 text-[15px] leading-[1.15] font-semibold tracking-tight sm:text-lg sm:leading-tight {{ $light ? 'text-paper' : 'text-ink' }}">{{ $name ?? \App\Support\Settings::labName() }}</span>
</span>
