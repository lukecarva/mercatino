<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages;
use App\Models\Review;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static \BackedEnum|string|null  $navigationIcon  = 'heroicon-o-star';
    protected static \UnitEnum|string|null    $navigationGroup = 'Qualidade';
    protected static ?string                  $navigationLabel = 'Avaliações';
    protected static ?string                  $modelLabel      = 'Avaliação';
    protected static ?string                  $pluralModelLabel = 'Avaliações';
    protected static ?int                     $navigationSort  = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('rating')
                    ->label('Nota')
                    ->formatStateUsing(fn ($state) => str_repeat('★', $state) . str_repeat('☆', 5 - $state))
                    ->badge()
                    ->color(fn ($state) => match (true) {
                        $state >= 5  => 'success',
                        $state >= 3  => 'primary',
                        $state >= 2  => 'warning',
                        default      => 'danger',
                    })
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_flagged')
                    ->label('⚑')
                    ->boolean()
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->trueIcon('heroicon-o-flag')
                    ->falseIcon('heroicon-o-flag'),

                Tables\Columns\TextColumn::make('comment')
                    ->label('Comentário')
                    ->limit(60)
                    ->tooltip(fn ($record) => $record->comment),

                Tables\Columns\TextColumn::make('buyer.name')
                    ->label('Comprador')
                    ->searchable(),

                Tables\Columns\TextColumn::make('seller.store_name')
                    ->label('Loja')
                    ->searchable(),

                Tables\Columns\TextColumn::make('product.title')
                    ->label('Produto')
                    ->limit(30)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('removed_at')
                    ->label('Removida em')
                    ->dateTime('d/m/Y H:i')
                    ->default('—')
                    ->color('danger')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('rating')
                    ->label('Nota')
                    ->options([1 => '1★', 2 => '2★', 3 => '3★', 4 => '4★', 5 => '5★']),

                Tables\Filters\Filter::make('flagged')
                    ->label('Sinalizadas')
                    ->query(fn ($query) => $query->where('is_flagged', true)),

                Tables\Filters\Filter::make('removed')
                    ->label('Removidas')
                    ->query(fn ($query) => $query->whereNotNull('removed_at')),

                Tables\Filters\Filter::make('active')
                    ->label('Ativas')
                    ->query(fn ($query) => $query->whereNull('removed_at'))
                    ->default(),
            ])
            ->actions([
                // Sinalizar / dessinalizar
                Actions\Action::make('flag')
                    ->label('Sinalizar')
                    ->icon('heroicon-o-flag')
                    ->color('warning')
                    ->visible(fn ($record) => ! $record->is_flagged && is_null($record->removed_at))
                    ->action(fn ($record) => $record->update(['is_flagged' => true])),

                Actions\Action::make('unflag')
                    ->label('Remover sinalização')
                    ->icon('heroicon-o-flag')
                    ->color('gray')
                    ->visible(fn ($record) => $record->is_flagged && is_null($record->removed_at))
                    ->action(fn ($record) => $record->update(['is_flagged' => false])),

                // Remover avaliação
                Actions\Action::make('remove')
                    ->label('Remover')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn ($record) => is_null($record->removed_at))
                    ->form([
                        Forms\Components\Textarea::make('removal_reason')
                            ->label('Motivo da remoção')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn ($record, array $data) => $record->update([
                        'removed_at'     => now(),
                        'removal_reason' => $data['removal_reason'],
                        'is_flagged'     => false,
                    ])),

                // Restaurar avaliação removida
                Actions\Action::make('restore')
                    ->label('Restaurar')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->visible(fn ($record) => ! is_null($record->removed_at))
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update([
                        'removed_at'     => null,
                        'removal_reason' => null,
                    ])),
            ])
            ->bulkActions([
                Actions\BulkAction::make('bulk_remove')
                    ->label('Remover selecionadas')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn ($records) => $records->each->update([
                        'removed_at'     => now(),
                        'removal_reason' => 'Remoção em lote pelo admin.',
                    ])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReviews::route('/'),
        ];
    }
}
