<?php

namespace App\Providers;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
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
        // Loading a relation row by row is an error while developing and testing.
        Model::preventLazyLoading(! $this->app->isProduction());

        // @role('admin') ... @endrole
        Blade::if('role', fn (string $role) => (bool) Auth::user()?->hasRole(UserRole::from($role)));
    }
}
