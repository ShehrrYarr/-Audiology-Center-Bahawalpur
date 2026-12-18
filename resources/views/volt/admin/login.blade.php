<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.admin')] #[Title('Sign in')] class extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = true;

    public function login()
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'admin-login:'.Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.');

            return;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password, 'is_admin' => true], $this->remember)) {
            RateLimiter::hit($key, 60);
            $this->addError('email', 'These details don’t match an admin account.');

            return;
        }

        RateLimiter::clear($key);
        session()->regenerate();

        return $this->redirectIntended(route('admin.dashboard'), navigate: true);
    }
}; ?>

<div class="grid min-h-dvh lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-sea-900 p-12 text-paper lg:flex lg:flex-col lg:justify-between">
        <div class="grain pointer-events-none absolute inset-0"></div>
        <div class="pointer-events-none absolute inset-0 grid place-items-center" aria-hidden="true">
            @foreach ([0, 1.2, 2.4] as $d)
                <div class="absolute size-96 rounded-full border border-sea-400/30 animate-ring" style="animation-delay: {{ $d }}s"></div>
            @endforeach
        </div>
        <x-logo light class="relative" />
        <div class="relative">
            <h1 class="font-display text-5xl leading-tight font-semibold">Bookings, schedule and the day ahead — in one place.</h1>
            <p class="mt-4 max-w-md text-paper/60">Admin access only.</p>
        </div>
    </div>

    <div class="flex items-center justify-center px-5 py-12">
        <form wire:submit="login" class="w-full max-w-sm animate-pop">
            <x-logo class="mb-10 lg:hidden" />
            <h2 class="font-display text-3xl font-semibold">Sign in</h2>
            <p class="mt-1 text-sm text-ink/55">Use your admin email and password.</p>

            <div class="mt-8 grid gap-4">
                <div>
                    <label for="email" class="field-label">Email</label>
                    <input id="email" type="email" wire:model="email" autocomplete="username" autofocus class="field">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div x-data="{ show: false }">
                    <label for="password" class="field-label">Password</label>
                    <div class="relative">
                        <input id="password" :type="show ? 'text' : 'password'" type="password" wire:model="password" autocomplete="current-password" class="field pe-12">
                        <button type="button" @click="show = !show" class="absolute end-2 top-1/2 grid size-9 -translate-y-1/2 place-items-center rounded-full text-ink/40 hover:text-ink" :aria-label="show ? 'Hide password' : 'Show password'">
                            <x-icon name="eye" class="size-5" />
                        </button>
                    </div>
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-ink/70">
                    <input type="checkbox" wire:model="remember" class="size-4 rounded accent-sea-600"> Keep me signed in
                </label>
                <button type="submit" class="btn-dark mt-2 !py-3.5" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">Sign in</span>
                    <span wire:loading wire:target="login">Signing in…</span>
                </button>
            </div>
        </form>
    </div>
</div>
