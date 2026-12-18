<?php

namespace App\Providers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
    }
}