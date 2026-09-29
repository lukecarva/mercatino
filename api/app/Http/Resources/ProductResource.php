<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imgs        = $this->images;
        $firstImage  = $imgs->first();
        $secondImage = $imgs->count() > 1 ? $imgs->get(1) : null;

        $firstUrl  = $firstImage  ? (str_starts_with($firstImage->path,  'http') ? $firstImage->path  : asset('storage/' . $firstImage->path))  : null;
        $secondUrl = $secondImage ? (str_starts_with($secondImage->path, 'http') ? $secondImage->path : asset('storage/' . $secondImage->path)) : null;

        // Motivos de moderação visíveis só ao dono do anúncio ou a um admin.
        $viewer           = auth()->user();
        $canSeeModeration = $viewer !== null && (
            $viewer->hasRole('admin') || $viewer->sellerProfile?->id === $this->seller_id
        );

        return [
            'id'                     => $this->id,
            'slug'                   => $this->slug,
            'title'                  => $this->title,
            'description'            => $this->description,
            'condition'              => $this->condition,
            'condition_label'        => $this->conditionLabel(),
            // Valores em centavos (nomes canônicos da API)
            'price_cents'            => $this->price_cents,
            'compare_at_price_cents' => $this->compare_at_price_cents,
            // Aliases usados pelo frontend
            'price'                  => $this->price_cents,
            'original_price'         => $this->compare_at_price_cents,
            'size'                   => $this->size,
            'color'                  => $this->color,
            'status'                 => $this->status,
            'status_label'           => $this->statusLabel(),
            $this->mergeWhen($canSeeModeration, [
                'rejection_reason'   => $this->rejection_reason,
                'suspension_reason'  => $this->suspension_reason,
            ]),
            'is_boosted'             => $this->is_boosted,
            'view_count'             => $this->view_count,
            // Aliases de imagem usados pelo ProductCard
            'cover_image'            => $firstUrl,
            'second_image'           => $secondUrl,
            'main_image'             => $firstUrl,   // compat
            'images'                 => ProductImageResource::collection($this->whenLoaded('images')),
            'seller'                 => new SellerProfileResource($this->whenLoaded('seller')),
            'category'               => new CategoryResource($this->whenLoaded('category')),
            'brand'                  => new BrandResource($this->whenLoaded('brand')),
            'is_favorited'           => $this->when(
                auth()->check(),
                fn () => $this->favoritedBy->contains(auth()->id())
            ),
            'created_at'             => $this->created_at->toISOString(),
        ];
    }

    private function statusLabel(): ?string
    {
        return match ($this->status) {
            'draft'          => 'Rascunho',
            'pending_review' => 'Em análise',
            'active'         => 'Ativo',
            'paused'         => 'Pausado',
            'sold'           => 'Vendido',
            'rejected'       => 'Reprovado',
            'suspended'      => 'Suspenso',
            default          => $this->status,
        };
    }

    private function conditionLabel(): ?string
    {
        if ($this->condition === null) return null;
        return match ($this->condition) {
            'new_tag'   => 'Novo com etiqueta',
            'new'       => 'Novo',
            'like_new'  => 'Seminovo',
            'very_good' => 'Muito bom',
            'good'      => 'Bom estado',
            'fair'      => 'Usado',
            default     => $this->condition,
        };
    }
}
