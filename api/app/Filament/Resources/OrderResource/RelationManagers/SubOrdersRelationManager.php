<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Filament\Resources\OrderResource;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SubOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'subOrders';
    protected static ?string $title = 'Sub-pedidos por vendedor';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn ($query) => $query->with('items'))
            ->columns([
                Tables\Columns\TextColumn::make('seller.store_name')
                    ->label('Loja')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('products')
                    ->label('Produto(s)')
                    ->getStateUsing(fn ($record) =>
                        $record->items->map(fn ($i) => $i->title)->join(', ') ?: '—'
                    )
                    ->wrap(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => OrderResource::statusColor($state))
                    ->formatStateUsing(fn ($state) => OrderResource::$statusLabels[$state] ?? $state),

                Tables\Columns\TextColumn::make('subtotal_cents')
                    ->label('Subtotal')
                    ->formatStateUsing(fn ($state) => OrderResource::fmtCents($state)),

                Tables\Columns\TextColumn::make('commission_cents')
                    ->label('Comissão')
                    ->formatStateUsing(fn ($state) => OrderResource::fmtCents($state))
                    ->toggleable(),

                Tables\Columns\TextColumn::make('seller_net_cents')
                    ->label('Repasse líquido')
                    ->formatStateUsing(fn ($state) => OrderResource::fmtCents($state)),

                Tables\Columns\TextColumn::make('tracking_code')
                    ->label('Rastreio')
                    ->default('—')
                    ->copyable(),

                Tables\Columns\TextColumn::make('shipped_at')
                    ->label('Enviado')
                    ->dateTime('d/m/Y')
                    ->default('—'),

                Tables\Columns\TextColumn::make('delivered_at')
                    ->label('Entregue')
                    ->dateTime('d/m/Y')
                    ->default('—'),

                Tables\Columns\TextColumn::make('completed_at')
                    ->label('Concluído')
                    ->dateTime('d/m/Y')
                    ->default('—'),
            ])
            ->headerActions([])
            ->actions([
                // Marcar como enviado (preenche tracking)
                Tables\Actions\Action::make('mark_shipped')
                    ->label('Marcar enviado')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->visible(fn ($record) => $record->status === 'preparing')
                    ->form([
                        Forms\Components\TextInput::make('tracking_code')
                            ->label('Código de rastreio')
                            ->required(),
                        Forms\Components\TextInput::make('tracking_url')
                            ->label('Link de rastreio (opcional)')
                            ->url(),
                    ])
                    ->action(fn ($record, array $data) => $record->update([
                        'status'        => 'shipped',
                        'tracking_code' => $data['tracking_code'],
                        'tracking_url'  => $data['tracking_url'] ?? null,
                        'shipped_at'    => now(),
                    ])),

                // Marcar como entregue
                Tables\Actions\Action::make('mark_delivered')
                    ->label('Marcar entregue')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'shipped')
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update([
                        'status'       => 'delivered',
                        'delivered_at' => now(),
                    ])),
            ])
            ->bulkActions([]);
    }
}
