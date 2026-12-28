<?php

namespace App\Providers;

use App\Database\SchemaAwareMigrationRepository;
use App\Models\PersonalAccessToken;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend('migration.repository', fn ($repository, $app) => new SchemaAwareMigrationRepository(
            $app['db'],
            $app['config']['database.migrations.table'],
        ));
    }

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies);
        }

        // The database is shared with existing systems: on SQL Server `db:wipe`
        // (and migrate:fresh/refresh/reset) would drop EVERY table in it.
        // Only the throw-away test database may be wiped.
        DB::prohibitDestructiveCommands(! $this->app->environment('testing'));

        Model::shouldBeStrict(! $this->app->isProduction());

        // Names typed by clients must not become links or formatting in the emails.
        Markdown::withSecuredEncoding();

        Password::defaults(function () {
            $rule = Password::min(12)->letters()->numbers()->max(128);

            // uncompromised() calls the HaveIBeenPwned API: skip it in tests.
            return $this->app->environment('testing') ? $rule : $rule->uncompromised();
        });

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(mb_strtolower((string) $request->input('name')).'|'.$request->ip()));
    }
}
