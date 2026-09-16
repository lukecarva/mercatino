<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Models\Order;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'Pedidos';
    protected static ?string $modelLabel = 'Pedido';
    protected static ?string $pluralModelLabel = 'Pedidos';
    protected static ?int $navigationSort = 3;

    // ── Helpers ─────────────────────────────────────────────────────────────

    public static array $statusLabels = [
        'awaiting_payment' => 'Aguardando pagamento',
        'preparing'        => 'Preparando',
        'shipped'          => 'Enviado',
        'delivered'        => 'Entregue',
        'completed'        => 'Concluído',
        'cancelled'        => 'Cancelado',
        'disputed'         => 'Em disputa',
    ];

    public static function statusColor(string $state): string
    {
        return match ($state) {
            'awaiting_payment'          => 'warning',
            'preparing'                 => 'primary',
            'shipped'                   => 'info',
            'delivered', 'completed'    => 'success',
            'cancelled', 'disputed'     => 'danger',
            default                     => 'gray',
        };
    }

    public static function fmtCents(int $cents): string
    {
        return 'R$ ' . number_format($cents / 100, 2, ',', '.');
    }

    private static function formatAddress(?array $addr): string
    {
        if (empty($addr)) return '—';
        $parts = array_filter([
            ($addr['street'] ?? '') . ', ' . ($addr['number'] ?? ''),
            $addr['complement']   ?? null,
            $addr['neighborhood'] ?? null,
            ($addr['city'] ?? '') . (isset($addr['state']) ? ' - ' . $addr['state'] : ''),
            'CEP ' . ($addr['zip'] ?? ''),
        ]);
        return implode(' · ', array_filter($parts, fn ($p) => trim($p, ' ,')));
    }

    // ── Infolist — usa Schema (Filament v5) ──────────────────────────────────
    // Filament\Infolists\Infolist foi removido em v5; tudo passa por Schema.
    // Componentes de exibição: Section (Schemas) + Placeholder (Forms).

    public static function infolist(Schema $schema): Schema
    {
        return $schema->schema([

            // ── Cabeçalho ────────────────────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Pedido')->schema([
                Forms\Components\Placeholder::make('code')
                    ->label('Código')
                    ->content(fn ($record) => $record?->code ?? '—'),

                Forms\Components\Placeholder::make('status')
                    ->label('Status')
                    ->content(fn ($record) => self::$statusLabels[$record?->status] ?? $record?->status ?? '—'),

                Forms\Components\Placeholder::make('payment_method')
                    ->label('Forma de pagamento')
                    ->content(fn ($record) => $record?->payment_method ?? '—'),

                Forms\Components\Placeholder::make('created_at')
                    ->label('Data do pedido')
                    ->content(fn ($record) => $record?->created_at?->format('d/m/Y H:i') ?? '—'),
            ])->columns(4),

            // ── Comprador ────────────────────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Comprador')->schema([
                Forms\Components\Placeholder::make('buyer_name')
                    ->label('Nome')
                    ->content(fn ($record) => $record?->buyer?->name ?? '—'),

                Forms\Components\Placeholder::make('buyer_email')
                    ->label('E-mail')
                    ->content(fn ($record) => $record?->buyer?->email ?? '—'),

                Forms\Components\Placeholder::make('buyer_phone')
                    ->label('Telefone')
                    ->content(fn ($record) => $record?->buyer?->phone ?? '—'),
            ])->columns(3),

            // ── Valores ──────────────────────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Valores')->schema([
                Forms\Components\Placeholder::make('subtotal')
                    ->label('Subtotal')
                    ->content(fn ($record) => self::fmtCents((int) ($record?->subtotal_cents ?? 0))),

                Forms\Components\Placeholder::make('shipping')
                    ->label('Frete')
                    ->content(fn ($record) => self::fmtCents((int) ($record?->shipping_cents ?? 0))),

                Forms\Components\Placeholder::make('discount')
                    ->label('Desconto')
                    ->content(fn ($record) => ($record?->discount_cents ?? 0) > 0
                        ? '− ' . self::fmtCents((int) $record->discount_cents)
                        : '—'),

                Forms\Components\Placeholder::make('total')
                    ->label('Total')
                    ->content(fn ($record) => self::fmtCents((int) ($record?->total_cents ?? 0))),
            ])->columns(4),

            // ── Endereço ─────────────────────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Endereço de entrega')->schema([
                Forms\Components\Placeholder::make('shipping_address_fmt')
                    ->label('')
                    ->content(fn ($record) => self::formatAddress($record?->shipping_address))
                    ->columnSpanFull(),
            ]),

        ]);
    }

    // ── Form (vazio — pedidos são somente leitura) ───────────────────────────

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    // ── Table ─────────────────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('subOrders.seller'))
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->formatStateUsing(fn ($state) => '#' . $state)
                    ->sortable(),

                Tables\Columns\TextColumn::make('buyer.name')
                    ->label('Comprador')
                    ->searchable()
                    ->description(fn ($record) => $record->buyer?->email),

                Tables\Columns\TextColumn::make('sellers')
                    ->label('Vendedor(es)')
                    ->getStateUsing(fn ($record) =>
                        $record->subOrders
                            ->map(fn ($so) => $so->seller?->store_name)
                            ->filter()
                            ->unique()
                            ->join(', ') ?: '—'
                    )
                    ->searchable(false),

                Tables\Columns\TextColumn::make('subtotal_cents')
                    ->label('Subtotal')
                    ->formatStateUsing(fn ($state) => self::fmtCents($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('shipping_cents')
                    ->label('Frete')
                    ->formatStateUsing(fn ($state) => self::fmtCents($state))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('total_cents')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => self::fmtCents($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => self::statusColor($state))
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
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::$statusLabels),

                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Pagamento')
                    ->options([
                        'pix'         => 'Pix',
                        'credit_card' => 'Cartão de crédito',
                        'boleto'      => 'Boleto',
                    ]),

                Tables\Filters\Filter::make('created_at')
                    ->label('Período')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('De'),
                        Forms\Components\DatePicker::make('until')->label('Até'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'],  fn ($q) => $q->whereDate('created_at', '>=', $data['from']))
                        ->when($data['until'], fn ($q) => $q->whereDate('created_at', '<=', $data['until']))
                    ),

                Tables\Filters\Filter::make('total_range')
                    ->label('Valor (R$)')
                    ->form([
                        Forms\Components\TextInput::make('min')->label('Mínimo')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('max')->label('Máximo')->numeric()->prefix('R$'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['min'], fn ($q) => $q->where('total_cents', '>=', (int) ($data['min'] * 100)))
                        ->when($data['max'], fn ($q) => $q->where('total_cents', '<=', (int) ($data['max'] * 100)))
                    ),
            ])
            ->actions([
                Actions\ViewAction::make(),

                Actions\Action::make('force_complete')
                    ->label('Concluir')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn ($record) => in_array($record->status, ['delivered', 'shipped']))
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update(['status' => 'completed'])),

                Actions\Action::make('cancel')
                    ->label('Cancelar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->status, ['awaiting_payment', 'preparing']))
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update(['status' => 'cancelled'])),

                Actions\Action::make('open_dispute')
                    ->label('Abrir disputa')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning')
                    ->visible(fn ($record) => ! in_array($record->status, ['awaiting_payment', 'cancelled']))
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
                    ->action(function ($record, array $data) {
                        $order = $record->load('subOrders.seller');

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
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\SubOrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view'  => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
