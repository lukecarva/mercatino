<?php

namespace App\Filament\Resources\BlockedMessageResource\Pages;

use App\Filament\Resources\BlockedMessageResource;
use Filament\Resources\Pages\ListRecords;

class ListBlockedMessages extends ListRecords
{
    protected static string $resource = BlockedMessageResource::class;
}
