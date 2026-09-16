<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class LedgerEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'ledgerEntries';
    protected static ?string $title = 'Ledger financeiro';

    private static array $typeLabels = [
        'credit'            => 'Crédito',
        'debit'             => 'Débito',
        'debit_commission'  => 'Comissão',
        'debit_withdrawal'  => 'Saque',
        'credit_refund'     => 'Estorno',
    ];

    private static function fmtCents(int $cents): string
    {
        return 'R$ ' . number_format($cents / 100, 2, ',', '.');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Data')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn ($state) => str_starts_with($state, 'credit') ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => self::$typeLabels[$state] ?? $state),

                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->limit(50),

                Tables\Columns\TextColumn::make('amount_cents')
                    ->label('Valor')
                    ->formatStateUsing(fn ($state, $record) =>
                        (str_starts_with($record->type, 'credit') ? '+' : '−') . ' ' . self::fmtCents(abs($state))
                    )
                    ->color(fn ($record) => str_starts_with($record->type, 'credit') ? 'success' : 'danger'),

                Tables\Columns\TextColumn::make('balance_after_cents')
                    ->label('Saldo após')
                    ->formatStateUsing(fn ($state) => self::fmtCents($state)),
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
