<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\RegisterUser;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, RegisterUser $action): JsonResponse
    {
        $user = $action->execute($request->validated());

        // Modo cookie (Sanctum SPA): já deixa o novo usuário autenticado na sessão.
        if ($request->hasSession()) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        return UserResource::make($user)
            ->response()
            ->setStatusCode(201);
    }
}
