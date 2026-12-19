<?php

namespace App\Providers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Dipakai di Blade: @can('menu', 'data-market')
        Gate::define('menu', fn (User $user, string $menu) => $user->canAccessMenu($menu));
        // Aturan password untuk user baru & ganti password.
        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());
    }
}