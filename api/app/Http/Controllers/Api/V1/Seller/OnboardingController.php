<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Actions\Seller\BecomeSeller;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Seller\OnboardingRequest;
use App\Http\Resources\SellerProfileResource;
use Illuminate\Http\JsonResponse;

class OnboardingController extends Controller
{
    public function __invoke(OnboardingRequest $request, BecomeSeller $action): JsonResponse
    {
        $seller = $action->execute(auth()->user(), $request->validated());

        return SellerProfileResource::make($seller)
            ->response()
            ->setStatusCode(201);
    }
}
