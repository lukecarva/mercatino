<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\TransientToken;

class LogoutController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        // Modo token (Bearer): revoga o personal access token atual, se houver.
        // Em modo cookie, currentAccessToken() é um TransientToken (não persistido).
        $token = $request->user()?->currentAccessToken();
        if ($token !== null && ! $token instanceof TransientToken) {
            $token->delete();
        }

        // Modo cookie (sessão): encerra a sessão e invalida o token CSRF.
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logout realizado com sucesso.']);
    }
}
