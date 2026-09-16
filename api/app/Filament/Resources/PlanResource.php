<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PlanResource\Pages;
use App\Models\Plan;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationLabel = 'Planos';
    protected static ?string $modelLabel = 'Plano';
    protected static ?string $pluralModelLabel = 'Planos';
    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Identificação')->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nome')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(50),
                Forms\Components\TextInput::make('position')
                    ->label('Posição')
                    ->numeric()
                    ->default(0),
                Forms\Components\Toggle::make('is_active')
                    ->label('Ativo')
                    ->default(true),
            ])->columns(2),

            \Filament\Schemas\Components\Section::make('Preços')->schema([
                Forms\Components\TextInput::make('price_month_cents')
                    ->label('Preço mensal (centavos)')
                    ->numeric()
                    ->placeholder('0 = grátis'),
                Forms\Components\TextInput::make('price_year_cents')
                    ->label('Preço anual (centavos)')
                    ->numeric(),
            ])->columns(2),

            \Filament\Schemas\Components\Section::make('Limites e comissão')->schema([
                Forms\Components\TextInput::make('commission_rate')
                    ->label('Taxa de comissão (%)')
                    ->numeric()
                    ->step(0.01)
                    ->required()
                    ->suffix('%'),
                Forms\Components\TextInput::make('max_active_listings')
                    ->label('Máx. anúncios ativos')
                    ->numeric()
                    ->placeholder('null = ilimitado'),
                Forms\Components\TextInput::make('included_boosts_per_cycle')
                    ->label('Destaques por ciclo')
                    ->numeric()
                    ->default(0),
                Forms\Components\TextInput::make('withdrawal_min_cents')
                    ->label('Saque mínimo (centavos)')
                    ->numeric(),
                Forms\Components\TextInput::make('withdrawal_frequency')
                    ->label('Frequência de saque')
                    ->maxLength(50),
            ])->columns(2),

            \Filament\Schemas\Components\Section::make('Features (uma por linha)')->schema([
                Forms\Components\Textarea::make('features')
                    ->label('Features')
                    ->helperText('JSON array, ex: ["Cupons próprios","Analytics avançado"]')
                    ->formatStateUsing(fn ($state) => is_array($state) ? implode("\n", $state) : $state)
                    ->dehydrateStateUsing(fn ($state) => array_filter(array_map('trim', explode("\n", $state ?? ''))))
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('position')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->sortable(),
                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug'),
                Tables\Columns\TextColumn::make('commission_rate')
                    ->label('Comissão')
                    ->formatStateUsing(fn ($state) => $state.'%'),
                Tables\Columns\TextColumn::make('price_month_cents')
                    ->label('Preço/mês')
                    ->formatStateUsing(fn ($state) => $state ? 'R$ '.number_format($state / 100, 2, ',', '.') : 'Grátis'),
                Tables\Columns\TextColumn::make('max_active_listings')
                    ->label('Máx. anúncios')
                    ->formatStateUsing(fn ($state) => $state ?? 'Ilimitado'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->defaultSort('position')
            ->actions([
                Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPlans::route('/'),
            'create' => Pages\CreatePlan::route('/create'),
            'edit'   => Pages\EditPlan::route('/{record}/edit'),
        ];
    }
}
