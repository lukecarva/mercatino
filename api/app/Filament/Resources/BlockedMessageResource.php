<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlockedMessageResource\Pages;
use App\Models\BlockedMessage;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class BlockedMessageResource extends Resource
{
    protected static ?string $model = BlockedMessage::class;

    protected static \BackedEnum|string|null $navigationIcon   = 'heroicon-o-shield-exclamation';
    protected static \UnitEnum|string|null   $navigationGroup  = 'Qualidade';
    protected static ?string                 $navigationLabel  = 'Msgs Bloqueadas';
    protected static ?string                 $modelLabel       = 'Mensagem Bloqueada';
    protected static ?string                 $pluralModelLabel = 'Mensagens Bloqueadas';
    protected static ?int                    $navigationSort   = 9;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Remetente')->schema([
                Forms\Components\Placeholder::make('sender_name')
                    ->label('Nome')
                    ->content(fn ($record) => $record->sender?->name ?? '—'),

                Forms\Components\Placeholder::make('sender_email')
                    ->label('E-mail')
                    ->content(fn ($record) => $record->sender?->email ?? '—'),

                Forms\Components\Placeholder::make('sender_id')
                    ->label('User ID')
                    ->content(fn ($record) => $record->sender_id),

                Forms\Components\Placeholder::make('created_at')
                    ->label('Bloqueada em')
                    ->content(fn ($record) => $record->created_at->format('d/m/Y H:i')),
            ])->columns(2),

            \Filament\Schemas\Components\Section::make('Conversa')->schema([
                Forms\Components\Placeholder::make('conversation_id')
                    ->label('Conversa #')
                    ->content(fn ($record) => $record->conversation_id),

                Forms\Components\Placeholder::make('conversation_product')
                    ->label('Produto')
                    ->content(fn ($record) => $record->conversation?->product?->title ?? '—'),
            ])->columns(2),

            \Filament\Schemas\Components\Section::make('Conteúdo bloqueado')->schema([
                Forms\Components\Placeholder::make('original_body')
                    ->label('')
                    ->content(fn ($record) => $record->original_body),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sender.name')
                    ->label('Remetente')
                    ->searchable(),

                Tables\Columns\TextColumn::make('sender.email')
                    ->label('E-mail')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('original_body')
                    ->label('Mensagem')
                    ->limit(60),

                Tables\Columns\TextColumn::make('conversation_id')
                    ->label('Conversa #')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Bloqueada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->actions([
                \Filament\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBlockedMessages::route('/'),
            'view'  => Pages\ViewBlockedMessage::route('/{record}'),
        ];
    }
}
