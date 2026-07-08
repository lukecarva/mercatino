<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginUser
{
    /**
     * Valida as credenciais e devolve o usuário.
     *
     * A sessão (modo cookie) é estabelecida no controller, onde há acesso
     * ao Request — assim esta action não depende de sessão e permanece
     * testável de forma isolada.
     */
    public function execute(array $data): User
    {
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['As credenciais fornecidas estão incorretas.'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return $user;
    }
}
