<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationLabel = 'Anúncios';
    protected static ?string $modelLabel = 'Anúncio';
    protected static ?string $pluralModelLabel = 'Anúncios';
    protected static ?int $navigationSort = 2;

    // ── Helpers de label/cor compartilhados entre form e table ──────────────

    private static array $statusLabels = [
        'draft'          => 'Rascunho',
        'pending_review' => 'Em análise',
        'active'         => 'Ativo',
        'paused'         => 'Pausado',
        'sold'           => 'Vendido',
        'rejected'       => 'Reprovado',
        'suspended'      => 'Suspenso',
    ];

    private static array $conditionLabels = [
        'new_tag'   => 'Novo com etiqueta',
        'new'       => 'Novo',
        'like_new'  => 'Seminovo',
        'very_good' => 'Muito bom',
        'good'      => 'Bom estado',
        'fair'      => 'Usado',
    ];

    // ── Form ────────────────────────────────────────────────────────────────

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([

            // ── Seção 1: Informações básicas ────────────────────────────────
            \Filament\Schemas\Components\Section::make('Informações básicas')->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Título')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(self::$statusLabels)
                    ->required(),

                Forms\Components\TextInput::make('price_cents')
                    ->label('Preço (centavos)')
                    ->numeric()
                    ->required()
                    ->helperText('Ex.: 4990 = R$ 49,90'),

                Forms\Components\TextInput::make('compare_at_price_cents')
                    ->label('Preço original (centavos)')
                    ->numeric()
                    ->helperText('Preço riscado. Deixe vazio se não houver.'),

                Forms\Components\Textarea::make('rejection_reason')
                    ->label('Motivo da reprovação')
                    ->maxLength(500)
                    ->columnSpanFull()
                    ->visible(fn ($get) => $get('status') === 'rejected'),

                Forms\Components\Textarea::make('suspension_reason')
                    ->label('Motivo da suspensão')
                    ->maxLength(500)
                    ->columnSpanFull()
                    ->visible(fn ($get) => $get('status') === 'suspended'),
            ])->columns(2),

            // ── Seção 2: Detalhes do produto ────────────────────────────────
            \Filament\Schemas\Components\Section::make('Detalhes do produto')->schema([
                Forms\Components\Select::make('condition')
                    ->label('Condição')
                    ->options(self::$conditionLabels)
                    ->required(),

                Forms\Components\TextInput::make('size')
                    ->label('Tamanho')
                    ->maxLength(50)
                    ->placeholder('P, M, G, 38, 40…'),

                Forms\Components\TextInput::make('color')
                    ->label('Cor')
                    ->maxLength(50)
                    ->placeholder('Preto, Azul…'),

                Forms\Components\Textarea::make('description')
                    ->label('Descrição')
                    ->maxLength(5000)
                    ->columnSpanFull()
                    ->rows(5),
            ])->columns(3),

            // ── Seção 3: Classificação ───────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Classificação')->schema([
                Forms\Components\Select::make('category_id')
                    ->label('Categoria')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                Forms\Components\Select::make('brand_id')
                    ->label('Marca')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable(),
            ])->columns(2),

            // ── Seção 4: Destaque ────────────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Destaque (boost)')->schema([
                Forms\Components\Toggle::make('is_boosted')
                    ->label('Anúncio em destaque')
                    ->live(),

                Forms\Components\DateTimePicker::make('boosted_until')
                    ->label('Destaque até')
                    ->visible(fn ($get) => $get('is_boosted')),
            ])->columns(2),

            // ── Seção 5: Fotos ───────────────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Fotos')
                ->schema([
                    Forms\Components\Placeholder::make('images_gallery')
                        ->label('')
                        ->content(function ($record) {
                            if (! $record) {
                                return new \Illuminate\Support\HtmlString(
                                    '<p style="color:#6b7280;font-size:13px;">Salve o produto para ver as fotos.</p>'
                                );
                            }
                            $images = $record->images()->orderBy('order')->get();
                            if ($images->isEmpty()) {
                                return new \Illuminate\Support\HtmlString(
                                    '<p style="color:#6b7280;font-size:13px;">Nenhuma foto adicionada.</p>'
                                );
                            }
                            $html = '<div style="display:flex;flex-wrap:wrap;gap:10px;padding:4px 0;">';
                            foreach ($images as $i => $img) {
                                $url = str_starts_with($img->path, 'http')
                                    ? $img->path
                                    : asset('storage/'.$img->path);
                                $badge = $i === 0
                                    ? '<span style="position:absolute;top:4px;left:4px;background:#111827;color:#fff;font-size:10px;padding:1px 5px;border-radius:3px;font-family:monospace;">CAPA</span>'
                                    : '';
                                $html .= '<a href="'.e($url).'" target="_blank" rel="noopener" '
                                       . 'style="position:relative;display:inline-block;border-radius:6px;overflow:hidden;border:1px solid #e5e7eb;">'
                                       . '<img src="'.e($url).'" style="width:128px;height:128px;object-fit:cover;display:block;" />'
                                       . $badge
                                       . '</a>';
                            }
                            $html .= '</div>';
                            return new \Illuminate\Support\HtmlString($html);
                        })
                        ->columnSpanFull(),
                ])
                ->hiddenOn('create'),

        ]);
    }

    // ── Table ────────────────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Thumbnail — primeira imagem do anúncio (clique abre imagem completa)
                Tables\Columns\ImageColumn::make('thumb_url')
                    ->label('')
                    ->width(56)
                    ->height(56)
                    ->url(fn ($record) => $record->thumb_url)
                    ->openUrlInNewTab()
                    ->defaultImageUrl(fn () => null)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('id')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->limit(35)
                    ->tooltip(fn ($record) => $record->title),

                Tables\Columns\TextColumn::make('seller.store_name')
                    ->label('Loja')
                    ->searchable()
                    ->url(fn ($record) => $record->seller_id
                        ? route('filament.admin.resources.users.edit', ['record' => $record->seller->user_id ?? $record->seller_id])
                        : null
                    )
                    ->color('primary'),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Categoria')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('brand.name')
                    ->label('Marca')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('condition')
                    ->label('Condição')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'new'      => 'success',
                        'like_new' => 'primary',
                        'good'     => 'warning',
                        'fair'     => 'gray',
                        default    => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => self::$conditionLabels[$state] ?? $state)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('price_cents')
                    ->label('Preço')
                    ->formatStateUsing(fn ($state) => 'R$ '.number_format($state / 100, 2, ',', '.'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'draft'          => 'gray',
                        'pending_review' => 'warning',
                        'active'         => 'success',
                        'paused'         => 'gray',
                        'sold'           => 'primary',
                        'rejected'       => 'danger',
                        'suspended'      => 'danger',
                        default          => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => self::$statusLabels[$state] ?? $state),

                Tables\Columns\TextColumn::make('view_count')
                    ->label('Visitas')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::$statusLabels),

                Tables\Filters\SelectFilter::make('condition')
                    ->label('Condição')
                    ->options(self::$conditionLabels),

                Tables\Filters\Filter::make('pending_review')
                    ->label('Em análise')
                    ->query(fn ($query) => $query->where('status', 'pending_review')),

                Tables\Filters\Filter::make('boosted')
                    ->label('Em destaque')
                    ->query(fn ($query) => $query->where('is_boosted', true)),
            ])
            ->actions([
                // Aprovar anúncio em análise
                Actions\Action::make('approve')
                    ->label('Aprovar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'pending_review')
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update(['status' => 'active'])),

                // Reprovar anúncio (análise ou ativo)
                Actions\Action::make('reject')
                    ->label('Reprovar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->status, ['pending_review', 'active']))
                    ->form([
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('Motivo da reprovação')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn ($record, array $data) => $record->update([
                        'status'           => 'rejected',
                        'rejection_reason' => $data['rejection_reason'],
                    ])),

                // Suspender anúncio (qualquer status ativo/pausado)
                Actions\Action::make('suspend')
                    ->label('Suspender')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->status, ['active', 'paused', 'pending_review']))
                    ->form([
                        Forms\Components\Textarea::make('suspension_reason')
                            ->label('Motivo da suspensão (visível ao vendedor)')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn ($record, array $data) => $record->update([
                        'status'            => 'suspended',
                        'suspension_reason' => $data['suspension_reason'],
                    ])),

                // Reativar anúncio suspenso ou reprovado
                Actions\Action::make('reactivate')
                    ->label('Reativar')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->visible(fn ($record) => in_array($record->status, ['suspended', 'rejected']))
                    ->requiresConfirmation()
                    ->modalDescription('O anúncio voltará ao status Ativo. Confirma?')
                    ->action(fn ($record) => $record->update([
                        'status'            => 'active',
                        'suspension_reason' => null,
                        'rejection_reason'  => null,
                    ])),

                Actions\Action::make('view_on_site')
                    ->label('Ver no site')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn ($record) => rtrim(env('FRONTEND_URL', config('app.url')), '/') . '/peca/' . $record->slug)
                    ->openUrlInNewTab()
                    ->visible(fn ($record) => $record->slug !== null),

                Actions\EditAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'edit'  => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
