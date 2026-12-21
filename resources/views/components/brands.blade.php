@props(['heading' => true])

@php
    // Logos in public/images/brands, with their backgrounds removed.
    // Signia and Rexton need a dark tile: their white/yellow artwork vanishes on white.
    $brands = [
        ['name' => 'Oticon', 'file' => 'oticon', 'url' => 'https://www.oticon.global/', 'dark' => false, 'kind' => __('Hearing aids'), 'size' => 'max-h-14 max-w-[82%]'],
        ['name' => 'Signia', 'file' => 'signia', 'url' => 'https://www.signia.net/en/', 'dark' => true, 'kind' => __('Hearing aids'), 'size' => 'max-h-[4.5rem] max-w-[82%]'],
        ['name' => 'Rexton', 'file' => 'rexton', 'url' => 'https://www.rexton.com/en/', 'dark' => true, 'kind' => __('Hearing aids'), 'size' => 'max-h-9 max-w-[92%]'],
        ['name' => 'Interton', 'file' => 'interton', 'url' => 'https://www.interton.com/en/', 'dark' => false, 'kind' => __('Hearing aids'), 'size' => 'max-h-[4.5rem] max-w-[82%]'],
        ['name' => 'MED-EL', 'file' => 'medel', 'url' => 'https://www.medel.com/', 'dark' => false, 'kind' => __('Cochlear implants'), 'size' => 'max-h-11 max-w-36 sm:max-w-[82%]'],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'container-x']) }} aria-labelledby="brands-title">
    @if ($heading)
        <div class="grid items-end gap-6 md:grid-cols-2">
            <div class="reveal" x-data x-intersect.once="$el.classList.add('is-visible')">
                <p class="eyebrow">{{ __('Brands we fit') }}</p>
                <h2 id="brands-title" class="font-display mt-4 text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-5xl">{{ __('Hearing aid and implant brands we fit and service.') }}</h2>
            </div>
            <p class="reveal text-ink/65 md:pb-2" x-data x-intersect.once="$el.classList.add('is-visible')" style="--d:120ms">
                {{ __('We fit, program and look after hearing aids and cochlear implants from leading international makers, so you can choose what suits your hearing and budget.') }}
            </p>
        </div>
    @endif

    <ul class="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5">
        @foreach ($brands as $i => $brand)
            <li x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: {{ $i * 80 }}ms"
                class="reveal {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }}">
                <a href="{{ $brand['url'] }}" target="_blank" rel="noopener noreferrer"
                   aria-label="{{ __(':brand website (opens in a new tab)', ['brand' => $brand['name']]) }}"
                   @class([
                    'group relative flex h-full flex-col items-center justify-between gap-3 rounded-3xl p-4 pt-6 ring-1 transition duration-300 hover:-translate-y-1 hover:shadow-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sea-600 sm:p-5 sm:pt-7',
                    'bg-ink ring-ink' => $brand['dark'],
                    'bg-white ring-ink/8' => ! $brand['dark'],
                ])>
                    <x-icon name="external" :class="'absolute end-3 top-3 size-4 opacity-0 transition-opacity duration-300 group-hover:opacity-100 group-focus-visible:opacity-100 '.($brand['dark'] ? 'text-paper/60' : 'text-ink/40')" />
                    <div class="grid h-20 w-full place-items-center">
                        <img src="{{ asset('images/brands/'.$brand['file'].'.webp') }}" alt="{{ $brand['name'] }}"
                             loading="lazy" decoding="async"
                             class="{{ $brand['size'] }} w-auto object-contain transition-transform duration-300 group-hover:scale-105">
                    </div>
                    <span @class([
                        'rounded-full px-2.5 py-1 text-[11px] font-bold',
                        'bg-white/10 text-paper/75' => $brand['dark'],
                        'bg-sea-50 text-sea-800' => ! $brand['dark'],
                    ])>{{ $brand['kind'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
