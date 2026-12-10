<?php

namespace App\Filament\Resources\OutboxEmails\Pages;

use App\Filament\Resources\OutboxEmails\OutboxEmailResource;
use Filament\Resources\Pages\ListRecords;

class ListOutboxEmails extends ListRecords
{
    protected static string $resource = OutboxEmailResource::class;
}
