<?php

namespace App\Actions\Product;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SellerProfile;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateProduct
{
    public function execute(SellerProfile $seller, array $data): Product
    {
        $this->checkPlanLimits($seller);

        $imagePaths = $data['image_paths'] ?? [];
        unset($data['image_paths']);

        $product = Product::create([
            ...$data,
            'seller_id' => $seller->id,
            'status'    => $data['status'] ?? 'draft',
        ]);

        foreach ($imagePaths as $order => $path) {
            ProductImage::create([
                'product_id' => $product->id,
                'path'       => $path,
                'order'      => $order,
            ]);
        }

        return $product->load(['category', 'brand', 'images']);
    }

    private function checkPlanLimits(SellerProfile $seller): void
    {
        $plan = $seller->plan;

        if (!$plan || $plan->max_active_listings === null) {
            return;
        }

        $activeCount = Product::where('seller_id', $seller->id)
            ->whereIn('status', ['active', 'draft'])
            ->count();

        if ($activeCount >= $plan->max_active_listings) {
            throw new HttpResponseException(
                response()->json([
                    'message'    => 'Limite de anúncios do seu plano atingido.',
                    'error'      => 'upgrade_required',
                    'upgrade_to' => 'pro',
                ], 403)
            );
        }
    }
}
