<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SettingsService;
use App\Support\Permissions;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Super Administrators hold every *permission*. Policy abilities
        // (e.g. "update") still run so workflow rules such as "approved
        // leaflets are locked" apply to everyone.
        Gate::before(function (User $user, string $ability) {
            if (in_array($ability, Permissions::all(), true) && $user->isSuperAdmin()) {
                return true;
            }

            return null;
        });

        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers());

        RateLimiter::for('verification', function (Request $request) {
            return [
                Limit::perMinute((int) config('leaflets.verification_rate_per_minute', 20))->by('verify:'.$request->ip()),
                Limit::perDay(1000)->by('verify-day:'.$request->ip()),
            ];
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        View::composer('*', function ($view) {
            static $settings;
            $settings ??= app(SettingsService::class);
            $view->with('settings', $settings);
        });
    }
}
