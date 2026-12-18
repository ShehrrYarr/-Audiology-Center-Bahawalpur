<?php

use App\Models\Appointment;
use App\Models\DateOverride;
use App\Services\BookingCalendar;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.admin')] #[Title('Schedule')] class extends Component
{
    /** @var array<int, string> ISO weekdays as strings for checkbox binding */
    public array $workingDays = [];
    public int $dailyCap = 0;
    public int $windowDays = 30;
    public bool $allowSameDay = true;

    public string $month = '';

    // Exception form
    public string $exDate = '';
    public string $exType = 'closed';
    public ?int $exLimit = null;
    public string $exNote = '';

    public function mount(): void
    {
        $this->workingDays = array_map('strval', (array) Settings::get('working_days'));
        $this->dailyCap = (int) Settings::get('daily_cap');
        $this->windowDays = (int) Settings::get('booking_window_days');
        $this->allowSameDay = (bool) Settings::get('allow_same_day');
        $this->month = now()->format('Y-m');
    }

    public function saveRules(): void
    {
        $this->validate([
            'workingDays' => ['array'],
            'workingDays.*' => [Rule::in(['1', '2', '3', '4', '5', '6', '7'])],
            'dailyCap' => ['required', 'integer', 'min:0', 'max:500'],
            'windowDays' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        Settings::set([
            'working_days' => array_map('intval', array_values($this->workingDays)),
            'daily_cap' => $this->dailyCap,
            'booking_window_days' => $this->windowDays,
            'allow_same_day' => $this->allowSameDay,
        ]);

        $this->dispatch('rules-saved');
    }

    public function pick(string $date): void
    {
        $this->exDate = $date;
        $existing = DateOverride::whereDate('date', $date)->first();
        $this->exType = $existing && ! $existing->is_closed ? 'limit' : 'closed';
        $this->exLimit = $existing?->max_bookings;
        $this->exNote = (string) $existing?->note;
        $this->resetErrorBag();
    }

    public function saveException(): void
    {
        $this->validate([
            'exDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'exType' => ['required', Rule::in(['closed', 'limit', 'open'])],
            'exLimit' => [Rule::requiredIf($this->exType === 'limit'), 'nullable', 'integer', 'min:1', 'max:500'],
            'exNote' => ['nullable', 'string', 'max:120'],
        ], [], ['exDate' => 'date', 'exLimit' => 'limit', 'exNote' => 'note']);

        DateOverride::updateOrCreate(
            ['date' => $this->exDate],
            [
                'is_closed' => $this->exType === 'closed',
                // "open" = open on a normally closed weekday, with the usual limit
                'max_bookings' => $this->exType === 'limit' ? $this->exLimit : null,
                'note' => $this->exNote ?: null,
            ],
        );

        $this->reset('exDate', 'exLimit', 'exNote');
        $this->exType = 'closed';
    }

    public function removeException(int $id): void
    {
        DateOverride::whereKey($id)->delete();
    }

    public function shiftMonth(int $by): void
    {
        $this->month = CarbonImmutable::createFromFormat('!Y-m', $this->month)->addMonths($by)->format('Y-m');
    }

    public function with(): array
    {
        $calendar = app(BookingCalendar::class);
        $start = CarbonImmutable::createFromFormat('!Y-m', $this->month);

        return [
            'weekdayNames' => [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'],
            'monthStart' => $start,
            'grid' => $calendar->monthGrid($start->year, $start->month),
            'days' => $calendar->range($start->startOfMonth(), $start->endOfMonth()),
            'exceptions' => DateOverride::whereDate('date', '>=', today())->orderBy('date')->get(),
            'exBooked' => $this->exDate ? Appointment::counting()->whereDate('preferred_date', $this->exDate)->count() : 0,
            'exIsWorkingDay' => $this->exDate ? in_array(CarbonImmutable::parse($this->exDate)->dayOfWeekIso, array_map('intval', $this->workingDays), true) : true,
        ];
    }
}; ?>

<div>
    <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Schedule</h1>
    <p class="mt-1 text-sm text-ink/55">Control which days customers can pick and how many bookings each day takes.</p>

    <div class="mt-6 grid gap-4 xl:grid-cols-[1fr_1.15fr]">
        <div class="grid content-start gap-4">
            {{-- Weekly rules --}}
            <form wire:submit="saveRules" class="card p-5" x-data="{ saved: false }" @rules-saved.window="saved = true; setTimeout(() => saved = false, 1800)">
                <h2 class="font-semibold">Weekly rules</h2>

                <p class="mt-4 text-sm font-semibold text-ink/70">Open days</p>
                <div class="mt-2 grid grid-cols-7 gap-1.5">
                    @foreach ($weekdayNames as $n => $name)
                        <label class="cursor-pointer rounded-xl bg-white py-2.5 text-center text-xs font-bold text-ink/50 ring-1 ring-ink/10 transition select-none has-[:checked]:bg-sea-700 has-[:checked]:text-white has-[:checked]:ring-sea-700">
                            <input type="checkbox" value="{{ $n }}" wire:model="workingDays" class="sr-only">{{ $name }}
                        </label>
                    @endforeach
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="dailyCap" class="field-label">Bookings per day</label>
                        <input id="dailyCap" type="number" min="0" wire:model="dailyCap" class="field">
                        <p class="mt-1 text-xs text-ink/45">0 = no limit</p>
                        @error('dailyCap') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="windowDays" class="field-label">Book up to (days ahead)</label>
                        <input id="windowDays" type="number" min="1" wire:model="windowDays" class="field">
                        @error('windowDays') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <label class="mt-4 flex items-center justify-between gap-3 rounded-2xl bg-paper p-3.5 text-sm font-semibold">
                    Allow same-day bookings
                    <span class="relative inline-flex">
                        <input type="checkbox" wire:model="allowSameDay" class="peer sr-only">
                        <span class="h-7 w-12 rounded-full bg-ink/15 transition peer-checked:bg-sea-600"></span>
                        <span class="absolute start-1 top-1 size-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
                    </span>
                </label>

                <div class="mt-5 flex items-center justify-end gap-3">
                    <span x-show="saved" x-cloak class="text-sm font-semibold text-sea-700">Saved ✓</span>
                    <button class="btn-dark !py-2.5" wire:loading.attr="disabled" wire:target="saveRules">Save rules</button>
                </div>
            </form>

            {{-- Exceptions --}}
            <div class="card p-5">
                <h2 class="font-semibold">Holidays & special days</h2>
                <p class="mt-1 text-xs text-ink/50">Tap a day in the calendar, or pick a date below.</p>

                <form wire:submit="saveException" class="mt-4 grid gap-3">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="exDate" class="field-label">Date</label>
                            <input id="exDate" type="date" min="{{ today()->toDateString() }}" wire:model.live="exDate" class="field">
                            @error('exDate') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="exType" class="field-label">This day is</label>
                            <select id="exType" wire:model.live="exType" class="field">
                                <option value="closed">Closed</option>
                                <option value="limit">Open with a different limit</option>
                                <option value="open">Open (normally closed weekday)</option>
                            </select>
                        </div>
                    </div>
                    @if ($exType === 'limit')
                        <div>
                            <label for="exLimit" class="field-label">Bookings that day</label>
                            <input id="exLimit" type="number" min="1" wire:model="exLimit" class="field">
                            @error('exLimit') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label for="exNote" class="field-label">Note <span class="font-normal text-ink/40">(optional, e.g. “Eid holiday”)</span></label>
                        <input id="exNote" type="text" wire:model="exNote" class="field">
                    </div>
                    @if ($exDate && $exType === 'closed' && $exBooked > 0)
                        <p class="rounded-2xl bg-amber-50 p-3 text-sm text-amber-800">⚠ {{ $exBooked }} {{ \Illuminate\Support\Str::plural('booking', $exBooked) }} already on this day. Closing it won’t cancel them — call those patients to rebook.</p>
                    @endif
                    @if ($exDate && $exType === 'open' && $exIsWorkingDay)
                        <p class="rounded-2xl bg-sky-50 p-3 text-sm text-sky-800">This weekday is already open — use this only for normally closed days.</p>
                    @endif
                    <button class="btn-primary justify-self-end !py-2.5">Save day</button>
                </form>

                <ul class="mt-5 divide-y divide-ink/5">
                    @forelse ($exceptions as $ex)
                        <li class="flex items-center gap-3 py-2.5" wire:key="ex-{{ $ex->id }}">
                            <span @class(['grid size-9 shrink-0 place-items-center rounded-xl', 'bg-rose-100 text-rose-600' => $ex->is_closed, 'bg-sea-100 text-sea-700' => ! $ex->is_closed])>
                                <x-icon :name="$ex->is_closed ? 'ban' : 'calendar-check'" class="size-4" />
                            </span>
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="font-semibold">{{ $ex->date->format('D j M Y') }}</p>
                                <p class="truncate text-xs text-ink/55">{{ $ex->is_closed ? 'Closed' : ($ex->max_bookings ? 'Limit '.$ex->max_bookings : 'Open') }}{{ $ex->note ? ' · '.$ex->note : '' }}</p>
                            </div>
                            <button type="button" wire:click="pick('{{ $ex->date->toDateString() }}')" class="rounded-full px-3 py-1.5 text-xs font-semibold text-ink/60 ring-1 ring-ink/10 hover:text-ink">Edit</button>
                            <button type="button" wire:click="removeException({{ $ex->id }})" wire:confirm="Remove this special day?" class="grid size-8 place-items-center rounded-full text-ink/40 hover:bg-rose-50 hover:text-rose-600" aria-label="Remove"><x-icon name="trash" class="size-4" /></button>
                        </li>
                    @empty
                        <li class="py-4 text-center text-sm text-ink/45">No upcoming holidays or special days.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Month overview --}}
        <div class="card content-start p-5 xl:sticky xl:top-8 xl:self-start">
            <div class="flex items-center justify-between">
                <button type="button" wire:click="shiftMonth(-1)" class="grid size-9 place-items-center rounded-full ring-1 ring-ink/10 hover:bg-paper" aria-label="Previous month"><x-icon name="chevron-left" /></button>
                <h2 class="font-display text-xl font-semibold">{{ $monthStart->format('F Y') }}</h2>
                <button type="button" wire:click="shiftMonth(1)" class="grid size-9 place-items-center rounded-full ring-1 ring-ink/10 hover:bg-paper" aria-label="Next month"><x-icon name="chevron-right" /></button>
            </div>
            <div class="mt-4 grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold text-ink/40">
                @foreach ($weekdayNames as $wd)<div>{{ $wd }}</div>@endforeach
            </div>
            <div class="mt-1.5 grid grid-cols-7 gap-1.5">
                @foreach ($grid as $week)
                    @foreach ($week as $day)
                        @if (! $day)
                            <div></div>
                        @else
                            @php
                                $info = $days[$day->toDateString()];
                                $isPast = $day->lt(today());
                                $pct = $info['capacity'] ? min(100, $info['booked'] / $info['capacity'] * 100) : 0;
                            @endphp
                            <button type="button" @if (! $isPast) wire:click="pick('{{ $day->toDateString() }}')" @endif @disabled($isPast)
                                    title="{{ $info['note'] }}"
                                    @class([
                                        'relative flex aspect-square flex-col items-center justify-center overflow-hidden rounded-xl text-sm font-semibold transition',
                                        'text-ink/25' => $isPast,
                                        'bg-[repeating-linear-gradient(135deg,transparent_0_4px,rgba(225,29,72,.08)_4px_6px)] text-rose-500 ring-1 ring-rose-200' => ! $isPast && $info['status'] === 'closed',
                                        'bg-coral-500 text-white' => ! $isPast && $info['status'] === 'full',
                                        'bg-sea-50 text-sea-900 hover:ring-2 hover:ring-sea-400' => ! $isPast && in_array($info['status'], ['available', 'out_of_range']),
                                        'ring-2 ring-ink' => $exDate === $day->toDateString(),
                                    ])>
                                <span>{{ $day->day }}</span>
                                @if (! $isPast && $info['status'] !== 'closed' && $info['booked'] > 0)
                                    <span class="text-[10px] leading-none font-bold opacity-70">{{ $info['booked'] }}{{ $info['capacity'] ? '/'.$info['capacity'] : '' }}</span>
                                @endif
                                @if (! $isPast && $info['capacity'] && $info['status'] === 'available')
                                    <span class="absolute inset-x-0 bottom-0 h-1 bg-sea-100"><span class="block h-full bg-sea-500" style="width: {{ $pct }}%"></span></span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-xs text-ink/55">
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-sea-50 ring-1 ring-sea-200"></span>Open (booked/limit)</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-coral-500"></span>Full</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded ring-1 ring-rose-200 bg-rose-50"></span>Closed</span>
            </div>
        </div>
    </div>
</div>
