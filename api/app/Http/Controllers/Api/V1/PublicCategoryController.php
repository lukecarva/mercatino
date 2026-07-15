<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class PublicCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $json = Cache::remember('categories:tree', 600, function () {
            $categories = Category::with('children')
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->orderBy('position')
                ->get();

            return CategoryResource::collection($categories)->toJson();
        });

        return response()->json(json_decode($json, true));
    }

}
