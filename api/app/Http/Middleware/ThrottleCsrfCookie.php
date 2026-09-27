<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limita /sanctum/csrf-cookie por IP.
 *
 * Essa rota pública roda no grupo `web` (fora do throttle:api) e inicia uma
 * sessão a cada chamada sem cookie — com SESSION_DRIVER=database isso permite
 * inflar a tabela `sessions` por flood. O uso legítimo chama a rota ~1x por
 * login/checkout, então 60/min por IP é folgado e ainda contém abuso.
 */
class ThrottleCsrfCookie
{
    private const MAX_PER_MINUTE = 60;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('sanctum/csrf-cookie')) {
            $key = 'csrf-cookie|' . $request->ip();

            if (RateLimiter::tooManyAttempts($key, self::MAX_PER_MINUTE)) {
                abort(429, 'Muitas requisições. Tente novamente em instantes.');
            }

            RateLimiter::hit($key); // decaimento padrão: 60s
        }

        return $next($request);
    }
}
