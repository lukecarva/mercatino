<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';
    protected static ?string $title = 'Pedidos (compras)';

    private static array $statusLabels = [
        'awaiting_payment' => 'Aguardando pagamento',
        'preparing'        => 'Preparando',
        'shipped'          => 'Enviado',
        'delivered'        => 'Entregue',
        'completed'        => 'Concluído',
        'cancelled'        => 'Cancelado',
        'disputed'         => 'Em disputa',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_cents')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'R$ ' . number_format($state / 100, 2, ',', '.'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'awaiting_payment' => 'warning',
                        'preparing'        => 'primary',
                        'shipped'          => 'info',
                        'delivered', 'completed' => 'success',
                        'cancelled', 'disputed'  => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => self::$statusLabels[$state] ?? $state),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Pagamento')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
