<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Models\Company;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            View::make('admin.company')->columnSpanFull()->visibleOn('edit'),
            Section::make('Date de identificare')->columns(3)->columnSpanFull()->schema([
                TextInput::make('idno')->label('IDNO')->required()->regex('/^\d{13}$/')->unique(ignoreRecord: true)
                    ->validationMessages(['regex' => 'IDNO are exact 13 cifre.'])
                    ->helperText('O firmă = un IDNO. Magazinele aceleiași firme se adaugă ca puncte de vânzare.'),
                TextInput::make('name')->required()->maxLength(255)->columnSpan(2),
                TextInput::make('legal_form')->label('Formă juridică')->maxLength(32),
                TextInput::make('onec_partner_id')->label('ID partener în 1C')->maxLength(64)->unique(ignoreRecord: true)
                    ->helperText('Completat de contabilitate. Fără el, comenzile nu pot fi trimise în 1C.'),
                Select::make('agent_id')->label('Agent responsabil')->options(fn () => User::query()->where('role', 'agent')->where('is_active', true)->pluck('name', 'id'))->searchable(),
                TextInput::make('billing_address')->label('Adresă juridică')->maxLength(500)->columnSpan(2),
                TextInput::make('contact_phone')->tel()->maxLength(32),
                TextInput::make('contact_email')->email()->maxLength(190),
                TextInput::make('credit_limit_minor')->label('Limită de expunere')->numeric()->minValue(0)
                    ->helperText('Opțional. La aprobarea unei comenzi sau a unor condiții, panoul avertizează când facturile neîncasate plus comenzile nefacturate depășesc limita.'),
                Toggle::make('pickup_wholesale')->label('Client angro cu ridicare din depozit')
                    ->helperText('Activează verificarea pragurilor angro la comenzile cu ridicare (dacă procentele sunt validate).')->columnSpan(2),
            ]),
        ]);
    }
}
