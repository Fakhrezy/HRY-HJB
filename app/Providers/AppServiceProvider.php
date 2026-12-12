<?php

namespace App\Providers;

use App\Models\User;
use App\Support\ShoppingCart;
use Illuminate\Support\Facades\Gate;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Login dan daftar sama-sama memicu Login: keranjang tamu digabung ke akun (FR-15).
        Event::listen(Login::class, fn (Login $e) => ShoppingCart::mergeGuestInto($e->user));

        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('reseller', fn (User $user) => $user->isApprovedReseller());
    }
}
