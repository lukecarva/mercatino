<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\LoginUser;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request, LoginUser $action): JsonResponse
    {
        // Lança ValidationException (422) via handler global se as credenciais falharem.
        $user = $action->execute($request->validated());

        // Modo cookie (Sanctum SPA): estabelece a sessão autenticada quando a
        // requisição é stateful (vem de um domínio em SANCTUM_STATEFUL_DOMAINS).
        // Em requisições sem sessão (ex.: clientes por token), apenas devolve o usuário.
        if ($request->hasSession()) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
        }

        return UserResource::make($user)->response();
    }
}
