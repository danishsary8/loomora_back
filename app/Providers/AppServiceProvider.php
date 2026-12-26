<?php

namespace App\Providers;

use App\Services\Assistant\AssistantClient;
use App\Services\Assistant\GeminiClient;
use App\Support\FrontendOrigin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AssistantClient::class, fn () => new GeminiClient(config('assistant.api_key'), config('assistant.model')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Clear any old allowlist before validating cached configuration.
        config([
            'cors.allowed_origins' => [],
            'cors.allowed_origins_patterns' => [],
        ]);

        $origin = FrontendOrigin::validate(config('app.frontend_url'));

        // A literal one-entry list would emit its header on unrelated requests.
        config(['cors.allowed_origins_patterns' => ['~\A'.preg_quote($origin, '~').'\z~']]);

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('verification', fn (Request $request) => Limit::perMinutes(10, 3)->by($request->user()?->id ?: $request->ip()));

        // Feedback is a public route, so read the token here: a signed-in user gets their own limit
        // instead of sharing one with everyone on the same network.
        RateLimiter::for('feedback', fn (Request $request) => Limit::perHour(10)->by($request->user('sanctum')?->id ?: $request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        // A full export reads every table; a few per hour is plenty for downloading a copy.
        RateLimiter::for('export', fn (Request $request) => Limit::perHour(5)->by($request->user()->id));
        RateLimiter::for('scheduler', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));
        RateLimiter::for('health', fn (Request $request) => $request->boolean('deep')
            ? Limit::perMinute(6)->by($request->ip())
            : Limit::none());

        // Per user first, then the whole app, which stays under the provider's free daily quota.
        RateLimiter::for('assistant', fn (Request $request) => [
            Limit::perMinute(config('assistant.limits.per_user_per_minute'))->by('minute:'.$request->user()->id),
            Limit::perDay(config('assistant.limits.per_user_per_day'))->by('day:'.$request->user()->id),
            Limit::perDay(config('assistant.limits.app_per_day'))->by('app'),
        ]);

        // Production mail goes through Brevo's API (MAIL_MAILER=brevo, BREVO_API_KEY).
        Mail::extend('brevo', fn () => (new BrevoTransportFactory)->create(
            new Dsn('brevo+api', 'default', config('services.brevo.key'))
        ));
    }
}
