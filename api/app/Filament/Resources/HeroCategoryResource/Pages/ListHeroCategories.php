<?php

namespace App\Filament\Resources\HeroCategoryResource\Pages;

use App\Filament\Resources\HeroCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListHeroCategories extends ListRecords
{
    protected static string $resource = HeroCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
