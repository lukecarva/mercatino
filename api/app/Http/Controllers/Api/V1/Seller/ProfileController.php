<?php

namespace App\Http\Controllers\Api\V1\Seller;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    /** GET /seller/profile */
    public function show(Request $request): JsonResponse
    {
        $seller = $request->user()->sellerProfile()->with('plan')->firstOrFail();

        return response()->json(['data' => $this->serialize($seller)]);
    }

    /** PATCH /seller/profile */
    public function update(Request $request): JsonResponse
    {
        $seller = $request->user()->sellerProfile()->firstOrFail();

        $data = $request->validate([
            'store_name'  => ['sometimes', 'string', 'max:100',
                              "unique:seller_profiles,store_name,{$seller->id}"],
            'bio'         => ['nullable', 'string', 'max:2000'],
            // mimes explícito: a regra 'image' sozinha aceita SVG (vetor de XSS).
            'logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],   // 2 MB
            'banner'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],   // 4 MB
            'remove_logo'   => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ], [
            'store_name.unique' => 'Este nome de loja já está em uso. Escolha outro.',
        ]);

        // Logo upload
        if ($request->hasFile('logo')) {
            if ($seller->logo) {
                Storage::disk('public')->delete($seller->logo);
            }
            $data['logo'] = $request->file('logo')
                ->store("sellers/{$seller->id}/logo", 'public');
        } elseif ($request->boolean('remove_logo')) {
            if ($seller->logo) {
                Storage::disk('public')->delete($seller->logo);
            }
            $data['logo'] = null;
        }

        // Banner upload
        if ($request->hasFile('banner')) {
            if ($seller->banner) {
                Storage::disk('public')->delete($seller->banner);
            }
            $data['banner'] = $request->file('banner')
                ->store("sellers/{$seller->id}/banner", 'public');
        } elseif ($request->boolean('remove_banner')) {
            if ($seller->banner) {
                Storage::disk('public')->delete($seller->banner);
            }
            $data['banner'] = null;
        }

        // If store_name changed, regenerate slug
        if (isset($data['store_name']) && $data['store_name'] !== $seller->store_name) {
            $data['slug'] = Str::slug($data['store_name']);
            // Ensure uniqueness
            $base  = $data['slug'];
            $count = 1;
            while (
                \App\Models\SellerProfile::where('slug', $data['slug'])
                    ->where('id', '!=', $seller->id)
                    ->exists()
            ) {
                $data['slug'] = "{$base}-{$count}";
                $count++;
            }
        }

        $seller->update(array_filter($data, fn($v) => $v !== null || in_array($v, [null], true)));
        $seller->load('plan');

        return response()->json(['data' => $this->serialize($seller)]);
    }

    private function serialize(\App\Models\SellerProfile $seller): array
    {
        $disk = Storage::disk('public');

        return [
            'id'         => $seller->id,
            'store_name' => $seller->store_name,
            'slug'       => $seller->slug,
            'bio'        => $seller->bio,
            'logo'       => $seller->logo ? $disk->url($seller->logo) : null,
            'banner'     => $seller->banner ? $disk->url($seller->banner) : null,
            'plan'       => $seller->plan?->only(['id', 'name', 'slug']),
            'identity_status' => $seller->identity_status,
            'rating_avg'      => $seller->rating_avg,
            'rating_count'    => $seller->rating_count,
        ];
    }
}
