<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\HeroCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class HeroCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $data = Cache::remember('hero_categories', 600, function () {
            return HeroCategory::where('is_active', true)
                ->orderBy('position')
                ->get(['id', 'name', 'slug', 'abbr', 'image'])
                ->toArray();
        });

        return response()->json($data);
    }
}
