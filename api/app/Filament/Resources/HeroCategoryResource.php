<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HeroCategoryResource\Pages;
use App\Models\HeroCategory;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;

class HeroCategoryResource extends Resource
{
    protected static ?string $model = HeroCategory::class;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?string $navigationLabel  = 'Categorias (Hero)';
    protected static ?string $modelLabel       = 'Categoria Hero';
    protected static ?string $pluralModelLabel = 'Categorias Hero';
    protected static ?int    $navigationSort   = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nome')
                ->required()
                ->maxLength(100),

            Forms\Components\TextInput::make('slug')
                ->label('Slug')
                ->required()
                ->maxLength(100)
                ->hint('Usado na URL /category/{slug}'),

            Forms\Components\TextInput::make('abbr')
                ->label('Abreviação')
                ->maxLength(10)
                ->placeholder('Ex: BL')
                ->hint('2–3 letras exibidas quando não há imagem'),

            Forms\Components\TextInput::make('position')
                ->label('Posição')
                ->numeric()
                ->default(0),

            Forms\Components\Toggle::make('is_active')
                ->label('Ativa')
                ->default(true),

            Forms\Components\FileUpload::make('image')
                ->label('Imagem')
                ->image()
                ->imageEditor()
                ->directory('hero-categories')
                ->disk('public')
                ->visibility('public')
                ->maxSize(2048)
                ->helperText('JPG ou PNG · máx. 2 MB · proporção recomendada 1:1')
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('')
                    ->width(40)
                    ->height(40)
                    ->defaultImageUrl('https://ui-avatars.com/api/?name=?&size=40&background=f3f4f6&color=9ca3af'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug'),

                Tables\Columns\TextColumn::make('abbr')
                    ->label('Abrev.')
                    ->default('—'),

                Tables\Columns\TextColumn::make('position')
                    ->label('Pos.')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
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
            'index'  => Pages\ListHeroCategories::route('/'),
            'create' => Pages\CreateHeroCategory::route('/create'),
            'edit'   => Pages\EditHeroCategory::route('/{record}/edit'),
        ];
    }
}
