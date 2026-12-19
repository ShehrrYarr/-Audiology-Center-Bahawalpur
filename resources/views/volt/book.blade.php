<?php

use App\Actions\CreateAppointment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\BookingCalendar;
use App\Support\HearingScreen;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] #[Title('Book an appointment')] class extends Component
{
    use WithFileUploads;

    public const STEPS = 4;

    /** Pre-selected services from links, e.g. /book?tests=tympanometry,speech-audiometry */
    #[Url(except: '')]
    public string $tests = '';

    public int $step = 1;

    /** @var array<int, string> */
    public array $selected = [];

    public ?string $date = null;

    public string $month = '';

    public string $patient_name = '';
    public string $phone = '';
    public ?string $age = null;
    public string $age_unit = 'years';
    public string $gender = '';
    public string $referring_doctor = '';
    public string $notes = '';
    public $prescription = null;

    /** Whether the online hearing test result in the session goes with this booking. */
    public bool $withScreening = false;

        /** Honeypot: real people never see or fill this. */
    public string $website = '';

    public function mount(): void
    {
        if ($this->tests !== '') {
            $slugs = array_filter(explode(',', $this->tests));
            $this->selected = Service::active()->whereIn('slug', $slugs)->pluck('id')->map(fn ($id) => (string) $id)->all();
        }

        $this->month = app(BookingCalendar::class)->firstBookableDate()->format('Y-m');
        $this->withScreening = HearingScreen::isFresh(session('hearing_screen'));
    }

    public function removeScreening(): void
    {
        session()->forget('hearing_screen');
        $this->withScreening = false;
    }

    // ── Navigation ────────────────────────────────────────────

    public function next(): void
    {
        $this->validateStep($this->step);
        $this->step = min(self::STEPS, $this->step + 1);
        $this->dispatch('step-changed');
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
        $this->dispatch('step-changed');
    }

    public function goTo(int $step): void
    {
        if ($step < $this->step) {
            $this->step = max(1, $step);
            $this->dispatch('step-changed');
        }
    }

    public function shiftMonth(int $by): void
    {
        $calendar = app(BookingCalendar::class);
        $target = CarbonImmutable::createFromFormat('!Y-m', $this->month)->addMonths($by);

        $min = $calendar->firstBookableDate()->startOfMonth();
        $max = $calendar->lastBookableDate()->startOfMonth();

        if ($target->betweenIncluded($min, $max)) {
            $this->month = $target->format('Y-m');
        }
    }

    public function removePrescription(): void
    {
        $this->prescription = null;
    }

    // ── Validation ────────────────────────────────────────────

    protected function rulesFor(int $step): array
    {
        return match ($step) {
            1 => [
                'selected' => ['required', 'array', 'min:1', 'max:15'],
                'selected.*' => ['integer', Rule::exists('services', 'id')->where('is_active', true)],
            ],
            2 => [
                'date' => ['required', 'date_format:Y-m-d', function ($attr, $value, $fail) {
                    if (! app(BookingCalendar::class)->isBookable(CarbonImmutable::parse($value))) {
                        $fail(__('Sorry, this date is no longer available. Please choose another day.'));
                    }
                }],
            ],
            3 => [
                'patient_name' => ['required', 'string', 'min:2', 'max:120'],
                'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9\s\-()]{6,19}$/'],
                'age' => ['required', 'integer', 'min:0', $this->age_unit === 'months' ? 'max:36' : 'max:120'],
                'age_unit' => ['required', Rule::in(['years', 'months'])],
                'gender' => ['required', Rule::in(['male', 'female', 'other'])],
                'referring_doctor' => ['nullable', 'string', 'max:120'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'prescription' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:8192'],
            ],
            default => [],
        };
    }

    protected function validateStep(int $step): void
    {
        $this->validate($this->rulesFor($step), [
            'selected.required' => __('Please choose at least one service.'),
            'selected.min' => __('Please choose at least one service.'),
            'date.required' => __('Please pick a day for your visit.'),
            'phone.regex' => __('Please enter a valid phone number.'),
        ], [
            'patient_name' => __('patient name'),
            'phone' => __('phone number'),
            'age' => __('age'),
            'gender' => __('gender'),
            'referring_doctor' => __('referring doctor'),
            'notes' => __('notes'),
            'prescription' => __('prescription'),
        ]);
    }

    public function updatedPrescription(): void
    {
        $this->validateOnly('prescription', $this->rulesFor(3));
    }

    public function updatedAgeUnit(): void
    {
        $this->resetErrorBag('age');
    }

    // ── Submit ────────────────────────────────────────────────

    public function submit()
    {
        $create = app(CreateAppointment::class);

        if ($this->website !== '') {
            return $this->redirectRoute('home', navigate: true);
        }

        foreach ([1, 2, 3] as $step) {
            try {
                $this->validateStep($step);
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->step = $step;
                throw $e;
            }
        }

        $key = 'book:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('submit', __('Too many bookings from this device. Please try again in a few minutes or call us.'));

            return;
        }
        RateLimiter::hit($key, 600);

        try {
            $appointment = $create->handle([
                'patient_name' => $this->patient_name,
                'phone' => $this->phone,
                'age' => (int) $this->age,
                'age_unit' => $this->age_unit,
                'gender' => $this->gender,
                'referring_doctor' => $this->referring_doctor,
                'notes' => $this->notes,
                'preferred_date' => $this->date,
                'screening' => $this->withScreening && HearingScreen::isFresh(session('hearing_screen')) ? session('hearing_screen') : null,
            ], array_map('intval', $this->selected), $this->prescription);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->step = 2;
            $this->date = null;
            throw $e;
        }

        session()->push('booked_references', $appointment->reference);
        session()->forget('hearing_screen');

        return $this->redirectRoute('booking.confirmed', ['reference' => $appointment->reference], navigate: true);
    }

    // ── View data ─────────────────────────────────────────────

    public function with(): array
    {
        $calendar = app(BookingCalendar::class);
        $monthStart = CarbonImmutable::createFromFormat('!Y-m', $this->month);
        $days = $calendar->range($monthStart->startOfMonth(), $monthStart->endOfMonth());

        $selectedServices = Service::query()->whereIn('id', $this->selected)->orderBy('service_category_id')->orderBy('sort')->get();

        return [
            'categories' => $this->step === 1
                ? ServiceCategory::query()->with('activeServices')->orderBy('sort')->get()
                : collect(),
            'selectedServices' => $selectedServices,
            'monthStart' => $monthStart,
            'grid' => $calendar->monthGrid($monthStart->year, $monthStart->month),
            'days' => $days,
            'canPrev' => $monthStart->gt($calendar->firstBookableDate()->startOfMonth()),
            'canNext' => $monthStart->lt($calendar->lastBookableDate()->startOfMonth()),
            'weekdays' => collect(range(0, 6))->map(fn ($i) => CarbonImmutable::now()->startOfWeek()->addDays($i)->isoFormat('dd')),
            'stepLabels' => [1 => __('Services'), 2 => __('Date'), 3 => __('Details'), 4 => __('Confirm')],
        ];
    }
}; ?>

