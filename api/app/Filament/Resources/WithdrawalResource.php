<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WithdrawalResource\Pages;
use App\Models\Withdrawal;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class WithdrawalResource extends Resource
{
    protected static ?string $model = Withdrawal::class;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-arrow-up-tray';
    protected static ?string $navigationLabel = 'Saques';
    protected static ?string $modelLabel = 'Saque';
    protected static ?string $pluralModelLabel = 'Saques';
    protected static \UnitEnum|string|null $navigationGroup = 'Financeiro';
    protected static ?int    $navigationSort = 5;

    private static array $statusLabels = [
        'pending'    => 'Pendente',
        'processing' => 'Processando',
        'completed'  => 'Concluído',
        'failed'     => 'Falhou',
    ];

    private static function fmtCents(int $cents): string
    {
        return 'R$ ' . number_format($cents / 100, 2, ',', '.');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('seller.store_name')
                    ->label('Loja')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('amount_cents')
                    ->label('Valor')
                    ->formatStateUsing(fn ($state) => self::fmtCents($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'pending'    => 'warning',
                        'processing' => 'primary',
                        'completed'  => 'success',
                        'failed'     => 'danger',
                        default      => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => self::$statusLabels[$state] ?? $state),

                Tables\Columns\TextColumn::make('pix_key')
                    ->label('Chave Pix')
                    ->copyable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('pix_key_type')
                    ->label('Tipo')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'cpf'    => 'CPF',
                        'cnpj'   => 'CNPJ',
                        'phone'  => 'Telefone',
                        'email'  => 'E-mail',
                        'random' => 'Aleatória',
                        default  => $state,
                    })
                    ->toggleable(),

                Tables\Columns\TextColumn::make('failure_reason')
                    ->label('Motivo da falha')
                    ->default('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('processed_at')
                    ->label('Processado em')
                    ->dateTime('d/m/Y H:i')
                    ->default('—')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Solicitado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::$statusLabels),

                Tables\Filters\Filter::make('pending_only')
                    ->label('Apenas pendentes')
                    ->query(fn ($query) => $query->whereIn('status', ['pending', 'processing'])),
            ])
            ->actions([
                // pending → processing
                Actions\Action::make('process')
                    ->label('Processar')
                    ->icon('heroicon-o-play')
                    ->color('primary')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalDescription('Marcar este saque como em processamento. Confirma?')
                    ->action(fn ($record) => $record->update(['status' => 'processing'])),

                // processing → completed
                Actions\Action::make('confirm')
                    ->label('Confirmar pagamento')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'processing')
                    ->requiresConfirmation()
                    ->modalDescription('Confirmar que o pagamento foi realizado com sucesso. Confirma?')
                    ->action(fn ($record) => $record->update([
                        'status'       => 'completed',
                        'processed_at' => now(),
                    ])),

                // pending/processing → failed
                Actions\Action::make('fail')
                    ->label('Marcar falha')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->status, ['pending', 'processing']))
                    ->form([
                        Forms\Components\Textarea::make('failure_reason')
                            ->label('Motivo da falha')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn ($record, array $data) => $record->update([
                        'status'         => 'failed',
                        'failure_reason' => $data['failure_reason'],
                    ])),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWithdrawals::route('/'),
        ];
    }
}
