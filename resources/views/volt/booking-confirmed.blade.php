<?php

use App\Models\Appointment;
use App\Support\Settings;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Booking received')] class extends Component
{
    public Appointment $appointment;

    public function mount(string $reference)
    {
        // Only the device that made the booking sees this page; others use Track.
        if (! in_array($reference, session('booked_references', []), true)) {
            return $this->redirectRoute('track', ['ref' => $reference], navigate: true);
        }

        $this->appointment = Appointment::with('services')->where('reference', $reference)->firstOrFail();
    }

    public function with(): array
    {
        $a = $this->appointment;

        $message = implode("\n", [
            'New booking — '.$a->reference,
            'Name: '.$a->patient_name,
            'Phone: '.$a->phone,
            'Age: '.$a->age.' '.$a->age_unit.' · '.ucfirst($a->gender),
            'Date: '.$a->preferred_date->locale('en')->translatedFormat('l, j F Y'),
            'Tests: '.$a->services->map(fn ($s) => $s->tr('name', 'en'))->implode(', '),
        ]);

        return ['whatsapp' => Settings::whatsappLink($message)];
    }
}; ?>

<div class="relative overflow-hidden" x-data x-init="sessionStorage.removeItem('picked-services')">
    <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 grid h-[30rem] place-items-center" aria-hidden="true">
        @foreach ([0, 1, 2] as $i)
            <div class="absolute size-64 rounded-full border-2 border-sea-300/50 animate-ring" style="animation-delay: {{ $i * 1.2 }}s"></div>
        @endforeach
    </div>

    <div class="mx-auto max-w-xl px-4 pt-10 pb-20 text-center sm:pt-16">
        <div class="mx-auto grid size-24 place-items-center rounded-full bg-sea-600 text-white shadow-2xl shadow-sea-600/40 animate-pop">
            <svg viewBox="0 0 48 48" class="size-12" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path class="draw-path" style="stroke-dasharray:60;stroke-dashoffset:60;animation:var(--animate-draw);animation-delay:.35s" d="M12 25l8 8 16-17"/>
            </svg>
        </div>

        <h1 class="font-display mt-8 text-4xl font-semibold tracking-tight animate-pop sm:text-5xl" style="animation-delay:.15s">{{ __('Booking received!') }}</h1>
        <p class="mt-3 text-ink/65 animate-pop" style="animation-delay:.25s">
            {{ __('Thank you, :name. We’ll call you soon to confirm the exact time.', ['name' => $appointment->firstName()]) }}
        </p>

        <div class="card mt-8 p-6 text-start animate-pop" style="animation-delay:.35s" x-data="{ copied: false }">
            <p class="text-center text-xs font-semibold tracking-widest text-ink/45 uppercase">{{ __('Your booking reference') }}</p>
            <div class="mt-2 flex items-center justify-center gap-3">
                <p class="latin font-display text-3xl font-semibold tracking-wider whitespace-nowrap text-sea-800 sm:text-4xl" dir="ltr">{{ $appointment->reference }}</p>
                <button type="button" class="rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-ink/10 transition hover:bg-paper"
                        @click="navigator.clipboard?.writeText(@js($appointment->reference)); copied = true; setTimeout(() => copied = false, 1800)">
                    <span x-show="!copied">{{ __('Copy') }}</span><span x-show="copied" x-cloak class="text-sea-700">{{ __('Copied') }} ✓</span>
                </button>
            </div>
            <p class="mt-1 text-center text-xs text-ink/50">{{ __('Save this — you can use it to check your booking.') }}</p>

            <hr class="my-5 border-ink/5">

            <dl class="grid gap-4 text-sm">
                <div class="flex gap-3">
                    <dt class="sr-only">{{ __('Date') }}</dt>
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-coral-100 text-coral-600"><x-icon name="calendar" /></span>
                    <dd>
                        <p class="font-semibold">{{ $appointment->preferred_date->translatedFormat('l, j F Y') }}</p>
                        <p class="text-ink/55">{{ __('Exact time confirmed by phone') }}</p>
                    </dd>
                </div>
                <div class="flex gap-3">
                    <dt class="sr-only">{{ __('Services') }}</dt>
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-sea-100 text-sea-700"><x-icon name="clipboard" /></span>
                    <dd class="flex flex-wrap gap-1.5 pt-1.5">
                        @foreach ($appointment->services as $s)
                            <span class="rounded-full bg-paper px-3 py-1 text-xs font-semibold">{{ $s->tr('name') }}</span>
                        @endforeach
                    </dd>
                </div>
            </dl>
        </div>

        <div class="mt-6 grid gap-3 animate-pop" style="animation-delay:.45s">
            @if ($whatsapp)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn-whatsapp w-full !py-4 text-base">
                    <x-icon name="whatsapp" /> {{ __('Send booking on WhatsApp') }}
                </a>
                <p class="text-xs text-ink/50">{{ __('Optional — sends your booking details to the lab so you can chat with us directly.') }}</p>
            @endif
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('book') }}" wire:navigate class="btn-ghost">{{ __('Book another') }}</a>
                <a href="{{ route('home') }}" wire:navigate class="btn-ghost">{{ __('Back to home') }}</a>
            </div>
        </div>
    </div>
</div>
