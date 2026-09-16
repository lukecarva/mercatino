<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('force_complete')
                ->label('Forçar conclusão')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn () => in_array($this->record->status, ['delivered', 'shipped']))
                ->requiresConfirmation()
                ->modalDescription('Marcar este pedido como concluído manualmente. Confirma?')
                ->action(function () {
                    $this->record->update(['status' => 'completed']);
                    $this->refreshFormData(['status']);
                }),

            Actions\Action::make('open_dispute')
                ->label('Abrir disputa')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->visible(fn () => ! in_array($this->record->status, ['awaiting_payment', 'cancelled']))
                ->form([
                    Forms\Components\TextInput::make('reason')
                        ->label('Motivo')
                        ->placeholder('Ex.: Produto não recebido, item divergente...')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Textarea::make('description')
                        ->label('Descrição')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data) {
                    $order = $this->record->load('subOrders.seller');

                    if (! \App\Models\Dispute::where('order_id', $order->id)->exists()) {
                        $sellerUserId = $order->subOrders->first()?->seller?->user_id;

                        if ($sellerUserId) {
                            \App\Models\Dispute::create([
                                'order_id'    => $order->id,
                                'buyer_id'    => $order->buyer_id,
                                'seller_id'   => $sellerUserId,
                                'reason'      => $data['reason'],
                                'description' => $data['description'],
                                'status'      => 'open',
                            ]);
                        }
                    }

                    $order->update(['status' => 'disputed']);
                    $this->refreshFormData(['status']);
                }),

            Actions\Action::make('cancel')
                ->label('Cancelar pedido')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn () => in_array($this->record->status, ['awaiting_payment', 'preparing']))
                ->requiresConfirmation()
                ->modalDescription('Cancelar este pedido. Esta ação não pode ser desfeita facilmente. Confirma?')
                ->action(function () {
                    $this->record->update(['status' => 'cancelled']);
                    $this->refreshFormData(['status']);
                }),
        ];
    }
}
