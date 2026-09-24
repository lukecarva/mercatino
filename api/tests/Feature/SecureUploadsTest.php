<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dispute;
use App\Models\Product;
use App\Models\ProductAuthenticityProof;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecureUploadsTest extends TestCase
{
    use RefreshDatabase;

    private function activeProduct(SellerProfile $seller): Product
    {
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-' . Str::random(6), 'is_active' => true]);

        return Product::factory()->create([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'brand_id'    => null,
            'status'      => 'active',
        ]);
    }

    public function test_authenticity_proof_goes_to_private_disk_and_needs_signed_url(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $seller  = SellerProfile::factory()->create();
        $product = $this->activeProduct($seller);
        Sanctum::actingAs($seller->user);

        $res = $this->postJson("/api/v1/seller/products/{$product->id}/proofs", [
            'type'  => 'invoice',
            'image' => UploadedFile::fake()->image('nota.jpg'),
        ])->assertCreated();

        $proof = ProductAuthenticityProof::firstOrFail();

        // Arquivo no disco privado, não no público.
        Storage::disk('local')->assertExists($proof->path);
        Storage::disk('public')->assertMissing($proof->path);

        // URL é assinada e funciona; sem assinatura é rejeitada.
        $url = $res->json('data.url');
        $this->assertStringContainsString('signature=', $url);
        $this->get($url)->assertOk();
        $this->get(strtok($url, '?'))->assertForbidden();
    }

    public function test_dispute_evidence_goes_to_private_disk_and_needs_signed_url(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $buyer  = User::factory()->create();
        $seller = User::factory()->create();
        $dispute = Dispute::create([
            'buyer_id'    => $buyer->id,
            'seller_id'   => $seller->id,
            'reason'      => 'Produto não recebido',
            'description' => 'Não chegou.',
            'status'      => 'open',
        ]);

        Sanctum::actingAs($buyer);

        $res = $this->postJson("/api/v1/disputes/{$dispute->id}/evidence", [
            'file' => UploadedFile::fake()->image('print.jpg'),
        ])->assertCreated();

        $path = \App\Models\DisputeEvidence::firstOrFail()->path;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);

        $url = $res->json('url');
        $this->assertStringContainsString('signature=', $url);
        $this->get($url)->assertOk();
        $this->get(strtok($url, '?'))->assertForbidden();
    }

    public function test_profile_rejects_svg_logo(): void
    {
        Storage::fake('public');

        $seller = SellerProfile::factory()->create();
        Sanctum::actingAs($seller->user);

        $this->patchJson('/api/v1/seller/profile', [
            'logo' => UploadedFile::fake()->create('evil.svg', 8, 'image/svg+xml'),
        ])->assertStatus(422);
    }
}
