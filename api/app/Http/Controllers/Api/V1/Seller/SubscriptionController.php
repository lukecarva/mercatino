<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Seller\UpgradeSubscriptionRequest;
use App\Http\Resources\SellerInvoiceResource;
use App\Http\Resources\SubscriptionResource;
use App\Models\Plan;
use App\Models\SellerInvoice;
use App\Models\SellerSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubscriptionController extends Controller
{
    public function show(): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $subscription = SellerSubscription::with('plan')
            ->where('seller_id', $seller->id)
            ->latest()
            ->firstOrFail();

        return SubscriptionResource::make($subscription)->response();
    }

    public function upgrade(UpgradeSubscriptionRequest $request): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $plan = Plan::where('slug', $request->plan_slug)->firstOrFail();

        $subscription = SellerSubscription::where('seller_id', $seller->id)->latest()->first();

        if ($subscription) {
            $subscription->update([
                'plan_id'            => $plan->id,
                'billing_cycle'      => $request->billing_cycle,
                'status'             => 'active',
                'current_period_end' => now()->addMonth(),
            ]);
        } else {
            $subscription = SellerSubscription::create([
                'seller_id'          => $seller->id,
                'plan_id'            => $plan->id,
                'status'             => 'active',
                'billing_cycle'      => $request->billing_cycle,
                'started_at'         => now(),
                'current_period_end' => now()->addMonth(),
            ]);
        }

        $seller->update(['plan_id' => $plan->id]);

        return SubscriptionResource::make($subscription->load('plan'))->response();
    }

    public function cancel(): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $subscription = SellerSubscription::where('seller_id', $seller->id)
            ->whereIn('status', ['active', 'trialing'])
            ->latest()
            ->firstOrFail();

        $subscription->update([
            'status'      => 'canceled',
            'canceled_at' => now(),
        ]);

        return response()->json(['message' => 'Assinatura cancelada.']);
    }

    public function invoices(): AnonymousResourceCollection
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $invoices = SellerInvoice::where('seller_id', $seller->id)
            ->latest()
            ->paginate(15);

        return SellerInvoiceResource::collection($invoices);
    }
}