<div class="mx-auto max-w-3xl px-4 pt-4 pb-40 sm:px-8 sm:pt-10"
     x-data
     x-on:step-changed.window="window.scrollTo({ top: 0, behavior: 'smooth' })">

    {{-- Heading + progress --}}
    <div class="mb-6 sm:mb-8">
        <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-5xl">{{ __('Book an appointment') }}</h1>
        <p class="mt-1.5 text-sm text-ink/60 sm:text-base">{{ __('No account or payment needed. We’ll call you to confirm the time.') }}</p>
        @if ($withScreening)
            <div class="mt-4 flex items-start gap-3 rounded-2xl bg-sea-100/70 px-4 py-3 text-sm text-sea-800">
                <x-icon name="ear" class="mt-0.5 size-5 shrink-0" />
                <p class="flex-1">{{ __('Your online hearing test result will be sent with this booking, and we’ve ticked the tests we suggest. You can change them.') }}</p>
                <button type="button" wire:click="removeScreening" class="shrink-0 font-semibold underline underline-offset-2">{{ __('Don’t send it') }}</button>
            </div>
        @endif

        <ol class="mt-6 grid grid-cols-4 gap-2" aria-label="{{ __('Progress') }}">
            @foreach ($stepLabels as $n => $label)
                <li>
                    <button type="button" wire:click="goTo({{ $n }})" @disabled($n >= $step) class="group w-full text-start disabled:cursor-default" @if ($n === $step) aria-current="step" @endif>
                        <span class="block h-1.5 overflow-hidden rounded-full bg-ink/10">
                            <span class="block h-full rounded-full bg-sea-600 transition-all duration-700 ease-[cubic-bezier(.22,1,.36,1)]" style="width: {{ $n < $step ? 100 : ($n === $step ? 50 : 0) }}%"></span>
                        </span>
                        <span @class(['mt-2 block truncate text-xs font-semibold sm:text-sm', 'text-ink' => $n === $step, 'text-sea-700 group-hover:underline' => $n < $step, 'text-ink/40' => $n > $step])>
                            <span class="latin">{{ $n }}.</span> {{ $label }}
                        </span>
                    </button>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- ── Step 1: services ── --}}
    @if ($step === 1)
        <div wire:key="step-1" class="animate-pop" x-data="{ q: '' }">
            <label class="relative mb-4 block">
                <span class="sr-only">{{ __('Search services') }}</span>
                <x-icon name="search" class="pointer-events-none absolute start-4 top-1/2 size-4 -translate-y-1/2 text-ink/40" />
                <input type="search" x-model="q" placeholder="{{ __('Search e.g. PTA, tinnitus…') }}" class="field ps-10">
            </label>

            @error('selected') <p class="field-error mb-3 rounded-2xl bg-coral-50 px-4 py-3">{{ $message }}</p> @enderror

            <div class="grid gap-3">
                @foreach ($categories as $ci => $cat)
                    <section x-data="{ open: {{ $ci === 0 || collect($selected)->intersect($cat->activeServices->pluck('id')->map(fn ($id) => (string) $id))->isNotEmpty() ? 'true' : 'false' }} }"
                             x-effect="if (q.length) open = true"
                             class="card overflow-hidden" wire:key="bcat-{{ $cat->id }}">
                        <button type="button" @click="open = !open" class="flex w-full items-center gap-3 p-4 text-start" :aria-expanded="open">
                            <x-category-art :icon="$cat->icon" :tone="$cat->tone" class="size-11 shrink-0 !rounded-xl" />
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold">{{ $cat->tr('name') }}</span>
                                <span class="block truncate text-xs text-ink/50">{{ $cat->tr('tagline') }}</span>
                            </span>
                            <x-icon name="chevron-down" class="size-5 text-ink/40 transition-transform duration-300" ::class="open && 'rotate-180'" />
                        </button>
                        <div x-show="open" x-collapse>
                            <ul class="grid gap-1 px-2 pb-2">
                                @foreach ($cat->activeServices as $service)
                                    @php $haystack = mb_strtolower(implode(' ', [...array_values($service->name), $service->code])); @endphp
                                    <li x-show="!q || @js($haystack).includes(q.toLowerCase())" wire:key="bsvc-{{ $service->id }}">
                                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl p-3 transition hover:bg-paper has-[:checked]:bg-sea-50">
                                            <input type="checkbox" value="{{ $service->id }}" wire:model="selected" class="peer sr-only">
                                            <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-lg text-transparent ring-2 ring-ink/15 transition peer-checked:bg-sea-600 peer-checked:text-white peer-checked:ring-sea-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-sea-500">
                                                <x-icon name="check" class="size-4" stroke="3" />
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block text-[15px] leading-snug font-semibold">{{ $service->tr('name') }}</span>
                                                <span class="mt-0.5 block text-xs leading-relaxed text-ink/55">{{ $service->tr('summary') }}</span>
                                            </span>
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ── Step 2: date ── --}}
    @if ($step === 2)
        <div wire:key="step-2" class="animate-pop">
            <div class="card p-4 sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <button type="button" wire:click="shiftMonth(-1)" @disabled(! $canPrev) class="grid size-10 place-items-center rounded-full ring-1 ring-ink/10 transition hover:bg-paper disabled:opacity-30" aria-label="{{ __('Previous month') }}">
                        <x-icon name="chevron-left" class="flip-rtl" />
                    </button>
                    <h2 class="font-display text-xl font-semibold" wire:loading.class="opacity-50" wire:target="shiftMonth">{{ $monthStart->translatedFormat('F Y') }}</h2>
                    <button type="button" wire:click="shiftMonth(1)" @disabled(! $canNext) class="grid size-10 place-items-center rounded-full ring-1 ring-ink/10 transition hover:bg-paper disabled:opacity-30" aria-label="{{ __('Next month') }}">
                        <x-icon name="chevron-right" class="flip-rtl" />
                    </button>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold tracking-wide text-ink/45 uppercase sm:gap-2">
                    @foreach ($weekdays as $wd)<div class="py-1">{{ $wd }}</div>@endforeach
                </div>

                <div class="mt-1 grid grid-cols-7 gap-1 sm:gap-2" role="radiogroup" aria-label="{{ __('Choose a day') }}">
                    @foreach ($grid as $week)
                        @foreach ($week as $day)
                            @if ($day === null)
                                <div></div>
                            @else
                                @php
                                    $info = $days[$day->toDateString()];
                                    $open = $info['status'] === \App\Services\BookingCalendar::AVAILABLE;
                                    $left = $info['capacity'] !== null ? max(0, $info['capacity'] - $info['booked']) : null;
                                @endphp
                                <label wire:key="d-{{ $day->toDateString() }}"
                                       @class([
                                           'relative flex aspect-square flex-col items-center justify-center rounded-2xl text-sm font-semibold transition select-none',
                                           'cursor-pointer bg-sea-50 text-sea-900 hover:bg-sea-100 has-[:checked]:bg-sea-700 has-[:checked]:text-white has-[:checked]:shadow-lg has-[:checked]:shadow-sea-700/30 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-sea-500' => $open,
                                           'cursor-not-allowed text-ink/25' => ! $open,
                                           'line-through decoration-coral-400/60' => $info['status'] === 'full',
                                       ])
                                       title="{{ match ($info['status']) { 'closed' => $info['note'] ?: __('Closed'), 'full' => __('Fully booked'), default => '' } }}">
                                    <input type="radio" name="date" value="{{ $day->toDateString() }}" wire:model.live="date" class="sr-only" @disabled(! $open)>
                                    <span class="latin">{{ $day->day }}</span>
                                    @if ($open && $left !== null && $left <= 3)
                                        <span class="absolute bottom-1 size-1.5 rounded-full bg-coral-500" aria-hidden="true"></span>
                                    @endif
                                    @if ($day->isToday())
                                        <span class="absolute top-1 text-[9px] leading-none font-bold text-coral-500 uppercase">{{ __('Today') }}</span>
                                    @endif
                                </label>
                            @endif
                        @endforeach
                    @endforeach
                </div>

                <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-xs text-ink/55">
                    <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-sea-50 ring-1 ring-sea-200"></span>{{ __('Open') }}</span>
                    <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-sea-700"></span>{{ __('Selected') }}</span>
                    <span class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-coral-500"></span>{{ __('Few places left') }}</span>
                    <span class="flex items-center gap-1.5"><span class="text-ink/30 line-through">12</span>{{ __('Closed or full') }}</span>
                </div>
            </div>

            @error('date') <p class="field-error mt-3 rounded-2xl bg-coral-50 px-4 py-3">{{ $message }}</p> @enderror

            @if ($date)
                <div class="mt-4 flex items-center gap-3 rounded-2xl bg-sea-700 p-4 text-paper animate-pop" wire:key="picked-{{ $date }}">
                    <x-icon name="calendar-check" class="size-6 text-sea-200" />
                    <div>
                        <p class="text-xs text-paper/70">{{ __('Your visit') }}</p>
                        <p class="font-semibold">{{ \Carbon\CarbonImmutable::parse($date)->translatedFormat('l, j F Y') }}</p>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- ── Step 3: details ── --}}
    @if ($step === 3)
        <div wire:key="step-3" class="card animate-pop grid gap-5 p-5 sm:p-7">
            <div>
                <label for="patient_name" class="field-label">{{ __('Patient’s full name') }}</label>
                <input id="patient_name" type="text" wire:model="patient_name" autocomplete="name" class="field" placeholder="{{ __('e.g. Ayesha Khan') }}">
                @error('patient_name') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="field-label">{{ __('Phone / WhatsApp number') }}</label>
                <input id="phone" type="tel" inputmode="tel" wire:model="phone" autocomplete="tel" dir="ltr" class="field latin rtl:text-end" placeholder="0300 1234567">
                <p class="mt-1.5 text-xs text-ink/50">{{ __('We’ll call this number to confirm your time.') }}</p>
                @error('phone') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="age" class="field-label">{{ __('Age') }}</label>
                    <div class="flex gap-2">
                        <input id="age" type="number" inputmode="numeric" min="0" max="120" wire:model="age" class="field latin min-w-0 flex-1" placeholder="0">
                        <div class="flex shrink-0 rounded-2xl bg-ink/5 p-1">
                            @foreach (['years' => __('Years'), 'months' => __('Months')] as $val => $label)
                                <label class="cursor-pointer rounded-xl px-3 py-2.5 text-sm font-semibold text-ink/55 transition has-[:checked]:bg-white has-[:checked]:text-ink has-[:checked]:shadow-sm">
                                    <input type="radio" value="{{ $val }}" wire:model.live="age_unit" class="sr-only">{{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @error('age') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <fieldset>
                    <legend class="field-label">{{ __('Gender') }}</legend>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['male' => __('Male'), 'female' => __('Female'), 'other' => __('Other')] as $val => $label)
                            <label class="flex cursor-pointer items-center justify-center rounded-2xl bg-white px-2 py-3.5 text-sm font-semibold text-ink/70 ring-1 ring-ink/10 transition has-[:checked]:bg-sea-700 has-[:checked]:text-white has-[:checked]:ring-sea-700 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-sea-500">
                                <input type="radio" value="{{ $val }}" wire:model="gender" class="sr-only">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('gender') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>
            </div>

            <div>
                <label for="referring_doctor" class="field-label">{{ __('Referring doctor') }} <span class="font-normal text-ink/40">({{ __('optional') }})</span></label>
                <input id="referring_doctor" type="text" wire:model="referring_doctor" class="field" placeholder="{{ __('e.g. Dr. Ahmed, ENT') }}">
                @error('referring_doctor') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            {{-- Prescription upload --}}
            <div x-data="{ uploading: false, progress: 0 }"
                 x-on:livewire-upload-start="uploading = true; progress = 0"
                 x-on:livewire-upload-finish="uploading = false"
                 x-on:livewire-upload-error="uploading = false"
                 x-on:livewire-upload-progress="progress = $event.detail.progress">
                <span class="field-label">{{ __('Doctor’s prescription') }} <span class="font-normal text-ink/40">({{ __('optional') }})</span></span>

                @if ($prescription && ! $errors->has('prescription'))
                    <div class="flex items-center gap-3 rounded-2xl bg-sea-50 p-3 ring-1 ring-sea-200">
                        @if (method_exists($prescription, 'isPreviewable') && $prescription->isPreviewable())
                            <img src="{{ $prescription->temporaryUrl() }}" alt="" class="size-14 rounded-xl object-cover">
                        @else
                            <span class="grid size-14 place-items-center rounded-xl bg-white text-sea-700"><x-icon name="file" class="size-6" /></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $prescription->getClientOriginalName() }}</p>
                            <p class="text-xs text-sea-700">{{ __('Uploaded') }} ✓</p>
                        </div>
                        <button type="button" wire:click="removePrescription" class="grid size-9 place-items-center rounded-full text-ink/50 hover:bg-white hover:text-coral-600" aria-label="{{ __('Remove') }}">
                            <x-icon name="x" class="size-4" />
                        </button>
                    </div>
                @else
                    <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-ink/15 bg-paper/60 px-4 py-6 text-center transition hover:border-sea-400 hover:bg-sea-50">
                        <span class="grid size-11 place-items-center rounded-full bg-white text-sea-700 shadow-sm"><x-icon name="upload" /></span>
                        <span class="text-sm font-semibold">{{ __('Take a photo or upload a file') }}</span>
                        <span class="text-xs text-ink/50">{{ __('JPG, PNG or PDF, up to 8 MB') }}</span>
                        <input type="file" wire:model="prescription" accept="image/*,application/pdf" class="sr-only">
                    </label>
                    <div x-show="uploading" x-cloak class="mt-2 h-1.5 overflow-hidden rounded-full bg-ink/10">
                        <div class="h-full rounded-full bg-sea-600 transition-all" :style="`width:${progress}%`"></div>
                    </div>
                @endif
                @error('prescription') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="notes" class="field-label">{{ __('Anything we should know?') }} <span class="font-normal text-ink/40">({{ __('optional') }})</span></label>
                <textarea id="notes" rows="3" wire:model="notes" class="field resize-none" placeholder="{{ __('Symptoms, preferred time to call, or questions') }}"></textarea>
                @error('notes') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="hidden" aria-hidden="true">
                <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            </div>
        </div>
    @endif

    {{-- ── Step 4: review ── --}}
    @if ($step === 4)
        <div wire:key="step-4" class="grid gap-3 animate-pop">
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink/50">{{ __('Services') }}</h2>
                    <button type="button" wire:click="goTo(1)" class="text-sm font-semibold text-sea-700 hover:underline">{{ __('Edit') }}</button>
                </div>
                <ul class="mt-3 grid gap-2">
                    @foreach ($selectedServices as $s)
                        <li class="flex items-center gap-2.5 font-semibold"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-sea-100 text-sea-700"><x-icon name="check" class="size-3.5" stroke="2.6" /></span>{{ $s->tr('name') }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink/50">{{ __('Date') }}</h2>
                    <button type="button" wire:click="goTo(2)" class="text-sm font-semibold text-sea-700 hover:underline">{{ __('Edit') }}</button>
                </div>
                <p class="mt-2 text-lg font-semibold">{{ $date ? \Carbon\CarbonImmutable::parse($date)->translatedFormat('l, j F Y') : '—' }}</p>
                <p class="text-sm text-ink/55">{{ __('We’ll call you to fix the exact time.') }}</p>
            </div>
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink/50">{{ __('Patient') }}</h2>
                    <button type="button" wire:click="goTo(3)" class="text-sm font-semibold text-sea-700 hover:underline">{{ __('Edit') }}</button>
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div class="col-span-2"><dt class="text-ink/50">{{ __('Name') }}</dt><dd class="font-semibold">{{ $patient_name }}</dd></div>
                    <div><dt class="text-ink/50">{{ __('Phone') }}</dt><dd class="latin font-semibold" dir="ltr">{{ $phone }}</dd></div>
                    <div><dt class="text-ink/50">{{ __('Age') }}</dt><dd class="font-semibold">{{ $age }} {{ $age_unit === 'months' ? __('Months') : __('Years') }} · {{ ['male' => __('Male'), 'female' => __('Female'), 'other' => __('Other')][$gender] ?? '' }}</dd></div>
                    @if ($referring_doctor)<div class="col-span-2"><dt class="text-ink/50">{{ __('Referring doctor') }}</dt><dd class="font-semibold">{{ $referring_doctor }}</dd></div>@endif
                    @if ($prescription)<div class="col-span-2"><dt class="text-ink/50">{{ __('Prescription') }}</dt><dd class="font-semibold">{{ __('Attached') }} ✓</dd></div>@endif
                    @if ($notes)<div class="col-span-2"><dt class="text-ink/50">{{ __('Notes') }}</dt><dd>{{ $notes }}</dd></div>@endif
                </dl>
            </div>
            @error('submit') <p class="field-error rounded-2xl bg-coral-50 px-4 py-3">{{ $message }}</p> @enderror
        </div>
    @endif

    {{-- Sticky action bar --}}
    <div class="safe-bottom fixed inset-x-0 bottom-0 z-30 border-t border-ink/5 bg-paper/90 px-4 pt-3 backdrop-blur-xl">
        <div class="mx-auto flex max-w-3xl items-center gap-3 sm:px-4">
            @if ($step > 1)
                <button type="button" wire:click="back" class="btn-ghost !px-4" aria-label="{{ __('Back') }}">
                    <x-icon name="arrow-left" class="size-4 flip-rtl" /> <span class="hidden sm:inline">{{ __('Back') }}</span>
                </button>
            @endif

            <div class="min-w-0 flex-1 text-sm">
                @if ($step === 1)
                    <span x-data x-text="$wire.selected.length ? $wire.selected.length + ' ' + ($wire.selected.length === 1 ? @js(__('service selected')) : @js(__('services selected'))) : @js(__('Choose one or more'))" class="font-semibold text-ink/70"></span>
                @elseif ($step === 2)
                    <span class="font-semibold text-ink/70">{{ $date ? \Carbon\CarbonImmutable::parse($date)->translatedFormat('D, j M') : __('Pick a day') }}</span>
                @elseif ($step === 3)
                    <span class="font-semibold text-ink/70">{{ __('Almost done') }}</span>
                @else
                    <span class="font-semibold text-ink/70">{{ __('Check and confirm') }}</span>
                @endif
            </div>

            @if ($step < 4)
                <button type="button" wire:click="next" wire:loading.attr="disabled" wire:target="next,prescription" class="btn-dark !px-6 !py-3.5">
                    <span wire:loading.remove wire:target="next">{{ __('Continue') }}</span>
                    <span wire:loading wire:target="next">{{ __('Checking…') }}</span>
                    <x-icon name="arrow-right" class="size-4 flip-rtl" />
                </button>
            @else
                <button type="button" wire:click="submit" wire:loading.attr="disabled" wire:target="submit" class="btn-primary !px-6 !py-3.5">
                    <span wire:loading.remove wire:target="submit">{{ __('Confirm booking') }}</span>
                    <span wire:loading wire:target="submit">{{ __('Booking…') }}</span>
                    <x-icon name="check" class="size-4" stroke="2.6" />
                </button>
            @endif
        </div>
    </div>
</div>
