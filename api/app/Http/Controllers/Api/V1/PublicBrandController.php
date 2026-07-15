<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class PublicBrandController extends Controller
{
    public function index(): JsonResponse
    {
        $json = Cache::remember('brands:active:v3', 600, function () {
            return BrandResource::collection(
                Brand::where('is_active', true)->orderBy('name')->get()
            )->toJson();
        });

        return response()->json(json_decode($json, true));
    }
}
