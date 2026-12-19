<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] #[Title('Bookings')] class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: 'upcoming')]
    public string $when = 'upcoming';

    #[Url(except: '')]
    public string $date = '';

    #[Url(except: null)]
    public ?int $open = null;

    public string $adminNote = '';

    public function updated($property): void
    {
        if (in_array($property, ['q', 'status', 'when', 'date'], true)) {
            $this->resetPage();
        }
        if ($property === 'date' && $this->date !== '') {
            $this->when = 'date';
        }
    }

    public function setWhen(string $when): void
    {
        $this->when = $when;
        $this->date = '';
        $this->resetPage();
    }

    public function show(int $id): void
    {
        $this->open = $id;
        $this->adminNote = (string) Appointment::find($id)?->admin_note;
    }

    public function close(): void
    {
        $this->open = null;
    }

    public function setStatus(string $status): void
    {
        Appointment::findOrFail($this->open)->update(['status' => AppointmentStatus::from($status)]);
    }

    public function saveNote(): void
    {
        $this->validate(['adminNote' => ['nullable', 'string', 'max:2000']]);
        Appointment::findOrFail($this->open)->update(['admin_note' => $this->adminNote ?: null]);
        $this->dispatch('note-saved');
    }

    public function mount(): void
    {
        if ($this->open) {
            $this->adminNote = (string) Appointment::find($this->open)?->admin_note;
        }
    }

    public function with(): array
    {
        $today = CarbonImmutable::today();

        $query = Appointment::query()
            ->with('services')
            ->when($this->q !== '', function ($q) {
                $term = trim($this->q);
                $digits = preg_replace('/\D+/', '', $term);
                $q->where(fn ($w) => $w
                    ->where('patient_name', 'like', "%{$term}%")
                    ->orWhere('reference', 'like', '%'.strtoupper($term).'%')
                    ->when(strlen($digits) >= 3, fn ($w) => $w->orWhere('phone', 'like', "%{$digits}%")));
            })
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->when === 'today', fn ($q) => $q->whereDate('preferred_date', $today))
            ->when($this->when === 'tomorrow', fn ($q) => $q->whereDate('preferred_date', $today->addDay()))
            ->when($this->when === 'week', fn ($q) => $q->whereBetween('preferred_date', [$today->toDateString(), $today->addDays(6)->toDateString()]))
            ->when($this->when === 'upcoming', fn ($q) => $q->whereDate('preferred_date', '>=', $today))
            ->when($this->when === 'past', fn ($q) => $q->whereDate('preferred_date', '<', $today))
            ->when($this->when === 'date' && $this->date !== '', fn ($q) => $q->whereDate('preferred_date', $this->date));

        $query = $this->when === 'past'
            ? $query->orderByDesc('preferred_date')->orderByDesc('id')
            : $query->orderBy('preferred_date')->orderBy('id');

        return [
            'appointments' => $query->paginate(20),
            'selected' => $this->open ? Appointment::with('services.category')->find($this->open) : null,
            'statuses' => AppointmentStatus::cases(),
            'ranges' => ['upcoming' => 'Upcoming', 'today' => 'Today', 'tomorrow' => 'Tomorrow', 'week' => 'Next 7 days', 'past' => 'Past', 'all' => 'All'],
        ];
    }
}; ?>

