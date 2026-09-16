<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DisputeResource\Pages;
use App\Filament\Resources\DisputeResource\RelationManagers;
use App\Models\Dispute;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class DisputeResource extends Resource
{
    protected static ?string $model = Dispute::class;

    protected static \BackedEnum|string|null $navigationIcon     = 'heroicon-o-scale';
    protected static \UnitEnum|string|null   $navigationGroup    = 'Qualidade';
    protected static ?string                 $navigationLabel    = 'Disputas';
    protected static ?string                 $modelLabel         = 'Disputa';
    protected static ?string                 $pluralModelLabel   = 'Disputas';
    protected static ?int                    $navigationSort     = 7;

    private static array $statusLabels = [
        'open'      => 'Aberta',
        'reviewing' => 'Em análise',
        'resolved'  => 'Resolvida',
        'closed'    => 'Encerrada',
    ];

    private static array $favorLabels = [
        'buyer'  => 'Comprador',
        'seller' => 'Vendedor',
    ];

    // ── Form ─────────────────────────────────────────────────────────────────

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    // ── Infolist (view page) ──────────────────────────────────────────────────

    public static function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Detalhes da disputa')->schema([
                Forms\Components\Placeholder::make('buyer_name')
                    ->label('Comprador')
                    ->content(fn ($record) => $record->buyer?->name ?? '—'),

                Forms\Components\Placeholder::make('seller_name')
                    ->label('Vendedor (parte)')
                    ->content(fn ($record) => $record->seller?->name ?? '—'),

                Forms\Components\Placeholder::make('order_id')
                    ->label('Pedido #')
                    ->content(fn ($record) => $record->order_id ?? '—'),

                Forms\Components\Placeholder::make('reason')
                    ->label('Motivo')
                    ->content(fn ($record) => $record->reason),
            ])->columns(2),

            \Filament\Schemas\Components\Section::make('Descrição')->schema([
                Forms\Components\Placeholder::make('description')
                    ->label('')
                    ->content(fn ($record) => $record->description),
            ]),

            \Filament\Schemas\Components\Section::make('Status & Resolução')->schema([
                Forms\Components\Placeholder::make('status')
                    ->label('Status')
                    ->content(fn ($record) => self::$statusLabels[$record->status] ?? $record->status),

                Forms\Components\Placeholder::make('resolved_in_favor_of')
                    ->label('Resolução em favor de')
                    ->content(fn ($record) => $record->resolved_in_favor_of
                        ? (self::$favorLabels[$record->resolved_in_favor_of] ?? $record->resolved_in_favor_of)
                        : '—'),

                Forms\Components\Placeholder::make('resolved_at')
                    ->label('Resolvida em')
                    ->content(fn ($record) => $record->resolved_at?->format('d/m/Y H:i') ?? '—'),

                Forms\Components\Placeholder::make('created_at')
                    ->label('Aberta em')
                    ->content(fn ($record) => $record->created_at->format('d/m/Y H:i')),
            ])->columns(2),

            \Filament\Schemas\Components\Section::make('Justificativa da resolução')
                ->hidden(fn ($record) => is_null($record->resolution))
                ->schema([
                    Forms\Components\Placeholder::make('resolution')
                        ->label('')
                        ->content(fn ($record) => $record->resolution ?? '—'),
                ]),
        ]);
    }

    // ── Table ─────────────────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('buyer.name')
                    ->label('Comprador')
                    ->searchable(),

                Tables\Columns\TextColumn::make('seller.name')
                    ->label('Vendedor')
                    ->searchable(),

                Tables\Columns\TextColumn::make('reason')
                    ->label('Motivo')
                    ->limit(40),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'open'      => 'danger',
                        'reviewing' => 'warning',
                        'resolved'  => 'success',
                        'closed'    => 'gray',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => self::$statusLabels[$state] ?? $state)
                    ->sortable(),

                Tables\Columns\TextColumn::make('resolved_in_favor_of')
                    ->label('Favor de')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'buyer'  => 'primary',
                        'seller' => 'success',
                        default  => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state
                        ? (self::$favorLabels[$state] ?? $state)
                        : '—')
                    ->default('—'),

                Tables\Columns\TextColumn::make('resolved_at')
                    ->label('Resolvida em')
                    ->dateTime('d/m/Y')
                    ->default('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Aberta em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::$statusLabels),

                Tables\Filters\Filter::make('unresolved')
                    ->label('Pendentes')
                    ->query(fn ($query) => $query->whereIn('status', ['open', 'reviewing'])),
            ])
            ->actions([
                Actions\ViewAction::make(),
                self::startReviewAction(),
                self::resolveBuyerAction(),
                self::resolveSellerAction(),
                self::closeAction(),
                self::reopenAction(),
            ])
            ->bulkActions([]);
    }

    // ── Shared actions ────────────────────────────────────────────────────────

    public static function startReviewAction(): Actions\Action
    {
        return Actions\Action::make('start_review')
            ->label('Iniciar análise')
            ->icon('heroicon-o-magnifying-glass')
            ->color('warning')
            ->visible(fn ($record) => $record->status === 'open')
            ->requiresConfirmation()
            ->action(fn ($record) => $record->update(['status' => 'reviewing']));
    }

    public static function resolveBuyerAction(): Actions\Action
    {
        return Actions\Action::make('resolve_buyer')
            ->label('Resolver → Comprador')
            ->icon('heroicon-o-user')
            ->color('primary')
            ->visible(fn ($record) => in_array($record->status, ['open', 'reviewing']))
            ->form([
                Forms\Components\Textarea::make('resolution')
                    ->label('Justificativa')
                    ->required()
                    ->rows(3),
            ])
            ->action(fn ($record, array $data) => $record->update([
                'status'                => 'resolved',
                'resolved_in_favor_of'  => 'buyer',
                'resolution'            => $data['resolution'],
                'resolved_at'           => now(),
            ]));
    }

    public static function resolveSellerAction(): Actions\Action
    {
        return Actions\Action::make('resolve_seller')
            ->label('Resolver → Vendedor')
            ->icon('heroicon-o-building-storefront')
            ->color('success')
            ->visible(fn ($record) => in_array($record->status, ['open', 'reviewing']))
            ->form([
                Forms\Components\Textarea::make('resolution')
                    ->label('Justificativa')
                    ->required()
                    ->rows(3),
            ])
            ->action(fn ($record, array $data) => $record->update([
                'status'                => 'resolved',
                'resolved_in_favor_of'  => 'seller',
                'resolution'            => $data['resolution'],
                'resolved_at'           => now(),
            ]));
    }

    public static function closeAction(): Actions\Action
    {
        return Actions\Action::make('close')
            ->label('Encerrar')
            ->icon('heroicon-o-x-circle')
            ->color('gray')
            ->visible(fn ($record) => in_array($record->status, ['open', 'reviewing']))
            ->requiresConfirmation()
            ->modalDescription('Encerrar a disputa sem resolução formal. Confirma?')
            ->action(fn ($record) => $record->update(['status' => 'closed']));
    }

    public static function reopenAction(): Actions\Action
    {
        return Actions\Action::make('reopen')
            ->label('Reabrir')
            ->icon('heroicon-o-arrow-path')
            ->color('warning')
            ->visible(fn ($record) => in_array($record->status, ['resolved', 'closed']))
            ->requiresConfirmation()
            ->action(fn ($record) => $record->update([
                'status'                => 'open',
                'resolved_in_favor_of'  => null,
                'resolution'            => null,
                'resolved_at'           => null,
            ]));
    }

    // ── Relation managers ─────────────────────────────────────────────────────

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\MessagesRelationManager::class,
            RelationManagers\EvidencesRelationManager::class,
        ];
    }

    // ── Pages ─────────────────────────────────────────────────────────────────

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDisputes::route('/'),
            'view'  => Pages\ViewDispute::route('/{record}'),
        ];
    }
}
