<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\PlanResource;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class PublicPlanController extends Controller
{
    public function index(): JsonResponse
    {
        $json = Cache::remember('plans:active', 600, function () {
            return PlanResource::collection(
                Plan::where('is_active', true)->orderBy('position')->get()
            )->toJson();
        });

        return response()->json(json_decode($json, true));
    }
}
