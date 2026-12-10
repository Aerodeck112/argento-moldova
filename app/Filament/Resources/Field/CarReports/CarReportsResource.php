<?php

namespace App\Filament\Resources\Field\CarReports;

use App\Filament\Resources\Field\CarReports\Pages\ManageCarReports;
use App\Models\CarReport;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CarReportsResource extends Resource
{
    protected static ?string $model = CarReport::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Poze mașini';

    protected static ?string $modelLabel = 'raport mașină';

    protected static ?string $pluralModelLabel = 'rapoarte mașini';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin'], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('agent:id,name')->withCount('files'))
            ->columns([
                TextColumn::make('week')->label('Săptămâna')->sortable(),
                TextColumn::make('agent.name')->label('Agent'),
                TextColumn::make('car_plate')->label('Mașina'),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => CarReport::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['approved' => 'success', 'rejected' => 'danger', 'missing' => 'gray'][$state] ?? 'warning')
                    ->description(fn (CarReport $r) => $r->status === 'rejected' ? $r->reject_reason : null),
                IconColumn::make('is_late')->label('Întârziat')->boolean()->trueColor('danger')->falseColor('gray'),
                TextColumn::make('files_count')->label('Poze'),
                TextColumn::make('submitted_at')->label('Trimis la')->dateTime('d.m.Y H:i', 'Europe/Chisinau')->placeholder('—'),
            ])
            ->filters([SelectFilter::make('status')->label('Stare')->options(CarReport::STATUSES)])
            ->recordActions([
                Action::make('view')->label('Poze')->icon('heroicon-o-photo')->modalSubmitAction(false)->modalCancelActionLabel('Închide')
                    ->modalHeading(fn (CarReport $r) => $r->car_plate.' · '.$r->week.' · '.$r->agent?->name)->modalContent(fn (CarReport $r) => view('admin.field.files', ['files' => $r->files]))->visible(fn (CarReport $r) => $r->files_count > 0),
                Action::make('approve')->label('Aprobă')->color('success')->icon('heroicon-o-check')->requiresConfirmation()->visible(fn (CarReport $r) => in_array($r->status, ['submitted', 'resubmitted'], true))
                    ->action(function (CarReport $r) {
                        $r->update(['status' => 'approved', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'reject_reason' => null]);
                        \App\Models\AuditLog::record('car_report.approved', $r);
                    }),
                Action::make('reject')->label('Refuză')->color('danger')->icon('heroicon-o-x-mark')->visible(fn (CarReport $r) => in_array($r->status, ['submitted', 'resubmitted'], true))
                    ->schema([Textarea::make('reason')->label('Motivul refuzului (îl vede agentul)')->required()->maxLength(500)])
                    ->action(function (CarReport $r, array $data) {
                        $r->update(['status' => 'rejected', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'reject_reason' => $data['reason']]);
                        \App\Models\AgentTask::query()->updateOrCreate(['dedup_key' => "car:{$r->agent_id}:{$r->week}"], ['agent_id' => $r->agent_id, 'type' => 'car_photo', 'status' => 'open', 'closed_at' => null, 'result' => null,
                            'title' => "Retrimite pozele mașinii {$r->car_plate}, săptămâna {$r->week}", 'details' => 'Refuzat: '.$data['reason'], 'due_on' => now('Europe/Chisinau')->addDay()->toDateString()]);
                        \App\Models\AuditLog::record('car_report.rejected', $r, null, ['reason' => $data['reason']]);
                    }),
            ])
            ->defaultSort('week', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageCarReports::route('/')];
    }
}
