<?php

use App\Support\Settings;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.admin')] #[Title('Settings')] class extends Component
{
    public string $lab_name = '';
    public string $lab_phone = '';
    public string $whatsapp_number = '';
    public string $address = '';
    public string $opening_hours = '';
    public string $facebook_url = '';
    public string $google_review_url = '';
    public string $maps_url = '';

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        foreach (['lab_name', 'lab_phone', 'whatsapp_number', 'address', 'opening_hours', 'facebook_url', 'google_review_url', 'maps_url'] as $key) {
            $this->{$key} = (string) Settings::get($key);
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'lab_name' => ['required', 'string', 'max:80'],
            'lab_phone' => ['nullable', 'string', 'max:40'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'address' => ['nullable', 'string', 'max:200'],
            'opening_hours' => ['nullable', 'string', 'max:80'],
            'facebook_url' => ['nullable', 'url:https', 'max:300'],
            'google_review_url' => ['nullable', 'url:https', 'max:500'],
            'maps_url' => ['nullable', 'url:https', 'max:500'],
        ], ['whatsapp_number.regex' => 'Use the full international number, e.g. +92 300 1234567.']);

        Settings::set($data);
        $this->dispatch('settings-saved');
    }

    public function changePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);

        auth()->user()->update(['password' => Hash::make($this->password)]);
        $this->reset('current_password', 'password', 'password_confirmation');
        $this->dispatch('password-saved');
    }
}; ?>

<div class="max-w-2xl">
    <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Settings</h1>

    <form wire:submit="save" class="card mt-6 grid gap-4 p-5 sm:p-6" x-data="{ saved: false }" @settings-saved.window="saved = true; setTimeout(() => saved = false, 1800)">
        <h2 class="font-semibold">Lab details</h2>
        <p class="-mt-2 text-sm text-ink/55">Shown in the website header, footer and booking messages.</p>

        <div>
            <label for="lab_name" class="field-label">Lab name</label>
            <input id="lab_name" type="text" wire:model="lab_name" class="field">
            @error('lab_name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="whatsapp_number" class="field-label">WhatsApp number</label>
                <input id="whatsapp_number" type="tel" wire:model="whatsapp_number" class="field" placeholder="+92 300 1234567">
                <p class="mt-1 text-xs text-ink/45">Bookings can be sent here. Leave empty to hide WhatsApp buttons.</p>
                @error('whatsapp_number') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="lab_phone" class="field-label">Phone (shown in footer)</label>
                <input id="lab_phone" type="tel" wire:model="lab_phone" class="field">
                @error('lab_phone') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <div>
            <label for="address" class="field-label">Address</label>
            <input id="address" type="text" wire:model="address" class="field">
            @error('address') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="opening_hours" class="field-label">Opening hours</label>
            <input id="opening_hours" type="text" wire:model="opening_hours" class="field" placeholder="Mon – Sat, 9:00 am – 6:00 pm">
            @error('opening_hours') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="maps_url" class="field-label">Google Maps link</label>
            <input id="maps_url" type="url" wire:model="maps_url" class="field" placeholder="https://maps.app.goo.gl/…">
            <p class="mt-1 text-xs text-ink/45">Used by the “Get directions” buttons.</p>
            @error('maps_url') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="facebook_url" class="field-label">Facebook page link</label>
                <input id="facebook_url" type="url" wire:model="facebook_url" class="field">
                @error('facebook_url') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="google_review_url" class="field-label">Google review link</label>
                <input id="google_review_url" type="url" wire:model="google_review_url" class="field">
                @error('google_review_url') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <span x-show="saved" x-cloak class="text-sm font-semibold text-sea-700">Saved ✓</span>
            <button class="btn-dark !py-2.5">Save details</button>
        </div>
    </form>

    <form wire:submit="changePassword" class="card mt-4 grid gap-4 p-5 sm:p-6" x-data="{ saved: false }" @password-saved.window="saved = true; setTimeout(() => saved = false, 1800)">
        <h2 class="font-semibold">Change password</h2>
        <div>
            <label for="current_password" class="field-label">Current password</label>
            <input id="current_password" type="password" wire:model="current_password" autocomplete="current-password" class="field">
            @error('current_password') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="field-label">New password</label>
                <input id="password" type="password" wire:model="password" autocomplete="new-password" class="field">
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Repeat new password</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="field">
            </div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <span x-show="saved" x-cloak class="text-sm font-semibold text-sea-700">Password changed ✓</span>
            <button class="btn-dark !py-2.5">Update password</button>
        </div>
    </form>
</div>
