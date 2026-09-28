<x-filament-panels::page>

@php
$card  = 'background:#fff;border-radius:10px;padding:1.25rem 1rem;box-shadow:0 1px 3px rgba(0,0,0,.08);border:1px solid rgba(0,0,0,.06);display:flex;flex-direction:column;gap:.35rem;';
$muted = 'font-size:.72rem;color:#9ca3af;';
@endphp

{{-- KPI Grid --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:1rem;margin-bottom:1.5rem;">
    @foreach ($this->stats as $stat)
    <div style="{{ $card }}">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;">
                {{ $stat['label'] }}
            </span>
            <span style="font-size:1.1rem;">{{ $stat['icon'] }}</span>
        </div>
        <div style="font-size:1.5rem;font-weight:700;color:{{ $stat['color'] }};line-height:1.2;">
            {{ $stat['value'] }}
        </div>
        <div style="{{ $muted }}">{{ $stat['desc'] }}</div>
    </div>
    @endforeach
</div>

{{-- Pedidos recentes --}}
@if(count($this->recentOrders))
<div style="background:#fff;border-radius:10px;padding:1.25rem;box-shadow:0 1px 3px rgba(0,0,0,.08);border:1px solid rgba(0,0,0,.06);">
    <h3 style="font-size:.9rem;font-weight:700;color:#111827;margin:0 0 1rem;padding-bottom:.5rem;border-bottom:1px solid #f3f4f6;">
        📋 Pedidos recentes
    </h3>
    <table style="width:100%;border-collapse:collapse;font-size:.8rem;">
        <thead>
            <tr style="color:#6b7280;text-align:left;">
                <th style="padding:.4rem .5rem;font-weight:600;">#</th>
                <th style="padding:.4rem .5rem;font-weight:600;">Comprador</th>
                <th style="padding:.4rem .5rem;font-weight:600;">Vendedor(es)</th>
                <th style="padding:.4rem .5rem;font-weight:600;">Total</th>
                <th style="padding:.4rem .5rem;font-weight:600;">Status</th>
                <th style="padding:.4rem .5rem;font-weight:600;">Data</th>
            </tr>
        </thead>
        <tbody>
            @foreach($this->recentOrders as $order)
            @php
            $statusColor = match($order['status']) {
                'completed'        => '#22c55e',
                'paid','preparing' => '#3b82f6',
                'cancelled'        => '#ef4444',
                'disputed'         => '#f97316',
                default            => '#9ca3af',
            };
            $statusLabel = match($order['status']) {
                'awaiting_payment' => 'Aguardando pgto',
                'paid'             => 'Pago',
                'preparing'        => 'Preparando',
                'shipped'          => 'Enviado',
                'delivered'        => 'Entregue',
                'completed'        => 'Concluído',
                'cancelled'        => 'Cancelado',
                'disputed'         => 'Em disputa',
                default            => $order['status'],
            };
            @endphp
            <tr style="border-top:1px solid #f9fafb;">
                <td style="padding:.5rem;font-weight:600;color:#6b7280;">{{ $order['id'] }}</td>
                <td style="padding:.5rem;color:#374151;">{{ $order['buyer'] }}</td>
                <td style="padding:.5rem;color:#374151;">{{ $order['seller'] }}</td>
                <td style="padding:.5rem;color:#374151;">{{ $order['total'] }}</td>
                <td style="padding:.5rem;">
                    <span style="background:{{ $statusColor }}20;color:{{ $statusColor }};padding:.15rem .5rem;border-radius:4px;font-size:.72rem;font-weight:600;">
                        {{ $statusLabel }}
                    </span>
                </td>
                <td style="padding:.5rem;color:#9ca3af;">{{ $order['date'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

</x-filament-panels::page>
