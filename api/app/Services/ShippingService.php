<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Fonte única da verdade para fretes.
 *
 * Stub (substituir por integração real, ex. Melhor Envio). O ponto crítico de
 * segurança: o preço do frete é determinado AQUI, no servidor, a partir do id
 * da opção — nunca aceito do cliente, evitando manipulação do total do pedido.
 */
class ShippingService
{
    /** Tabela canônica de opções de frete (id => dados). */
    public const OPTIONS = [
        'pac'   => ['name' => 'PAC (Correios)',   'price_cents' => 1490, 'days' => '7-12 dias úteis'],
        'sedex' => ['name' => 'SEDEX (Correios)', 'price_cents' => 2990, 'days' => '2-5 dias úteis'],
    ];

    /** Opções de frete por vendedor (estrutura devolvida pela cotação). */
    public function optionsFor(array $sellerIds): array
    {
        $options = $this->options();

        return collect($sellerIds)
            ->mapWithKeys(fn ($sellerId) => [$sellerId => $options])
            ->all();
    }

    /** Lista plana de opções com o id embutido. */
    public function options(): array
    {
        return collect(self::OPTIONS)
            ->map(fn (array $opt, string $id) => ['id' => $id] + $opt)
            ->values()
            ->all();
    }

    /** Preço (centavos) de uma opção pelo id; null se desconhecida. */
    public function priceForOption(?string $optionId): ?int
    {
        return self::OPTIONS[$optionId]['price_cents'] ?? null;
    }
}
