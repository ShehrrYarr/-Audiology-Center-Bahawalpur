<?php

use App\Models\Appointment;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Track booking')] class extends Component
{
    #[Url(as: 'ref', except: '')]
    public string $reference = '';

    public string $phone = '';

    public ?int $foundId = null;

    public bool $searched = false;

    public function find(): void
    {
        $this->validate([
            'reference' => ['required', 'string', 'max:16'],
            'phone' => ['required', 'string', 'max:32'],
        ], [], ['reference' => __('booking reference'), 'phone' => __('phone number')]);

        $key = 'track:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('reference', __('Too many attempts. Please wait a minute and try again.'));

            return;
        }
        RateLimiter::hit($key, 60);

        $ref = Str::upper(trim($this->reference));
        if (! str_starts_with($ref, 'HL-')) {
            $ref = 'HL-'.ltrim($ref, '-');
        }

        $digits = preg_replace('/\D+/', '', $this->phone);
        $appointment = Appointment::where('reference', $ref)->first();

        $this->searched = true;
        $this->foundId = ($appointment && $digits !== '' && str_ends_with($appointment->phoneDigits(), substr($digits, -7)))
            ? $appointment->id
            : null;
    }

    public function with(): array
    {
        return ['appointment' => $this->foundId ? Appointment::with('services')->find($this->foundId) : null];
    }
}; ?>

<div class="mx-auto max-w-xl px-4 pt-8 pb-20 sm:pt-14">
    <p class="eyebrow animate-pop">{{ __('Track booking') }}</p>
    <h1 class="font-display mt-4 text-4xl font-semibold tracking-tight animate-pop sm:text-5xl" style="animation-delay:.08s">{{ __('Check your appointment') }}</h1>
    <p class="mt-3 text-ink/65 animate-pop" style="animation-delay:.16s">{{ __('Enter the reference you received and the phone number you booked with.') }}</p>

    <form wire:submit="find" class="card mt-8 grid gap-4 p-5 animate-pop sm:p-6" style="animation-delay:.24s">
        <div>
            <label for="reference" class="field-label">{{ __('Booking reference') }}</label>
            <input id="reference" type="text" wire:model="reference" dir="ltr" autocapitalize="characters" class="field latin uppercase tracking-widest rtl:text-end" placeholder="HL-XXXXXX">
            @error('reference') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="track_phone" class="field-label">{{ __('Phone number') }}</label>
            <input id="track_phone" type="tel" inputmode="tel" wire:model="phone" dir="ltr" class="field latin rtl:text-end" placeholder="0300 1234567">
            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-dark !py-3.5" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="find">{{ __('Find my booking') }}</span>
            <span wire:loading wire:target="find">{{ __('Searching…') }}</span>
        </button>
    </form>

    @if ($appointment)
        <div class="card mt-6 overflow-hidden animate-pop" wire:key="found-{{ $appointment->id }}">
            <div class="flex items-center justify-between gap-3 bg-sea-700 px-5 py-4 text-paper">
                <p class="latin font-display text-2xl font-semibold tracking-wider" dir="ltr">{{ $appointment->reference }}</p>
                <span class="rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $appointment->status->badge() }}">{{ $appointment->status->label() }}</span>
            </div>
            <dl class="grid gap-4 p-5 text-sm">
                <div><dt class="text-ink/50">{{ __('Patient') }}</dt><dd class="font-semibold">{{ $appointment->patient_name }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Date') }}</dt><dd class="font-semibold">{{ $appointment->preferred_date->translatedFormat('l, j F Y') }}</dd></div>
                <div><dt class="text-ink/50">{{ __('Services') }}</dt>
                    <dd class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach ($appointment->services as $s)<span class="rounded-full bg-paper px-3 py-1 text-xs font-semibold">{{ $s->tr('name') }}</span>@endforeach
                    </dd>
                </div>
            </dl>
        </div>
    @elseif ($searched)
        <div class="mt-6 rounded-2xl bg-coral-50 p-5 text-sm text-coral-600 animate-pop">
            {{ __('We couldn’t find a booking with that reference and phone number. Please check both and try again.') }}
        </div>
    @endif
</div>
