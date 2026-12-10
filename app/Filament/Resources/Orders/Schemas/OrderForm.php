<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            View::make('admin.order')->columnSpanFull(),
            Section::make('Note interne și responsabil')->columns(2)->columnSpanFull()->schema([
                Select::make('accountant_id')->label('Contabil responsabil')
                    ->options(fn () => User::query()->whereIn('role', ['accountant', 'admin'])->where('is_active', true)->pluck('name', 'id')),
                Textarea::make('internal_note')->label('Notă internă (nu o vede clientul)')->rows(3),
            ]),
        ]);
    }
}
