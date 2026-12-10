<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->required(),
                TextInput::make('locale')
                    ->required()
                    ->default('ro'),
                TextInput::make('title')
                    ->required(),
                Textarea::make('body')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('seo_title')
                    ->default(null),
                TextInput::make('seo_description')
                    ->default(null),
                Toggle::make('is_published')
                    ->required(),
                Toggle::make('needs_review')
                    ->required(),
                TextInput::make('wc_id')
                    ->numeric()
                    ->default(null),
            ]);
    }
}
