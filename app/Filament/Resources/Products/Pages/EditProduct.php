<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('Previzualizare în magazin')->icon('heroicon-o-eye')->color('gray')
                ->url(fn () => $this->record->url(), shouldOpenInNewTab: true),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->rebuildSearchText();
        $this->record->refreshPriceRange();
    }
}
