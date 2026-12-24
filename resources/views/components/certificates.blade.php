@php
    use App\Models\Certificate;
    use App\Support\Team;

    // How many show before "Show all" is pressed
    $limit = 8;
    $certificates = Certificate::wall();
    $founders = collect(Team::founders())->keyBy('slug')->map(fn ($p) => Team::tr($p['name']));
    $counts = $certificates->countBy('person');
    // English titles keep the English font on the Urdu site
    $latin = fn (string $title) => ! preg_match('/\p{Arabic}/u', $title);
    $items = $certificates->map(fn ($c) => ['id' => $c->id, 'person' => $c->person, 'title' => $c->title, 'name' => $founders[$c->person], 'latin' => $latin($c->title), 'src' => $c->url()])->values();
@endphp

@if ($certificates->isNotEmpty())
<section {{ $attributes->merge(['class' => 'container-x']) }} aria-labelledby="certificates-title"
         x-data="certificateWall({ items: {{ Js::from($items) }}, limit: {{ $limit }} })"
         @keydown.window.escape="close()" @keydown.window.arrow-right="side(1)" @keydown.window.arrow-left="side(-1)">
    <div class="reveal" x-data x-intersect.once="$el.classList.add('is-visible')">
        <p class="eyebrow">{{ __('Certifications') }}</p>
        <h2 id="certificates-title" class="font-display mt-4 max-w-2xl text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-5xl">{{ __('The training behind your care.') }}</h2>
        <p class="mt-4 max-w-xl text-ink/65">{{ __('Certificates earned by our audiologists. Tap one to see it larger.') }}</p>
    </div>

    @if ($counts->count() > 1)
        <div class="no-scrollbar -mx-5 mt-7 flex gap-2 overflow-x-auto px-5 py-1 sm:mx-0 sm:px-0">
            @foreach (['all' => __('All')] + $founders->all() as $slug => $label)
                <button type="button" @click="filter('{{ $slug }}')" :aria-pressed="person === '{{ $slug }}'"
                        class="inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold ring-1 transition"
                        :class="person === '{{ $slug }}' ? 'bg-ink text-paper ring-ink' : 'bg-white text-ink/70 ring-ink/10 hover:text-ink hover:ring-ink/30'">
                    {{ $label }} <span class="latin text-xs opacity-60">{{ $slug === 'all' ? $certificates->count() : $counts[$slug] ?? 0 }}</span>
                </button>
            @endforeach
        </div>
    @endif

    <ul class="mt-6 grid grid-cols-2 gap-x-3 gap-y-6 sm:grid-cols-3 sm:gap-x-5 sm:gap-y-8 lg:grid-cols-4">
        @foreach ($certificates as $c)
            <li x-show="shown.has({{ $c->id }})" @if ($loop->index >= $limit) x-cloak @endif
                x-transition:enter="transition duration-500 ease-spring" x-transition:enter-start="opacity-0 translate-y-3">
                <button type="button" @click="view({{ $c->id }})" class="group block w-full text-start"
                        aria-label="{{ __('Open certificate: :title, :name', ['title' => $c->title, 'name' => $founders[$c->person]]) }}">
                    {{-- Frame, white mat, certificate --}}
                    <span class="block rounded-xl bg-gradient-to-br from-sea-800 to-ink p-1.5 shadow-[0_14px_30px_-14px_rgba(15,36,39,.45)] transition duration-300 group-hover:-translate-y-1 group-hover:shadow-[0_22px_38px_-14px_rgba(15,36,39,.5)] sm:p-2">
                        <span class="grid aspect-[4/3] place-items-center overflow-hidden rounded-md bg-white p-2 sm:p-2.5">
                            <img src="{{ $c->thumbUrl() }}" alt="" width="{{ $c->width }}" height="{{ $c->height }}" loading="lazy" decoding="async"
                                 class="h-full min-h-0 w-full object-contain transition-transform duration-500 group-hover:scale-[1.03]">
                        </span>
                    </span>
                    <span @class(['mt-3 line-clamp-4 text-sm font-semibold break-words rtl:text-right', 'latin !leading-snug' => $latin($c->title)]) dir="auto">{{ $c->title }}</span>
                    <span class="mt-1 block text-xs text-ink/55">{{ $founders[$c->person] }}</span>
                </button>
            </li>
        @endforeach
    </ul>

    <div class="mt-8 text-center" x-show="list.length > {{ $limit }}" @if ($certificates->count() <= $limit) x-cloak @endif>
        <button type="button" @click="all = ! all" class="btn-ghost">
            <span x-show="! all">{!! str_replace(':count', '<span class="latin" x-text="list.length">'.$certificates->count().'</span>', e(__('Show all :count certificates'))) !!}</span>
            <span x-cloak x-show="all">{{ __('Show fewer') }}</span>
            <x-icon name="chevron-down" class="size-4 transition-transform" ::class="all && 'rotate-180'" />
        </button>
    </div>

    {{-- Full-size viewer --}}
    <template x-teleport="body">
        <div x-show="open !== null" x-cloak x-trap.noscroll="open !== null" x-transition.opacity
             class="fixed inset-0 z-50 flex flex-col bg-ink text-paper" role="dialog" aria-modal="true" :aria-label="current?.title ?? '{{ __('Certificate') }}'">
            <div class="flex items-center justify-between gap-4 px-4 pt-4 sm:px-6">
                <p class="latin text-sm font-semibold text-paper/70" dir="ltr"><span x-text="(open ?? 0) + 1"></span> / <span x-text="list.length"></span></p>
                <button type="button" @click="close()" class="grid size-11 place-items-center rounded-full bg-white/10 transition hover:bg-white/20" aria-label="{{ __('Close') }}"><x-icon name="x" /></button>
            </div>

            <div class="relative min-h-0 flex-1 p-3 sm:px-20 sm:py-4" @click.self="close()" @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)">
                <template x-if="current">
                    <img :key="current.id" :src="current.src" :alt="current.title" class="pointer-events-none mx-auto h-full w-full object-contain">
                </template>
                <button type="button" x-show="list.length > 1" @click="go(-1)" class="absolute start-3 top-1/2 hidden size-12 -translate-y-1/2 place-items-center rounded-full bg-white/10 transition hover:bg-white/20 sm:grid" aria-label="{{ __('Previous certificate') }}"><x-icon name="chevron-left" class="flip-rtl" /></button>
                <button type="button" x-show="list.length > 1" @click="go(1)" class="absolute end-3 top-1/2 hidden size-12 -translate-y-1/2 place-items-center rounded-full bg-white/10 transition hover:bg-white/20 sm:grid" aria-label="{{ __('Next certificate') }}"><x-icon name="chevron-right" class="flip-rtl" /></button>
            </div>

            <div class="safe-bottom flex items-center justify-between gap-3 px-4 pt-2 sm:justify-center sm:px-6 sm:pb-6 sm:text-center">
                <button type="button" x-show="list.length > 1" @click="go(-1)" class="grid size-11 shrink-0 place-items-center rounded-full bg-white/10 sm:hidden" aria-label="{{ __('Previous certificate') }}"><x-icon name="chevron-left" class="flip-rtl" /></button>
                <div class="min-w-0 flex-1 text-center" aria-live="polite">
                    <p class="font-semibold break-words" :class="current?.latin && 'latin !leading-snug'" dir="auto" x-text="current?.title"></p>
                    <p class="mt-0.5 text-sm text-paper/60" x-text="current?.name"></p>
                </div>
                <button type="button" x-show="list.length > 1" @click="go(1)" class="grid size-11 shrink-0 place-items-center rounded-full bg-white/10 sm:hidden" aria-label="{{ __('Next certificate') }}"><x-icon name="chevron-right" class="flip-rtl" /></button>
            </div>
        </div>
    </template>
</section>
@endif
