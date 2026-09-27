<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->suspended_at !== null) {
            return response()->json([
                'message' => 'Sua conta está suspensa. Entre em contato com o suporte.',
                'reason'  => $user->suspension_reason,
            ], 403);
        }

        return $next($request);
    }
}
