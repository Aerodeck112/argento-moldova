<?php

namespace App\Filament\Resources\PartnerRequests\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PartnerRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reference')
                    ->required(),
                TextInput::make('locale')
                    ->required()
                    ->default('ro'),
                TextInput::make('business_type')
                    ->required(),
                TextInput::make('company_name')
                    ->required(),
                TextInput::make('legal_form')
                    ->default(null),
                TextInput::make('fiscal_code')
                    ->default(null),
                TextInput::make('years_active')
                    ->default(null),
                TextInput::make('district')
                    ->required(),
                TextInput::make('locality')
                    ->required(),
                TextInput::make('address')
                    ->default(null),
                TextInput::make('stores_count')
                    ->numeric()
                    ->default(null),
                TextInput::make('website')
                    ->url()
                    ->default(null),
                Textarea::make('sales_channels')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('product_interests')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('partnership_type')
                    ->required(),
                TextInput::make('monthly_volume')
                    ->default(null),
                Toggle::make('needs_display')
                    ->required(),
                TextInput::make('current_suppliers')
                    ->default(null),
                TextInput::make('contact_name')
                    ->required(),
                TextInput::make('contact_role')
                    ->default(null),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                Textarea::make('message')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('source')
                    ->default(null),
                DateTimePicker::make('consent_at')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('new'),
                TextInput::make('company_id')
                    ->numeric()
                    ->default(null),
                TextInput::make('assigned_to')
                    ->numeric()
                    ->default(null),
                Textarea::make('internal_note')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
