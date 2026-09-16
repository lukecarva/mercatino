<?php

namespace App\Filament\Resources\TopbarMessageResource\Pages;

use App\Filament\Resources\TopbarMessageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTopbarMessages extends ListRecords
{
    protected static string $resource = TopbarMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
