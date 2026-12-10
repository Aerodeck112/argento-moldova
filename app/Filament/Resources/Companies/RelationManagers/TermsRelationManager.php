<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Domain\Support\Money;
use App\Models\Category;
use App\Models\CompanyTerms;
use App\Models\Variant;
use App\Services\ApprovalService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TermsRelationManager extends RelationManager
{
    protected static string $relationship = 'terms';

    protected static ?string $title = 'Condiții comerciale (versiuni)';

    protected static ?string $modelLabel = 'set de condiții';

    protected static ?string $pluralModelLabel = 'condiții comerciale';

    public const STATUS = ['draft' => 'Ciornă', 'pending' => 'În așteptare', 'approved' => 'Aprobate', 'rejected' => 'Refuzate', 'changes_requested' => 'De modificat', 'superseded' => 'Înlocuite'];

    public function form(Schema $schema): Schema
    {
        $days = [0 => 'Fără termen (plată la comandă / livrare)'];
        foreach (array_filter(CompanyTerms::TERM_DAYS) as $d) {
            $days[$d] = "{$d} zile";
        }
        $days[CompanyTerms::TERM_DAYS_EXCEPTION] = CompanyTerms::TERM_DAYS_EXCEPTION.' zile (numai ca excepție aprobată explicit)';

        return $schema->components([
            Section::make('Plată și valabilitate')->columns(2)->schema([
                Select::make('payment_term_days')->label('Termen de plată')->options($days)->required()->default(0)->live()
                    ->afterStateUpdated(fn ($state, $set) => $set('term_exception', (int) $state === CompanyTerms::TERM_DAYS_EXCEPTION)),
                Toggle::make('term_exception')->label('Excepție de termen (90 de zile)')->disabled()->dehydrated()
                    ->visible(fn (Get $get) => (int) $get('payment_term_days') === CompanyTerms::TERM_DAYS_EXCEPTION),
                DatePicker::make('valid_from')->label('Valabil de la'),
                DatePicker::make('valid_to')->label('Valabil până la')->afterOrEqual('valid_from'),
                Toggle::make('pickup_only')->label('Condițiile se aplică numai la ridicare din depozit'),
                Textarea::make('justification')->label('Justificare (o vede administratorul la aprobare)')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Discount pe categorii')->description('Se aplică cea mai specifică categorie a articolului (subcategoria bate categoria părinte).')->schema([
                Repeater::make('discounts')->hiddenLabel()->relationship()->columns(2)->defaultItems(0)->addActionLabel('Adaugă categorie')->schema([
                    Select::make('category_id')->label('Categorie')->required()->searchable()->distinct()
                        ->options(fn () => Category::query()->orderBy('path')->get()->mapWithKeys(fn ($c) => [$c->id => str_repeat('— ', $c->depth).$c->name])),
                    TextInput::make('percent_bp')->label('Discount')->required()->numeric()->minValue(0)->maxValue(100),
                ]),
            ]),
            Section::make('Excepții pe articol')->description('Preț fix sau discount propriu pentru un articol. Bate discountul pe categorie.')->schema([
                Repeater::make('itemExceptions')->hiddenLabel()->relationship()->columns(4)->defaultItems(0)->addActionLabel('Adaugă articol')->schema([
                    Select::make('variant_id')->label('Articol (cod)')->required()->searchable()->distinct()->columnSpan(2)
                        ->getSearchResultsUsing(fn (string $search) => Variant::query()->where('sku', 'like', "%{$search}%")->limit(20)->get()->mapWithKeys(fn ($v) => [$v->id => "{$v->sku} · {$v->label}"]))
                        ->getOptionLabelUsing(fn ($value) => ($v = Variant::query()->find($value)) ? "{$v->sku} · {$v->label}" : null),
                    Select::make('type')->label('Tip')->options(['price' => 'Preț fix (MDL)', 'percent' => 'Discount (%)'])->required()->default('percent'),
                    TextInput::make('value')->label('Valoare')->required()->numeric()->minValue(0)
                        ->formatStateUsing(fn ($state) => $state === null ? null : number_format($state / 100, 2, '.', ''))
                        ->dehydrateStateUsing(fn ($state) => (int) round(((float) $state) * 100)),
                    Toggle::make('threshold_eligible')->label('Intră în baza pragurilor angro')->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public function table(Table $table): Table
    {
        $admin = fn () => auth()->user()->isAdmin();
        $editable = fn (CompanyTerms $record) => in_array($record->status, ['draft', 'changes_requested'], true);
        $snapshot = fn (CompanyTerms $record) => [View::make('admin.terms-snapshot')->viewData(['s' => app(ApprovalService::class)->termsSnapshot($record), 'terms' => $record])];
        $decide = fn (string $decision, string $ok) => function (CompanyTerms $record, array $data) use ($decision, $ok) {
            app(ApprovalService::class)->decideTerms($record, auth()->user(), $decision, $data['reason'] ?? null);
            Notification::make()->title($ok)->success()->send();
        };

        return $table
            ->columns([
                TextColumn::make('version')->label('Versiune')->prefix('v')->weight('bold'),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => self::STATUS[$state] ?? $state)
                    ->color(fn ($state) => ['approved' => 'success', 'pending' => 'warning', 'rejected' => 'danger', 'changes_requested' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('payment_term_days')->label('Termen')->formatStateUsing(fn ($state, CompanyTerms $r) => $state ? "{$state} zile".($r->term_exception ? ' (excepție)' : '') : 'fără termen'),
                TextColumn::make('disc')->label('Discounturi')->state(fn (CompanyTerms $r) => $r->discounts->map(fn ($d) => ($d->category?->name ?? '#'.$d->category_id).' −'.Money::percentLabel($d->percent_bp))->all())->badge()->placeholder('—'),
                TextColumn::make('itemExceptions_count')->counts('itemExceptions')->label('Excepții articol'),
                TextColumn::make('valid')->label('Valabilitate')->state(fn (CompanyTerms $r) => ($r->valid_from?->format('d.m.Y') ?? '…').' – '.($r->valid_to?->format('d.m.Y') ?? '…')),
                TextColumn::make('proposer.name')->label('Propus de')->placeholder('—'),
                TextColumn::make('decision')->label('Decizie')->state(fn (CompanyTerms $r) => $r->decided_at ? trim(($r->decider?->name ?? '').' · '.$r->decided_at->timezone('Europe/Chisinau')->format('d.m.Y H:i').' · '.$r->decision_reason, ' ·') : null)->placeholder('—')->wrap(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('discounts.category:id,name', 'proposer:id,name', 'decider:id,name'))
            ->defaultSort('version', 'desc')
            ->headerActions([
                CreateAction::make()->label('Propune condiții noi')->visible($admin)
                    ->mutateDataUsing(function (array $data) {
                        $data['version'] = (int) $this->getOwnerRecord()->terms()->max('version') + 1;
                        $data['status'] = 'draft';
                        $data['proposed_by'] = auth()->id();

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (CompanyTerms $record) => $admin() && $editable($record)),
                Action::make('submit')->label('Trimite spre aprobare')->icon('heroicon-o-paper-airplane')
                    ->visible(fn (CompanyTerms $record) => $admin() && $editable($record))
                    ->action(function (CompanyTerms $record) {
                        app(ApprovalService::class)->submitTerms($record, auth()->user());
                        Notification::make()->title('Trimis spre aprobare.')->success()->send();
                    }),
                Action::make('approve')->label('Aprobă')->color('success')->icon('heroicon-o-check')
                    ->visible(fn (CompanyTerms $record) => $admin() && $record->status === 'pending')
                    ->modalHeading('Aprobare condiții comerciale')->modalWidth('4xl')->modalSubmitActionLabel('Aprobă condițiile')
                    ->schema(fn (CompanyTerms $record) => [...$snapshot($record),
                        Textarea::make('reason')->label('Observații')->rows(2)
                            ->required($record->payment_term_days === CompanyTerms::TERM_DAYS_EXCEPTION)
                            ->helperText($record->payment_term_days === CompanyTerms::TERM_DAYS_EXCEPTION ? 'Excepția de 90 de zile se aprobă numai cu motivare.' : null)])
                    ->action($decide('approved', 'Condiții aprobate. Comenzile neexpediate ale firmei au fost trimise la reverificare.')),
                Action::make('changes')->label('Cere modificări')->color('warning')
                    ->visible(fn (CompanyTerms $record) => $admin() && $record->status === 'pending')->modalWidth('4xl')->modalSubmitActionLabel('Trimite cererea')
                    ->schema(fn (CompanyTerms $record) => [...$snapshot($record), Textarea::make('reason')->label('Ce trebuie modificat')->required()->rows(2)])
                    ->action($decide('changes_requested', 'Cererea de modificare a fost transmisă.')),
                Action::make('reject')->label('Refuză')->color('danger')
                    ->visible(fn (CompanyTerms $record) => $admin() && $record->status === 'pending')->modalWidth('4xl')->modalSubmitActionLabel('Refuză condițiile')
                    ->schema(fn (CompanyTerms $record) => [...$snapshot($record), Textarea::make('reason')->label('Motivul refuzului')->required()->rows(2)])
                    ->action($decide('rejected', 'Condiții refuzate.')),
            ]);
    }
}
