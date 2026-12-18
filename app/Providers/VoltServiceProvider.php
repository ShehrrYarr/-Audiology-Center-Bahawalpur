<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Livewire\Volt\Volt;

class VoltServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // All Volt components (public pages and admin) live in resources/views/volt.
        Volt::mount([
            resource_path('views/volt'),
        ]);
    }
}
