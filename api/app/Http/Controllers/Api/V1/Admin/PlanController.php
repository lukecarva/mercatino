<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\PlanResource;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlanController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PlanResource::collection(Plan::orderBy('position')->get());
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        $data = $request->validate([
            'name'                      => ['sometimes', 'string', 'max:100'],
            'price_month_cents'         => ['sometimes', 'integer', 'min:0'],
            'price_year_cents'          => ['sometimes', 'integer', 'min:0'],
            'commission_rate'           => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'max_active_listings'       => ['nullable', 'integer', 'min:1'],
            'included_boosts_per_cycle' => ['sometimes', 'integer', 'min:0'],
            'authentication_quota'      => ['sometimes', 'integer', 'min:0'],
            'withdrawal_min_cents'      => ['sometimes', 'integer', 'min:0'],
            'withdrawal_frequency'      => ['sometimes', 'in:weekly,twice_weekly,on_demand'],
            'features'                  => ['sometimes', 'array'],
            'is_active'                 => ['sometimes', 'boolean'],
            'position'                  => ['sometimes', 'integer', 'min:1'],
        ]);

        $plan->update($data);

        // Invalida cache público
        \Illuminate\Support\Facades\Cache::forget('plans:active');

        return PlanResource::make($plan)->response();
    }
}
