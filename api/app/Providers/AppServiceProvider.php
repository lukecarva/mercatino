<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        // Atrás do Cloudflare (Flexible SSL) o origin recebe HTTP e o Caddy sobrescreve
        // X-Forwarded-Proto. Força HTTPS na geração de URLs (Livewire update URI, assets,
        // links) para evitar mixed-content que impede o Livewire de inicializar.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Rotas de autenticação: mais estrito que o global, para conter
        // força-bruta de login e spam de registro/reset.
        // - 5/min por (e-mail + IP): brute-force contra uma conta específica;
        // - 20/min por IP: criação em massa com e-mails variados do mesmo IP.
        RateLimiter::for('auth', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email . '|' . $request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });
    }
}
