@props(['icon' => 'audiogram', 'tone' => 'teal'])
@php
    $tones = [
        'teal' => ['bg' => 'bg-sea-100', 'a' => 'text-sea-600', 'b' => 'text-sea-300'],
        'coral' => ['bg' => 'bg-coral-100', 'a' => 'text-coral-500', 'b' => 'text-coral-300'],
        'indigo' => ['bg' => 'bg-indigo-100', 'a' => 'text-indigo-600', 'b' => 'text-indigo-300'],
        'amber' => ['bg' => 'bg-amber-100', 'a' => 'text-amber-600', 'b' => 'text-amber-300'],
        'rose' => ['bg' => 'bg-rose-100', 'a' => 'text-rose-500', 'b' => 'text-rose-300'],
    ];
    $t = $tones[$tone] ?? $tones['teal'];
@endphp
<div {{ $attributes->merge(['class' => "relative grid place-items-center overflow-hidden rounded-2xl {$t['bg']}"]) }}>
    <svg viewBox="0 0 120 120" class="h-full w-full" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @switch($icon)
            @case('audiogram')
                <g class="{{ $t['b'] }}" stroke="currentColor" stroke-width="1.2" opacity=".8">
                    @foreach ([30, 45, 60, 75, 90] as $y)<path d="M22 {{ $y }}h76"/>@endforeach
                    @foreach ([30, 47, 64, 81, 98] as $x)<path d="M{{ $x }} 26v68"/>@endforeach
                </g>
                <g class="{{ $t['a'] }}" stroke="currentColor" stroke-width="3">
                    <path class="draw-path" d="M30 38 L47 42 L64 52 L81 70 L98 78"/>
                    @foreach ([[30, 38], [47, 42], [64, 52], [81, 70], [98, 78]] as [$x, $y])
                        <circle cx="{{ $x }}" cy="{{ $y }}" r="4" fill="white"/>
                    @endforeach
                </g>
                <g class="text-coral-500" stroke="currentColor" stroke-width="2.6">
                    <path class="draw-path" style="--d:300ms" d="M30 34 L47 36 L64 44 L81 58 L98 64" stroke-dasharray="1 0"/>
                    @foreach ([[30, 34], [47, 36], [64, 44], [81, 58], [98, 64]] as [$x, $y])
                        <path d="M{{ $x - 3 }} {{ $y - 3 }}l6 6m0-6-6 6"/>
                    @endforeach
                </g>
                @break
            @case('baby')
                <g class="{{ $t['b'] }}" stroke="currentColor" stroke-width="3">
                    <path d="M92 44a20 20 0 0 1 0 32"/><path d="M100 36a32 32 0 0 1 0 48"/>
                </g>
                <circle cx="56" cy="62" r="28" fill="white" class="{{ $t['a'] }}" stroke="currentColor" stroke-width="3"/>
                <g class="{{ $t['a'] }}" stroke="currentColor" stroke-width="3">
                    <path d="M44 34c4-8 16-9 20-2"/>
                    <circle cx="47" cy="60" r="2.4" fill="currentColor"/>
                    <circle cx="65" cy="60" r="2.4" fill="currentColor"/>
                    <path d="M49 72c4 4 10 4 14 0"/>
                    <path class="draw-path" d="M83 54c5 0 7 4 7 8s-3 8-7 8"/>
                </g>
                <circle cx="40" cy="68" r="4" class="text-coral-300" fill="currentColor" opacity=".7"/>
                <circle cx="72" cy="68" r="4" class="text-coral-300" fill="currentColor" opacity=".7"/>
                @break
            @case('implant')
                <path class="{{ $t['b'] }}" fill="currentColor" opacity=".35" d="M36 100c0-14-8-18-8-36 0-22 16-38 38-38s34 16 34 34c0 8-4 12-2 18l6 10-8 2v8c0 6-6 8-14 6l-6-2v-2"/>
                <path class="{{ $t['a'] }} draw-path" stroke="currentColor" stroke-width="3" d="M36 100c0-14-8-18-8-36 0-22 16-38 38-38s34 16 34 34c0 8-4 12-2 18l6 10-8 2v8c0 6-6 8-14 6l-6-2"/>
                <circle cx="56" cy="50" r="11" fill="white" class="{{ $t['a'] }}" stroke="currentColor" stroke-width="3"/>
                <circle cx="56" cy="50" r="4" class="{{ $t['a'] }}" fill="currentColor"/>
                <path class="text-coral-500" stroke="currentColor" stroke-width="3" d="M56 61c0 8 4 10 10 12"/>
                <rect x="64" y="68" width="10" height="16" rx="5" fill="white" class="text-coral-500" stroke="currentColor" stroke-width="3"/>
                @break
            @case('hearing-aid')
                <g class="{{ $t['b'] }}" stroke="currentColor" stroke-width="3">
                    <path d="M24 46a22 22 0 0 0 0 28"/><path d="M16 38a34 34 0 0 0 0 44"/>
                </g>
                <path fill="white" class="{{ $t['a'] }}" stroke="currentColor" stroke-width="3" d="M66 22c14 0 24 10 24 26v22c0 8-6 12-12 12s-10-4-10-10V40c0-6-4-8-8-8-6 0-8-10 6-10Z"/>
                <circle cx="80" cy="66" r="3" class="{{ $t['a'] }}" fill="currentColor"/>
                <path d="M74 44h10" class="{{ $t['b'] }}" stroke="currentColor" stroke-width="3"/>
                <path class="text-coral-500 draw-path" stroke="currentColor" stroke-width="3" d="M60 28c-14 2-20 14-18 30s6 30 2 40"/>
                <ellipse cx="44" cy="100" rx="7" ry="5" fill="white" class="text-coral-500" stroke="currentColor" stroke-width="3"/>
                @break
            @default
                <path fill="white" class="{{ $t['a'] }}" stroke="currentColor" stroke-width="3" d="M24 36h48a10 10 0 0 1 10 10v20a10 10 0 0 1-10 10H46l-14 12V76h-8a10 10 0 0 1-10-10V46a10 10 0 0 1 10-10Z"/>
                <path class="{{ $t['a'] }} draw-path" stroke="currentColor" stroke-width="3" d="M26 56h6l4-8 6 16 6-20 6 20 4-8h6"/>
                <path class="text-coral-500" fill="currentColor" d="M90 40c-4-6-14-4-14 4 0 8 14 14 14 14s14-6 14-14c0-8-10-10-14-4Z"/>
        @endswitch
    </svg>
</div>
