<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('idno')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('legal_form')
                    ->default(null),
                TextInput::make('onec_partner_id')
                    ->default(null),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('agent_id')
                    ->numeric()
                    ->default(null),
                Toggle::make('pickup_wholesale')
                    ->required(),
                TextInput::make('billing_address')
                    ->default(null),
                TextInput::make('contact_phone')
                    ->tel()
                    ->default(null),
                TextInput::make('contact_email')
                    ->email()
                    ->default(null),
                TextInput::make('approved_by')
                    ->numeric()
                    ->default(null),
                DateTimePicker::make('approved_at'),
                TextInput::make('decision_reason')
                    ->default(null),
            ]);
    }
}
