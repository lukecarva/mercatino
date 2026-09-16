<?php

namespace App\Filament\Resources\DisputeResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class EvidencesRelationManager extends RelationManager
{
    protected static string $relationship = 'evidences';
    protected static ?string $title = 'Evidências';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->defaultSort('created_at', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('uploader.name')
                    ->label('Enviado por')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->limit(50),

                Tables\Columns\TextColumn::make('path')
                    ->label('Arquivo')
                    ->formatStateUsing(fn ($state) => basename($state))
                    ->url(fn ($record) => Storage::url($record->path), true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Enviada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