<div>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Bookings</h1>
        <p class="text-sm text-ink/50">{{ $appointments->total() }} {{ \Illuminate\Support\Str::plural('booking', $appointments->total()) }}</p>
    </div>

    {{-- Filters --}}
    <div class="mt-5 grid gap-3">
        <div class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0">
            @foreach ($ranges as $key => $label)
                <button type="button" wire:click="setWhen('{{ $key }}')"
                        @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-ink text-paper' => $when === $key, 'bg-white text-ink/65 ring-1 ring-ink/10 hover:text-ink' => $when !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="grid gap-2 sm:grid-cols-[1fr_auto_auto]">
            <label class="relative">
                <span class="sr-only">Search</span>
                <x-icon name="search" class="pointer-events-none absolute start-4 top-1/2 size-4 -translate-y-1/2 text-ink/40" />
                <input type="search" wire:model.live.debounce.300ms="q" placeholder="Name, phone or reference" class="field !py-2.5 ps-10 text-sm">
            </label>
            <div class="grid grid-cols-2 gap-2 sm:contents">
                <select wire:model.live="status" class="field !py-2.5 text-sm" aria-label="Status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label('en') }}</option>@endforeach
                </select>
                <input type="date" wire:model.live="date" class="field !py-2.5 text-sm" aria-label="Specific date">
            </div>
        </div>
    </div>

    {{-- List --}}
    <div class="mt-4" wire:loading.class="opacity-60" wire:target="q,status,when,date,setWhen,gotoPage,nextPage,previousPage">
        {{-- Desktop table --}}
        <div class="card hidden overflow-hidden md:block">
            <table class="w-full text-sm">
                <thead class="bg-paper/70 text-xs text-ink/50">
                    <tr>
                        <th class="px-4 py-3 text-start font-semibold">Date</th>
                        <th class="px-4 py-3 text-start font-semibold">Patient</th>
                        <th class="px-4 py-3 text-start font-semibold">Phone</th>
                        <th class="px-4 py-3 text-start font-semibold">Services</th>
                        <th class="px-4 py-3 text-start font-semibold">Status</th>
                        <th class="px-4 py-3 text-start font-semibold">Ref</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink/5">
                    @forelse ($appointments as $a)
                        <tr wire:key="row-{{ $a->id }}" wire:click="show({{ $a->id }})" class="cursor-pointer transition hover:bg-sea-50/60 {{ $open === $a->id ? 'bg-sea-50' : '' }}">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="font-semibold">{{ $a->preferred_date->format('D j M') }}</p>
                                @if ($a->preferred_date->isToday())<p class="text-xs font-semibold text-coral-600">Today</p>@endif
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $a->patient_name }}</p>
                                <p class="text-xs text-ink/50">{{ $a->ageLabel('en') }} · {{ $a->genderLabel('en') }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $a->phone }}</td>
                            <td class="max-w-64 px-4 py-3">
                                <p class="truncate">{{ $a->services->map(fn ($s) => $s->code ?: $s->tr('name', 'en'))->implode(', ') }}</p>
                                @if ($a->prescription_path)<p class="text-xs text-sea-700">📎 Prescription</p>@endif
                                @if ($a->screening)<p class="text-xs text-sea-700">🎧 Online test</p>@endif
                            </td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-bold whitespace-nowrap ring-1 {{ $a->status->badge() }}">{{ $a->status->label('en') }}</span></td>
                            <td class="px-4 py-3 font-mono text-xs text-ink/50">{{ $a->reference }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-ink/50">No bookings match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile cards --}}
        <ul class="grid gap-2 md:hidden">
            @forelse ($appointments as $a)
                <li wire:key="card-{{ $a->id }}">
                    <button type="button" wire:click="show({{ $a->id }})" class="card flex w-full items-start gap-3 p-4 text-start active:scale-[.99]">
                        <div class="grid w-12 shrink-0 place-items-center rounded-xl bg-paper py-1.5 text-center">
                            <span class="text-[10px] font-bold text-ink/45 uppercase">{{ $a->preferred_date->format('M') }}</span>
                            <span class="font-display text-xl leading-none font-semibold">{{ $a->preferred_date->format('j') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <p class="truncate font-semibold">{{ $a->patient_name }}</p>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 {{ $a->status->badge() }}">{{ $a->status->label('en') }}</span>
                            </div>
                            <p class="text-xs text-ink/55">{{ $a->ageLabel('en') }} · {{ $a->phone }}</p>
                            <p class="mt-1 truncate text-xs text-ink/70">{{ $a->services->map(fn ($s) => $s->code ?: $s->tr('name', 'en'))->implode(', ') }}</p>
                        </div>
                    </button>
                </li>
            @empty
                <li class="card p-10 text-center text-sm text-ink/50">No bookings match these filters.</li>
            @endforelse
        </ul>

        <div class="mt-4">{{ $appointments->links() }}</div>
    </div>

    {{-- Detail slide-over --}}
    @if ($selected)
        <div class="fixed inset-0 z-50" x-data @keydown.escape.window="$wire.close()" wire:key="panel-{{ $selected->id }}">
            <div class="absolute inset-0 bg-ink/40 backdrop-blur-sm" wire:click="close"></div>
            <aside class="safe-bottom absolute inset-x-0 bottom-0 max-h-[92dvh] overflow-y-auto rounded-t-[2rem] bg-paper p-5 shadow-2xl animate-pop sm:inset-y-0 sm:start-auto sm:end-0 sm:max-h-none sm:w-[28rem] sm:rounded-none sm:rounded-s-[2rem] sm:p-7"
                   role="dialog" aria-modal="true" aria-labelledby="panel-title">
                <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-mono text-xs text-ink/45">{{ $selected->reference }}</p>
                        <h2 id="panel-title" class="font-display text-2xl font-semibold">{{ $selected->patient_name }}</h2>
                        <p class="text-sm text-ink/55">{{ $selected->ageLabel('en') }} · {{ $selected->genderLabel('en') }}</p>
                    </div>
                    <button type="button" wire:click="close" class="grid size-10 shrink-0 place-items-center rounded-full bg-white ring-1 ring-ink/10" aria-label="Close"><x-icon name="x" /></button>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-2">
                    <a href="tel:{{ $selected->phoneDigits() }}" class="btn-dark !py-3"><x-icon name="phone" class="size-4" /> Call</a>
                    <a href="https://wa.me/{{ $selected->phoneDigits() }}" target="_blank" rel="noopener" class="btn-whatsapp !py-3"><x-icon name="whatsapp" class="size-4" /> WhatsApp</a>
                </div>
                <p class="mt-1.5 text-xs text-ink/45">WhatsApp needs the number in international format (e.g. 92300…). Local numbers may need editing in WhatsApp.</p>

                <dl class="card mt-4 grid gap-3 p-4 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-ink/50">Preferred date</dt><dd class="text-end font-semibold">{{ $selected->preferred_date->format('l, j M Y') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink/50">Phone</dt><dd class="font-semibold tabular-nums">{{ $selected->phone }}</dd></div>
                    @if ($selected->referring_doctor)<div class="flex justify-between gap-4"><dt class="text-ink/50">Referred by</dt><dd class="text-end font-semibold">{{ $selected->referring_doctor }}</dd></div>@endif
                    <div class="flex justify-between gap-4"><dt class="text-ink/50">Booked</dt><dd class="text-end">{{ $selected->created_at->format('j M Y, g:i a') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink/50">Site language</dt><dd>{{ $selected->locale === 'ur' ? 'Urdu' : 'English' }}</dd></div>
                </dl>

                <div class="card mt-3 p-4">
                    <p class="text-xs font-semibold text-ink/50">Services</p>
                    <ul class="mt-2 grid gap-1.5 text-sm">
                        @foreach ($selected->services as $s)
                            <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-sea-500"></span>{{ $s->tr('name', 'en') }} <span class="text-xs text-ink/40">· {{ $s->category?->tr('name', 'en') }}</span></li>
                        @endforeach
                    </ul>
                </div>

                @if ($selected->screening)
                    @php
                        $scr = $selected->screening;
                        $scrTone = match ($scr['level'] ?? '') {
                            \App\Support\HearingScreen::CLEAR => 'bg-sea-100 text-sea-800',
                            \App\Support\HearingScreen::CHECK => 'bg-amber-100 text-amber-800',
                            default => 'bg-coral-100 text-coral-600',
                        };
                    @endphp
                    <div class="card mt-3 p-4 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-xs font-semibold text-ink/50">Online hearing test</p>
                            <p class="text-xs text-ink/40">{{ \Illuminate\Support\Carbon::parse($scr['taken_at'])->format('j M Y, g:i a') }}</p>
                        </div>
                        <p class="mt-2 inline-block rounded-full px-3 py-1 text-xs font-bold {{ $scrTone }}">{{ \App\Support\HearingScreen::levelLabel($scr['level'], 'en') }}</p>
                        <table class="mt-3 w-full text-xs">
                            <thead><tr class="text-ink/45"><th class="pb-1 text-start font-semibold">Pitch</th><th class="pb-1 font-semibold">Right</th><th class="pb-1 font-semibold">Left</th></tr></thead>
                            <tbody>
                                @foreach (collect(\App\Support\HearingScreen::FREQUENCIES)->sort() as $hz)
                                    <tr class="border-t border-ink/5">
                                        <td class="py-1.5 tabular-nums">{{ number_format($hz) }} Hz</td>
                                        @foreach (['right', 'left'] as $ear)
                                            <td class="py-1.5 text-center font-semibold {{ ($scr['tones'][$ear][$hz] ?? false) ? 'text-sea-700' : 'text-coral-600' }}">{{ ($scr['tones'][$ear][$hz] ?? false) ? 'Heard' : 'Missed' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <ul class="mt-3 grid gap-1 text-xs">
                            @foreach (\App\Support\HearingScreen::QUESTIONS as $key => $question)
                                <li class="flex justify-between gap-3"><span class="text-ink/55">{{ $question }}</span><span @class(['shrink-0 font-semibold', 'text-coral-600' => ($scr['answers'][$key] ?? 0) > 0])>{{ \App\Support\HearingScreen::answerLabel($scr['answers'][$key] ?? 0, 'en') }}</span></li>
                            @endforeach
                        </ul>
                        <p class="mt-3 text-[11px] text-ink/40">Self-administered screening on the patient’s own device, uncalibrated. Not a diagnostic result.</p>
                    </div>
                @endif

                @if ($selected->notes)
                    <div class="card mt-3 p-4 text-sm"><p class="text-xs font-semibold text-ink/50">Patient’s note</p><p class="mt-1 whitespace-pre-line">{{ $selected->notes }}</p></div>
                @endif

                @if ($selected->prescription_path)
                    <a href="{{ route('admin.prescription', $selected) }}" target="_blank" class="card mt-3 flex items-center gap-3 p-4 text-sm font-semibold hover:bg-sea-50">
                        <span class="grid size-10 place-items-center rounded-xl bg-sea-100 text-sea-700"><x-icon name="file" /></span>
                        View prescription <x-icon name="external" class="ms-auto size-4 text-ink/40" />
                    </a>
                @endif

                <div class="mt-5">
                    <p class="text-xs font-semibold text-ink/50">Status</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($statuses as $s)
                            <button type="button" wire:click="setStatus('{{ $s->value }}')"
                                    @class(['rounded-full px-3.5 py-2 text-sm font-semibold ring-1 transition', $s->badge().' !ring-2' => $selected->status === $s, 'bg-white text-ink/60 ring-ink/10 hover:text-ink' => $selected->status !== $s])>
                                {{ $s->label('en') }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <form wire:submit="saveNote" class="mt-5" x-data="{ saved: false }" @note-saved.window="saved = true; setTimeout(() => saved = false, 1500)">
                    <label for="adminNote" class="text-xs font-semibold text-ink/50">Internal note (not shown to patient)</label>
                    <textarea id="adminNote" rows="3" wire:model="adminNote" class="field mt-2 resize-none text-sm" placeholder="e.g. Called, confirmed for 11:30"></textarea>
                    <div class="mt-2 flex items-center justify-end gap-3">
                        <span x-show="saved" x-cloak class="text-sm font-semibold text-sea-700">Saved ✓</span>
                        <button type="submit" class="btn-dark !py-2.5">Save note</button>
                    </div>
                </form>
            </aside>
        </div>
    @endif
</div>
