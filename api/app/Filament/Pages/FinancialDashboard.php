<?php

namespace App\Filament\Pages;

use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\SubOrder;
use App\Models\Withdrawal;
use Filament\Pages\Page;

class FinancialDashboard extends Page
{
    protected static \BackedEnum|string|null $navigationIcon      = 'heroicon-o-banknotes';
    protected static \UnitEnum|string|null   $navigationGroup     = 'Financeiro';
    protected static ?string                 $navigationLabel     = 'Visão Geral';
    protected static ?string                 $title               = 'Dashboard Financeiro';
    protected static ?int                    $navigationSort      = 4;

    protected string $view = 'filament.pages.financial-dashboard';

    // KPIs computados no mount e expostos ao blade via getViewData()
    public array $stats = [];

    public function mount(): void
    {
        $now        = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd   = $now->copy()->endOfMonth();

        // GMV do mês (pedidos concluídos)
        $gmvMonth = Order::whereIn('status', ['completed', 'paid'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('total_cents');

        // GMV total (all time)
        $gmvTotal = Order::whereIn('status', ['completed', 'paid'])->sum('total_cents');

        // Comissão arrecadada no mês
        $commissionMonth = SubOrder::where('status', 'completed')
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->sum('commission_cents');

        // Saldo retido total (créditos − débitos do ledger)
        $credits = LedgerEntry::where('type', 'like', '%credit%')->sum('amount_cents');
        $debits  = LedgerEntry::where('type', 'like', '%debit%')->sum('amount_cents');
        $held    = max(0, $credits - $debits);

        // Saques pendentes
        $pendingWithdrawals = Withdrawal::whereIn('status', ['pending', 'processing'])
            ->sum('amount_cents');

        // Saques concluídos (total sacado)
        $completedWithdrawals = Withdrawal::where('status', 'completed')->sum('amount_cents');

        $this->stats = [
            [
                'label' => 'GMV do mês',
                'value' => self::fmt($gmvMonth),
                'desc'  => 'Pedidos concluídos em ' . $now->translatedFormat('F/Y'),
                'icon'  => '↗',
                'color' => 'green',
            ],
            [
                'label' => 'GMV total',
                'value' => self::fmt($gmvTotal),
                'desc'  => 'Desde o início da plataforma',
                'icon'  => '₿',
                'color' => 'blue',
            ],
            [
                'label' => 'Comissão (mês)',
                'value' => self::fmt($commissionMonth),
                'desc'  => 'Receita da plataforma este mês',
                'icon'  => '%',
                'color' => 'purple',
            ],
            [
                'label' => 'Saldo retido',
                'value' => self::fmt($held),
                'desc'  => 'Aguardando liberação aos vendedores',
                'icon'  => '⏳',
                'color' => 'yellow',
            ],
            [
                'label' => 'Saques pendentes',
                'value' => self::fmt($pendingWithdrawals),
                'desc'  => 'Pending + processing',
                'icon'  => '⬆',
                'color' => 'orange',
            ],
            [
                'label' => 'Total sacado',
                'value' => self::fmt($completedWithdrawals),
                'desc'  => 'Saques concluídos (all time)',
                'icon'  => '✓',
                'color' => 'gray',
            ],
        ];
    }

    private static function fmt(int $cents): string
    {
        return 'R$ ' . number_format($cents / 100, 2, ',', '.');
    }
}
