<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::with('sellerProfile')
            ->when($request->q, fn ($q, $s) =>
                $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")
            )
            ->when($request->role, fn ($q, $role) => $q->role($role))
            ->when($request->suspended, fn ($q) => $q->whereNotNull('suspended_at'))
            ->latest()
            ->paginate(20);

        return UserResource::collection($users);
    }

    public function suspend(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $user = User::findOrFail($id);
        abort_if($user->hasRole('admin'), 422, 'Não é possível suspender um administrador.');

        $user->update([
            'suspended_at'       => now(),
            'suspension_reason'  => $request->reason,
        ]);

        // Revoga todos os tokens
        $user->tokens()->delete();

        return response()->json(['message' => 'Usuário suspenso.']);
    }

    public function activate(int $id): JsonResponse
    {
        User::findOrFail($id)->update([
            'suspended_at'      => null,
            'suspension_reason' => null,
        ]);

        return response()->json(['message' => 'Usuário reativado.']);
    }
}
