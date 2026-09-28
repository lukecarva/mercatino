<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<SellerProfile>
 */
class SellerProfileFactory extends Factory
{
    protected $model = SellerProfile::class;

    public function definition(): array
    {
        // slug é gerado automaticamente a partir de store_name (Spatie HasSlug).
        return [
            'user_id'                  => User::factory(),
            'plan_id'                  => Plan::query()->inRandomOrder()->value('id'),
            'store_name'               => fake()->unique()->company(),
            'bio'                      => fake()->sentence(14),
            'document'                 => fake()->numerify('###########'),
            'identity_status'          => 'verified',
            'identity_verified_at'     => now(),
            'seller_terms_accepted_at' => now(),
            'rating_avg'               => 0,
            'rating_count'             => 0,
        ];
    }

    /**
     * Mantém o invariante de produção: todo perfil de vendedor implica o papel
     * 'seller' (em produção, BecomeSeller cria perfil e papel na mesma transação).
     */
    public function configure(): static
    {
        return $this->afterCreating(function (SellerProfile $seller): void {
            Role::findOrCreate('seller', 'web');
            $seller->user?->assignRole('seller');
        });
    }

    public function plan(string $slug): static
    {
        return $this->state(fn () => [
            'plan_id' => Plan::where('slug', $slug)->value('id'),
        ]);
    }
}
