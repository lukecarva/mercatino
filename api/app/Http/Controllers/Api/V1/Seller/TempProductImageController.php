<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Api\V1\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TempProductImageController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'images'   => ['required', 'array', 'max:10'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 403, 'Perfil de vendedor não encontrado.');

        $results = [];
        foreach ($request->file('images') as $file) {
            $path      = $file->store("product-temp/{$seller->id}", 'public');
            $results[] = [
                'path' => $path,
                'url'  => Storage::disk('public')->url($path),
            ];
        }

        return response()->json(['data' => $results]);
    }
}
