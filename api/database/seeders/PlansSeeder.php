<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name'                    => 'Vitrine',
                'slug'                    => 'vitrine',
                'price_month_cents'       => 0,
                'price_year_cents'        => 0,
                'commission_rate'         => 18.00,
                'max_active_listings'     => 10,
                'included_boosts_per_cycle' => 0,
                'authentication_quota'    => 0,
                'withdrawal_min_cents'    => 5000,
                'withdrawal_frequency'    => 'weekly',
                'features'                => [
                    'Até 10 anúncios ativos',
                    'Comissão de 18%',
                    'Saque semanal (mín. R$50)',
                ],
                'is_active' => true,
                'position'  => 1,
            ],
            [
                'name'                    => 'Pró',
                'slug'                    => 'pro',
                'price_month_cents'       => 4990,
                'price_year_cents'        => 47900,
                'commission_rate'         => 13.00,
                'max_active_listings'     => 50,
                'included_boosts_per_cycle' => 5,
                'authentication_quota'    => 3,
                'withdrawal_min_cents'    => 2000,
                'withdrawal_frequency'    => 'twice_weekly',
                'features'                => [
                    'Até 50 anúncios ativos',
                    'Comissão de 13%',
                    '5 destaques/mês incluídos',
                    '3 autenticações/mês incluídas',
                    'Saque 2×/semana (mín. R$20)',
                    'Cupons próprios',
                ],
                'is_active' => true,
                'position'  => 2,
            ],
            [
                'name'                    => 'Atelier',
                'slug'                    => 'atelier',
                'price_month_cents'       => 14990,
                'price_year_cents'        => 143900,
                'commission_rate'         => 9.00,
                'max_active_listings'     => null,
                'included_boosts_per_cycle' => 20,
                'authentication_quota'    => 10,
                'withdrawal_min_cents'    => 1000,
                'withdrawal_frequency'    => 'on_demand',
                'features'                => [
                    'Anúncios ilimitados',
                    'Comissão de 9%',
                    '20 destaques/mês incluídos',
                    '10 autenticações/mês incluídas',
                    'Saque sob demanda (mín. R$10)',
                    'Cupons próprios',
                    'Página de loja personalizada',
                    'Suporte prioritário',
                ],
                'is_active' => true,
                'position'  => 3,
            ],
        ];

        foreach ($plans as $data) {
            Plan::updateOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
