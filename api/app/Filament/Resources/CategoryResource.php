<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-folder';
    protected static ?string $navigationLabel  = 'Categorias';
    protected static ?string $modelLabel       = 'Categoria';
    protected static ?string $pluralModelLabel = 'Categorias';
    protected static ?int    $navigationSort   = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nome')
                ->required()
                ->maxLength(100),

            Forms\Components\TextInput::make('slug')
                ->label('Slug')
                ->maxLength(100),

            Forms\Components\Select::make('parent_id')
                ->label('Categoria pai')
                ->relationship('parent', 'name')
                ->placeholder('Raiz')
                ->searchable(),

            Forms\Components\TextInput::make('position')
                ->label('Posição')
                ->numeric()
                ->default(0),

            Forms\Components\TextInput::make('icon')
                ->label('Ícone (emoji)')
                ->maxLength(50)
                ->hint('Digite ou clique num emoji abaixo')
                ->extraInputAttributes([
                    'style' => 'font-size: 1.4rem; letter-spacing: 0.05em',
                    'x-on:select-emoji.window' => '$el.value = $event.detail.emoji; $el.dispatchEvent(new Event(\'input\', {bubbles:true}))',
                ]),

            Forms\Components\Toggle::make('is_active')
                ->label('Ativa')
                ->default(true),

            // Seletor de emoji
            Forms\Components\Placeholder::make('emoji_picker')
                ->label('Selecionar emoji')
                ->content(fn () => new HtmlString(view('filament.forms.emoji-picker')->render()))
                ->columnSpanFull(),

            // Upload de imagem
            Forms\Components\FileUpload::make('image')
                ->label('Imagem da categoria')
                ->image()
                ->imageEditor()
                ->directory('categories')
                ->disk('public')
                ->visibility('public')
                ->maxSize(2048)
                ->helperText('JPG ou PNG · máx. 2 MB · proporção recomendada 3:4')
                ->columnSpanFull(),

            // Preview de hierarquia (só no edit)
            Forms\Components\Placeholder::make('subcategories_tree')
                ->label('Subcategorias')
                ->content(function ($record) {
                    if (! $record || $record->children->isEmpty()) {
                        return new HtmlString('<span style="color:#9ca3af;font-size:.875rem;">Nenhuma subcategoria.</span>');
                    }
                    $items = $record->children->map(fn ($c) =>
                        '<li style="display:flex;align-items:center;gap:.5rem;padding:.25rem 0;">'
                        . '<span style="font-size:1.1rem;">' . ($c->icon ?: '📁') . '</span>'
                        . '<span style="font-weight:500;">' . e($c->name) . '</span>'
                        . '<span style="font-size:.75rem;color:#9ca3af;margin-left:auto;">pos. ' . $c->position . '</span>'
                        . '</li>'
                    )->join('');
                    return new HtmlString('<ul style="list-style:none;margin:0;padding:0;">' . $items . '</ul>');
                })
                ->hidden(fn ($record) => $record === null)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('parent.name')
                    ->label('Pai')
                    ->default('—'),

                Tables\Columns\TextColumn::make('position')
                    ->label('Pos.')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),

                Tables\Columns\TextColumn::make('products_count')
                    ->label('Anúncios')
                    ->counts('products'),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->before(function ($record, Actions\DeleteAction $action) {
                        if ($record->products()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Não é possível excluir')
                                ->body('Esta categoria possui anúncios associados. Transfira-os para outra categoria primeiro.')
                                ->send();
                            $action->cancel();
                        }
                    }),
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
            'index'  => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit'   => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
