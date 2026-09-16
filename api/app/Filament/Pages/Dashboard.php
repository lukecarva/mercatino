<?php

namespace App\Filament\Pages;

use App\Models\Dispute;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Withdrawal;

class Dashboard extends \Filament\Pages\Dashboard
{
    protected string $view = 'filament.pages.dashboard';

    public array $stats = [];
    public array $recentOrders = [];

    public function mount(): void
    {
        $now        = now();
        $monthStart = $now->copy()->startOfMonth();

        $this->stats = [
            [
                'label' => 'Usuários',
                'value' => User::count(),
                'desc'  => User::whereDate('created_at', '>=', $now->copy()->subDays(7))->count() . ' novos esta semana',
                'icon'  => '👤',
                'color' => '#3b82f6',
            ],
            [
                'label' => 'Vendedores',
                'value' => \App\Models\SellerProfile::count(),
                'desc'  => 'Perfis de vendedor ativos',
                'icon'  => '🏪',
                'color' => '#8b5cf6',
            ],
            [
                'label' => 'Anúncios ativos',
                'value' => Product::where('status', 'active')->count(),
                'desc'  => Product::where('status', 'pending_review')->count() . ' aguardando revisão',
                'icon'  => '🏷️',
                'color' => '#10b981',
            ],
            [
                'label' => 'Pedidos (mês)',
                'value' => Order::where('created_at', '>=', $monthStart)->count(),
                'desc'  => 'Total: ' . Order::count(),
                'icon'  => '📦',
                'color' => '#f59e0b',
            ],
            [
                'label' => 'Disputas abertas',
                'value' => Dispute::whereIn('status', ['open', 'reviewing'])->count(),
                'desc'  => Dispute::where('status', 'open')->count() . ' aguardando análise',
                'icon'  => '⚖️',
                'color' => '#ef4444',
            ],
            [
                'label' => 'Avaliações sinalizadas',
                'value' => Review::where('is_flagged', true)->whereNull('removed_at')->count(),
                'desc'  => 'Pendentes de revisão',
                'icon'  => '⚑',
                'color' => '#f97316',
            ],
            [
                'label' => 'Saques pendentes',
                'value' => Withdrawal::whereIn('status', ['pending', 'processing'])->count(),
                'desc'  => 'R$ ' . number_format(Withdrawal::whereIn('status', ['pending', 'processing'])->sum('amount_cents') / 100, 2, ',', '.'),
                'icon'  => '⬆',
                'color' => '#06b6d4',
            ],
            [
                'label' => 'GMV do mês',
                'value' => 'R$ ' . number_format(
                    Order::whereIn('status', ['completed', 'paid'])->where('created_at', '>=', $monthStart)->sum('total_cents') / 100,
                    2, ',', '.'
                ),
                'desc'  => 'Pedidos concluídos em ' . $now->translatedFormat('F'),
                'icon'  => '💰',
                'color' => '#22c55e',
            ],
        ];

        $this->recentOrders = Order::with(['buyer', 'subOrders.seller'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn ($o) => [
                'id'     => '#' . $o->id,
                'buyer'  => $o->buyer?->name ?? '—',
                'seller' => $o->subOrders
                    ->map(fn ($so) => $so->seller?->store_name)
                    ->filter()->unique()->join(', ') ?: '—',
                'total'  => 'R$ ' . number_format($o->total_cents / 100, 2, ',', '.'),
                'status' => $o->status,
                'date'   => $o->created_at->format('d/m H:i'),
            ])
            ->toArray();
    }
}
