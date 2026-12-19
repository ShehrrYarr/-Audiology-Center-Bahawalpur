<?php

use App\Models\ServiceCategory;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Services')] class extends Component
{
    #[Url(except: '')]
    public string $category = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function setCategory(string $slug): void
    {
        $this->category = $this->category === $slug ? '' : $slug;
    }

    public function with(): array
    {
        $all = ServiceCategory::query()->with('activeServices')->orderBy('sort')->get();
        $term = Str::lower(trim($this->search));

        $filtered = $all
            ->when($this->category !== '', fn ($c) => $c->where('slug', $this->category))
            ->map(function ($cat) use ($term) {
                $services = $term === ''
                    ? $cat->activeServices
                    : $cat->activeServices->filter(fn ($s) => Str::contains(
                        Str::lower(implode(' ', [...array_values($s->name), ...array_values($s->summary ?? []), $s->code])),
                        $term,
                    ));

                return ['category' => $cat, 'services' => $services->values()];
            })
            ->filter(fn ($row) => $row['services']->isNotEmpty())
            ->values();

        return ['categories' => $all, 'groups' => $filtered];
    }
}; ?>

<div x-data="{
        picked: [],
        toggle(slug) { this.picked.includes(slug) ? this.picked = this.picked.filter(s => s !== slug) : this.picked.push(slug) },
        has(slug) { return this.picked.includes(slug) },
        bookUrl() { return '{{ route('book') }}' + (this.picked.length ? '?tests=' + this.picked.join(',') : '') },
     }">
    <section class="container-x pt-8 pb-6 sm:pt-14">
        <p class="eyebrow animate-pop">{{ __('Our services') }}</p>
        <h1 class="font-display mt-4 max-w-3xl text-4xl leading-tight font-semibold tracking-tight text-balance animate-pop sm:text-6xl" style="animation-delay:.08s">
            {{ __('Find the right test — then book it in one go.') }}
        </h1>
        <p class="mt-4 max-w-xl text-ink/65 animate-pop" style="animation-delay:.16s">{{ __('Tap the services you need. You can choose more than one and book them together.') }}</p>
    </section>

    {{-- Filters (sticky under header) --}}
    <div class="sticky top-16 z-20 border-b border-ink/5 bg-paper/90 backdrop-blur-xl sm:top-20">
        <div class="container-x flex flex-col gap-3 py-3 sm:flex-row sm:items-center">
            <label class="relative block sm:w-72">
                <span class="sr-only">{{ __('Search services') }}</span>
                <x-icon name="search" class="pointer-events-none absolute start-4 top-1/2 size-4 -translate-y-1/2 text-ink/40" />
                <input type="search" wire:model.live.debounce.250ms="search" placeholder="{{ __('Search e.g. PTA, tinnitus…') }}"
                       class="field !rounded-full !py-2.5 ps-10 text-sm">
            </label>
            <div class="no-scrollbar -mx-5 flex gap-2 overflow-x-auto px-5 sm:mx-0 sm:px-0">
                <button type="button" wire:click="$set('category', '')"
                        @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink text-paper' => $category === '', 'bg-white text-ink/70 ring-1 ring-ink/10 hover:text-ink' => $category !== ''])>
                    {{ __('All') }}
                </button>
                @foreach ($categories as $cat)
                    <button type="button" wire:click="setCategory('{{ $cat->slug }}')"
                            @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink text-paper' => $category === $cat->slug, 'bg-white text-ink/70 ring-1 ring-ink/10 hover:text-ink' => $category !== $cat->slug])>
                        {{ $cat->tr('name') }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="container-x pt-8 pb-32" wire:loading.class="opacity-60" wire:target="search,setCategory,category">
        <a href="{{ route('hearing-test') }}" wire:navigate
           class="card group mb-10 flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:ring-sea-500 sm:p-6">
            <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-sea-600 text-white"><x-icon name="ear" class="size-7" /></span>
            <span class="min-w-0 flex-1">
                <span class="block font-semibold">{{ __('Free online hearing test') }}</span>
                <span class="mt-0.5 block text-sm text-ink/60">{{ __('Not sure which test you need? Check your hearing at home in about 3 minutes.') }}</span>
            </span>
            <x-icon name="arrow-right" class="size-5 shrink-0 text-ink/30 transition group-hover:text-sea-600 flip-rtl" />
        </a>
        @forelse ($groups as $g => $group)
            <section class="mb-14" wire:key="cat-{{ $group['category']->id }}">
                <div class="mb-5 flex items-center gap-4">
                    <x-category-art :icon="$group['category']->icon" :tone="$group['category']->tone" class="size-14 shrink-0 !rounded-2xl" />
                    <div>
                        <h2 class="font-display text-2xl font-semibold tracking-tight sm:text-3xl">{{ $group['category']->tr('name') }}</h2>
                        <p class="text-sm text-ink/55">{{ $group['category']->tr('tagline') }}</p>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($group['services'] as $i => $service)
                        <button type="button" wire:key="svc-{{ $service->id }}"
                                @click="toggle('{{ $service->slug }}')"
                                :aria-pressed="has('{{ $service->slug }}')"
                                x-data x-intersect.once="$el.classList.add('is-visible')" style="--d: {{ min($i, 6) * 60 }}ms"
                                class="reveal card group relative flex flex-col p-5 text-start transition-all duration-300 hover:-translate-y-0.5"
                                :class="has('{{ $service->slug }}') ? '!ring-2 !ring-sea-600 !bg-sea-50' : ''">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    @if ($service->code)
                                        <span class="latin mb-2 inline-block rounded-full bg-coral-100 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-coral-600">{{ $service->code }}</span>
                                    @endif
                                    <h3 class="text-base leading-snug font-semibold">{{ $service->tr('name') }}</h3>
                                </div>
                                <span class="grid size-8 shrink-0 place-items-center rounded-full ring-1 transition-all duration-300"
                                      :class="has('{{ $service->slug }}') ? 'bg-sea-600 ring-sea-600 text-white scale-110' : 'bg-white ring-ink/15 text-ink/40 group-hover:ring-sea-500 group-hover:text-sea-600'">
                                    <x-icon name="check" class="size-4" stroke="2.6" x-show="has('{{ $service->slug }}')" />
                                    <x-icon name="plus" class="size-4" stroke="2.2" x-show="!has('{{ $service->slug }}')" />
                                </span>
                            </div>
                            <p class="mt-2 text-sm leading-relaxed text-ink/60">{{ $service->tr('summary') }}</p>
                        </button>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="card mx-auto max-w-md p-10 text-center">
                <x-icon name="search" class="mx-auto size-8 text-ink/30" />
                <p class="mt-3 font-semibold">{{ __('No services match your search.') }}</p>
                <button type="button" wire:click="$set('search', '')" class="btn-ghost mt-4">{{ __('Clear search') }}</button>
            </div>
        @endforelse
    </div>

    {{-- Selection tray --}}
    <div x-show="picked.length" x-cloak
         x-transition:enter="transition duration-500 ease-[cubic-bezier(.22,1,.36,1)]" x-transition:enter-start="translate-y-[150%]"
         x-transition:leave="transition duration-300" x-transition:leave-end="translate-y-[150%]"
         class="safe-bottom fixed inset-x-0 bottom-0 z-40 px-4 pt-3">
        <div class="mx-auto flex max-w-xl items-center gap-3 rounded-full bg-ink p-1.5 ps-5 text-paper shadow-2xl shadow-ink/40">
            <p class="flex-1 text-sm font-semibold">
                <span x-text="picked.length" class="latin inline-grid size-6 place-items-center rounded-full bg-coral-500 text-xs font-bold"></span>
                <span x-text="picked.length === 1 ? @js(__('service selected')) : @js(__('services selected'))"></span>
            </p>
            <button type="button" @click="picked = []" class="hidden rounded-full px-3 py-2 text-xs font-semibold text-paper/60 hover:text-paper sm:block">{{ __('Clear') }}</button>
            <a :href="bookUrl()" wire:navigate class="btn-primary !py-3">{{ __('Continue') }} <x-icon name="arrow-right" class="size-4 flip-rtl" /></a>
        </div>
    </div>
</div>
