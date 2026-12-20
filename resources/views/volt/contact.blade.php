<?php

use App\Models\ContactMessage;
use App\Support\Settings;
use App\Support\Team;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] #[Title('Contact us')] class extends Component
{
    public string $name = '';
    public string $phone = '';
    public string $message = '';

    /** Hidden from people; bots that fill it are ignored. */
    public string $website = '';

    public bool $sent = false;

    public function send(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9\s\-()]{6,19}$/'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'phone.regex' => __('Please enter a valid phone number.'),
        ], [
            'name' => __('name'),
            'phone' => __('phone number'),
            'message' => __('message'),
        ]);

        if ($this->website !== '') {
            $this->sent = true; // pretend it worked

            return;
        }

        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('message', __('Too many messages. Please try again later or call us.'));

            return;
        }
        RateLimiter::hit($key, 3600);

        ContactMessage::create([...$data, 'locale' => app()->getLocale()]);

        $this->reset('name', 'phone', 'message');
        $this->sent = true;
    }

    public function with(): array
    {
        return [
            'founders' => Team::founders(),
            'address' => Settings::get('address'),
            'hours' => Settings::get('opening_hours'),
            'mapsUrl' => Settings::get('maps_url'),
            'mapEmbed' => Settings::mapEmbedUrl(),
            'facebook' => Settings::get('facebook_url'),
            'review' => Settings::get('google_review_url'),
        ];
    }
}; ?>

