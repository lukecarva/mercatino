<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Filament\Resources\ProductResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';
    protected static ?string $title = 'Anúncios (vendedor)';

    private static array $statusLabels = [
        'draft'          => 'Rascunho',
        'pending_review' => 'Em análise',
        'active'         => 'Ativo',
        'paused'         => 'Pausado',
        'sold'           => 'Vendido',
        'rejected'       => 'Reprovado',
        'suspended'      => 'Suspenso',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\ImageColumn::make('thumb_url')
                    ->label('')
                    ->width(48)
                    ->height(48),
                Tables\Columns\TextColumn::make('title')
                    ->label('Título')
                    ->limit(35)
                    ->searchable(),
                Tables\Columns\TextColumn::make('price_cents')
                    ->label('Preço')
                    ->formatStateUsing(fn ($state) => 'R$ ' . number_format($state / 100, 2, ',', '.')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'active'         => 'success',
                        'pending_review' => 'warning',
                        'sold'           => 'primary',
                        'rejected', 'suspended' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => self::$statusLabels[$state] ?? $state),
                Tables\Columns\TextColumn::make('view_count')
                    ->label('Visitas')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->label('Editar')
                    ->icon('heroicon-o-pencil')
                    ->url(fn ($record) => ProductResource::getUrl('edit', ['record' => $record])),
            ])
            ->bulkActions([]);
    }
}
