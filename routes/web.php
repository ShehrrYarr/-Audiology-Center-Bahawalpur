<?php

use App\Http\Middleware\SetLocale;
use App\Models\Appointment;
use App\Models\Certificate;
use App\Models\NewsImage;
use App\Models\Visit;
use App\Support\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Volt\Volt;

// Public site
Volt::route('/', 'home')->name('home');
Volt::route('/services', 'services')->name('services');
Volt::route('/services/{slug}', 'service')->name('services.show');
Volt::route('/hearing-test', 'hearing-test')->name('hearing-test');
Volt::route('/book', 'book')->name('book');
Volt::route('/booking/{reference}', 'booking-confirmed')->name('booking.confirmed');
Volt::route('/track', 'track')->name('track');
Volt::route('/news', 'news')->name('news');
Volt::route('/news/{slug}', 'news-post')->name('news.show');
Volt::route('/about', 'about')->name('about');
Volt::route('/contact', 'contact')->name('contact');

Route::get('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    $request->session()->put('locale', $locale);

    return redirect()->back(fallback: route('home'));
})->name('language');

// Visitor counter, called by app.js on each public page view
Route::post('/visit', function (Request $request) {
    if ($request->user()?->is_admin || Visit::isBot($request->userAgent())) {
        return response()->noContent();
    }

    $id = $request->cookie(Visit::COOKIE);
    $id = Str::isUuid($id) ? $id : (string) Str::uuid();
    Visit::record($id);

    return response()->noContent()->cookie(Visit::COOKIE, $id, 60 * 24 * 365);
})->middleware('throttle:120,1')->name('visit');

// Admin panel
Route::prefix('admin')->name('admin.')->group(function () {
    Volt::route('/login', 'admin.login')->middleware('guest')->name('login');

    Route::middleware(['auth', 'admin'])->group(function () {
        Volt::route('/', 'admin.dashboard')->name('dashboard');
        Volt::route('/appointments', 'admin.appointments')->name('appointments');
        Volt::route('/schedule', 'admin.schedule')->name('schedule');
        Volt::route('/messages', 'admin.messages')->name('messages');
        Volt::route('/settings', 'admin.settings')->name('settings');
        Volt::route('/news', 'admin.news')->name('news');
        Volt::route('/news/create', 'admin.news-editor')->name('news.create');
        Volt::route('/news/{id}/edit', 'admin.news-editor')->whereNumber('id')->name('news.edit');

        // Pictures arrive already shrunk by the editor; the limit is enforced here too
        Route::post('/news/images', function (Request $request) {
            $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.NewsImage::MAX_KB, 'dimensions:max_width=4000,max_height=4000']]);

            return response()->json(NewsImage::fromUpload($request->file('image'))->forEditor(), 201);
        })->name('news.images');

        // Pictures arrive already shrunk and watermarked by the page
        Volt::route('/certificates', 'admin.certificates')->name('certificates');
        Route::post('/certificates', function (Request $request) {
            $picture = fn (int $kb) => ['required', 'image', 'mimes:jpg,jpeg', "max:{$kb}", 'dimensions:max_width=4000,max_height=4000'];
            $data = $request->validate([
                'person' => ['required', Rule::in(array_column(Team::founders(), 'slug'))],
                'title' => ['required', 'string', 'max:150'],
                'image' => $picture(Certificate::MAX_KB),
                'thumb' => $picture(Certificate::MAX_THUMB_KB),
            ]);

            return response()->json(['id' => Certificate::fromUpload($data['person'], $data['title'], $data['image'], $data['thumb'])->id], 201);
        })->name('certificates.store');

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