<div>
    <section class="container-x pt-8 pb-6 sm:pt-14">
        <p class="eyebrow animate-pop">{{ __('Contact us') }}</p>
        <h1 class="font-display mt-4 max-w-3xl text-4xl leading-tight font-semibold tracking-tight text-balance animate-pop sm:text-6xl" style="animation-delay:.08s">
            {{ __('We’re here to help.') }}
        </h1>
        <p class="mt-4 max-w-xl text-lg text-ink/65 animate-pop" style="animation-delay:.16s">{{ __('Call, WhatsApp or visit us — or send a message and we’ll get back to you.') }}</p>
    </section>

    <section class="container-x grid gap-6 py-6 lg:grid-cols-[1fr_1.1fr] lg:items-start">
        {{-- Details --}}
        <div class="grid gap-4">
            @if ($address)
                <div class="card p-6">
                    <div class="flex gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-sea-100 text-sea-700"><x-icon name="map-pin" /></span>
                        <div class="min-w-0">
                            <h2 class="font-semibold">{{ __('Visit us') }}</h2>
                            <p class="mt-1 text-ink/70">{{ $address }}</p>
                            @if ($hours)
                                <p class="latin mt-1 flex items-center gap-1.5 text-sm text-ink/55"><x-icon name="clock" class="size-4" /> {{ $hours }}</p>
                            @endif
                            @if ($mapsUrl)
                                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="btn-dark mt-4 !py-2.5">
                                    <x-icon name="navigation" class="size-4" /> {{ __('Get directions') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <div class="card p-6">
                <div class="flex gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-coral-100 text-coral-600"><x-icon name="phone" /></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold">{{ __('Call or WhatsApp') }}</h2>
                        <ul class="mt-3 divide-y divide-ink/5">
                            @foreach ($founders as $person)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div>
                                        <p class="font-semibold">{{ Team::tr($person['name']) }}</p>
                                        <a href="tel:{{ Team::telLink($person['phone']) }}" class="latin text-sm text-ink/60 hover:text-sea-700" dir="ltr">{{ $person['phone'] }}</a>
                                    </div>
                                    <div class="flex gap-2">
                                        <a href="tel:{{ Team::telLink($person['phone']) }}" class="grid size-10 place-items-center rounded-full bg-ink text-paper transition hover:bg-sea-900" aria-label="{{ __('Call :name', ['name' => Team::tr($person['name'])]) }}"><x-icon name="phone" class="size-4" /></a>
                                        <a href="{{ Team::whatsappLink($person['phone']) }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-full bg-[#1faa53] text-white transition hover:bg-[#178f45]" aria-label="{{ __('WhatsApp :name', ['name' => Team::tr($person['name'])]) }}"><x-icon name="whatsapp" class="size-4" /></a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @if ($review)
                    <a href="{{ $review }}" target="_blank" rel="noopener" class="card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:ring-amber-300">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-amber-100 text-amber-600"><x-icon name="star" /></span>
                        <span>
                            <span class="block font-semibold">{{ __('Rate us on Google') }}</span>
                            <span class="block text-sm text-ink/55">{{ __('Happy with our care? Tell others.') }}</span>
                        </span>
                    </a>
                @endif
                @if ($facebook)
                    <a href="{{ $facebook }}" target="_blank" rel="noopener" class="card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:ring-[#1877f2]/40">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-[#1877f2]/10 text-[#1877f2]"><x-icon name="facebook" /></span>
                        <span>
                            <span class="block font-semibold">{{ __('Find us on Facebook') }}</span>
                            <span class="block text-sm text-ink/55">{{ __('News, tips and updates.') }}</span>
                        </span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Message form --}}
        <div class="card p-6 sm:p-8">
            <h2 class="font-display text-2xl font-semibold tracking-tight">{{ __('Send us a message') }}</h2>
            <p class="mt-1 text-sm text-ink/55">{{ __('We usually reply by phone or WhatsApp within one working day.') }}</p>

            @if ($sent)
                <div class="mt-6 rounded-2xl bg-sea-50 p-6 text-center ring-1 ring-sea-100" role="status">
                    <span class="mx-auto grid size-12 place-items-center rounded-full bg-sea-600 text-white animate-pop"><x-icon name="check" stroke="2.6" /></span>
                    <p class="mt-3 font-semibold">{{ __('Thank you! Your message has been sent.') }}</p>
                    <p class="mt-1 text-sm text-ink/60">{{ __('We’ll contact you soon.') }}</p>
                    <button type="button" wire:click="$set('sent', false)" class="btn-ghost mt-4 !py-2.5">{{ __('Send another message') }}</button>
                </div>
            @else
                <form wire:submit="send" class="mt-6 grid gap-4" novalidate>
                    <div>
                        <label for="contact-name" class="field-label">{{ __('Your name') }}</label>
                        <input id="contact-name" type="text" wire:model="name" autocomplete="name" class="field" maxlength="80">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contact-phone" class="field-label">{{ __('Phone number') }}</label>
                        <input id="contact-phone" type="tel" wire:model="phone" autocomplete="tel" inputmode="tel" dir="ltr" class="field latin text-start" placeholder="03xx xxxxxxx">
                        @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="contact-message" class="field-label">{{ __('Message') }}</label>
                        <textarea id="contact-message" wire:model="message" rows="5" maxlength="2000" class="field resize-y"></textarea>
                        @error('message') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="hidden" aria-hidden="true">
                        <label for="contact-website">Website</label>
                        <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                    </div>
                    <button type="submit" class="btn-primary justify-self-start" wire:loading.attr="disabled" wire:target="send">
                        <span wire:loading.remove wire:target="send" class="inline-flex items-center gap-2"><x-icon name="message" class="size-4" /> {{ __('Send message') }}</span>
                        <span wire:loading wire:target="send">{{ __('Sending…') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </section>

    @if ($mapEmbed)
        <section class="container-x pt-4 pb-32 sm:pb-20">
            <div class="card overflow-hidden p-1.5">
                <iframe src="{{ $mapEmbed }}" title="{{ __('Map showing our location') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        class="block h-80 w-full rounded-[1.25rem] border-0 sm:h-[26rem]" allowfullscreen></iframe>
            </div>
        </section>
    @else
        <div class="pb-32 sm:pb-20"></div>
    @endif
</div>
