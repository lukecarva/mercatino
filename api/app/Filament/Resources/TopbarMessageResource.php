<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TopbarMessageResource\Pages;
use App\Models\TopbarMessage;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class TopbarMessageResource extends Resource
{
    protected static ?string $model = TopbarMessage::class;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel  = 'Topbar';
    protected static ?string $modelLabel       = 'Mensagem';
    protected static ?string $pluralModelLabel = 'Mensagens da Topbar';
    protected static ?int    $navigationSort   = 98;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\TextInput::make('text')
                ->label('Texto')
                ->required()
                ->maxLength(255)
                ->placeholder('Ex.: 🚚 Frete grátis acima de R$ 299')
                ->columnSpanFull()
                ->extraInputAttributes([
                    'x-on:select-emoji.window' => '$el.value = $el.value + $event.detail.emoji; $el.dispatchEvent(new Event(\'input\', {bubbles:true}))',
                ]),

            // Seletor de emoji (reaproveita o blade do CategoryResource)
            Forms\Components\Placeholder::make('emoji_picker')
                ->label('Inserir emoji')
                ->content(fn () => new HtmlString(view('filament.forms.emoji-picker')->render()))
                ->columnSpanFull(),

            Forms\Components\TextInput::make('position')
                ->label('Posição')
                ->numeric()
                ->default(0),

            Forms\Components\Toggle::make('is_active')
                ->label('Ativa')
                ->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('text')
                    ->label('Texto')
                    ->limit(60)
                    ->searchable(),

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
            'index'  => Pages\ListTopbarMessages::route('/'),
            'create' => Pages\CreateTopbarMessage::route('/create'),
            'edit'   => Pages\EditTopbarMessage::route('/{record}/edit'),
        ];
    }
}
