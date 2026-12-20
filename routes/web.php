<?php

use App\Http\Middleware\SetLocale;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

// Public site
Volt::route('/', 'home')->name('home');
Volt::route('/services', 'services')->name('services');
Volt::route('/services/{slug}', 'service')->name('services.show');
Volt::route('/hearing-test', 'hearing-test')->name('hearing-test');
Volt::route('/book', 'book')->name('book');
Volt::route('/booking/{reference}', 'booking-confirmed')->name('booking.confirmed');
Volt::route('/track', 'track')->name('track');
Volt::route('/about', 'about')->name('about');
Volt::route('/contact', 'contact')->name('contact');

Route::get('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    $request->session()->put('locale', $locale);

    return redirect()->back(fallback: route('home'));
})->name('language');

// Admin panel
Route::prefix('admin')->name('admin.')->group(function () {
    Volt::route('/login', 'admin.login')->middleware('guest')->name('login');

    Route::middleware(['auth', 'admin'])->group(function () {
        Volt::route('/', 'admin.dashboard')->name('dashboard');
        Volt::route('/appointments', 'admin.appointments')->name('appointments');
        Volt::route('/schedule', 'admin.schedule')->name('schedule');
        Volt::route('/messages', 'admin.messages')->name('messages');
        Volt::route('/settings', 'admin.settings')->name('settings');

        Route::get('/appointments/{appointment}/prescription', function (Appointment $appointment) {
            abort_unless($appointment->prescription_path && Storage::disk('local')->exists($appointment->prescription_path), 404);

            return Storage::disk('local')->response($appointment->prescription_path);
        })->name('prescription');

        Route::post('/logout', function (Request $request) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        })->name('logout');
    });
});
