<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // Kunci per email+IP: user di satu IP NAT tidak saling mengunci, dan akun orang lain tidak bisa dikunci dari IP lain.
        // Batas per IP tambahan menutup spread akun dari satu sumber.
        foreach (['login', 'register'] as $name) {
            RateLimiter::for($name, fn (Request $request) => [
                Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()),
                Limit::perMinute(30)->by($request->ip()),
            ]);
        }

        // Detak jantung worker queue (dibaca HealthCheck); dicicil 15 detik agar tidak menulis cache tiap loop.
        Queue::looping(function (): void {
            static $last = 0;
            if (time() - $last >= 15) {
                Cache::put('queue:heartbeat', time(), 120);
                $last = time();
            }
        });
    }
}
