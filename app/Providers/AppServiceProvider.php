<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('reservation-recovery', fn (Request $request) => [
            Limit::perMinute(5)->by('recovery-ip:'.$request->ip()),
            Limit::perHour(3)->by('recovery-email:'.hash('sha256', mb_strtolower(trim(is_string($request->input('email')) ? $request->input('email') : '')))),
        ]);
        RateLimiter::for('event-help', fn (Request $request) => Limit::perMinute(config('event_help.requests_per_minute'))
            ->by('event-help:'.$request->ip())->response(fn (Request $request, array $headers) => response()
            ->json(['message' => 'Terlalu banyak pertanyaan. Tunggu satu menit lalu coba kembali.'], 429, $headers)
            ->header('Cache-Control', 'private, no-store')));
        RateLimiter::for('reservation-lookup', fn (Request $request) => Limit::perMinute(10)
            ->by('reservation-lookup:'.$request->ip())
            ->response(fn (Request $request, array $headers) => response()
                ->view('customer.reservations.lookup', ['throttled' => true], 429, $headers)
                ->header('Cache-Control', 'private, no-store')));
    }
}
