<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->required()->alphaDash()->maxLength(191),
            Select::make('parent_id')->options(fn (?Category $record) => Category::query()->when($record, fn ($q) => $q->where('id', '!=', $record->id))->orderBy('path')->get()->mapWithKeys(fn ($c) => [$c->id => str_repeat('— ', $c->depth).$c->name]))->searchable(),
            TextInput::make('position')->numeric()->default(0),
            Toggle::make('is_active')->default(true),
            Textarea::make('description')->rows(3)->columnSpanFull()->helperText('Text introductiv afișat deasupra produselor (prima pagină a categoriei).'),
            TextInput::make('seo_title')->maxLength(70),
            Textarea::make('seo_description')->rows(2)->maxLength(160),
        ]);
    }
}
