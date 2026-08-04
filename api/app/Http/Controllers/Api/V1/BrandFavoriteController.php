<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Brand;
use Illuminate\Http\JsonResponse;

class BrandFavoriteController extends Controller
{
    public function index(): JsonResponse
    {
        $ids = auth()->user()->favoriteBrands()->pluck('brands.id');
        return response()->json(['data' => $ids]);
    }

    public function store(Brand $brand): JsonResponse
    {
        auth()->user()->favoriteBrands()->syncWithoutDetaching([$brand->id]);
        return response()->json(['message' => 'Marca favoritada.']);
    }

    public function destroy(Brand $brand): JsonResponse
    {
        auth()->user()->favoriteBrands()->detach($brand->id);
        return response()->json(['message' => 'Marca desfavoritada.']);
    }
}
