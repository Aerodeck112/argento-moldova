<?php

namespace App\Filament\Resources\Field\AgentTasks;

use App\Filament\Resources\Field\AgentTasks\Pages\ManageAgentTasks;
use App\Models\AgentTask;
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
use App\Models\User;

class AgentTasksResource extends Resource
{
    protected static ?string $model = AgentTask::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Sarcini agenți';

    protected static ?string $modelLabel = 'sarcină';

    protected static ?string $pluralModelLabel = 'sarcini';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('agent_id')->label('Agent')->options(fn () => User::query()->where('role', 'agent')->where('is_active', true)->pluck('name', 'id'))->required(),
            DatePicker::make('due_on')->label('Termen'),
            TextInput::make('title')->label('Sarcină')->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('details')->label('Detalii')->maxLength(1000)->columnSpanFull(),
            Select::make('company_id')->label('Firmă (opțional)')->relationship('company', 'name')->searchable()->preload(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('due_on')->label('Termen')->date('d.m.Y')->sortable()->placeholder('—')->color(fn (AgentTask $r) => $r->status === 'open' && $r->due_on && $r->due_on->isPast() && ! $r->due_on->isToday() ? 'danger' : null),
                TextColumn::make('agent.name')->label('Agent'),
                TextColumn::make('type')->label('Tip')->badge()->formatStateUsing(fn ($state) => AgentTask::TYPES[$state] ?? $state),
                TextColumn::make('title')->label('Sarcină')->searchable()->wrap()->description(fn (AgentTask $r) => $r->details),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => ['open' => 'deschisă', 'done' => 'închisă', 'cancelled' => 'anulată'][$state] ?? $state)
                    ->color(fn ($state) => ['open' => 'warning', 'done' => 'success'][$state] ?? 'gray')
                    ->description(fn (AgentTask $r) => $r->result ? (AgentTask::RESULTS[$r->result] ?? $r->result).($r->result_note ? ': '.$r->result_note : '') : null),
            ])
            ->filters([
                SelectFilter::make('status')->label('Stare')->options(['open' => 'deschise', 'done' => 'închise', 'cancelled' => 'anulate'])->default('open'),
                SelectFilter::make('type')->label('Tip')->options(AgentTask::TYPES),
                SelectFilter::make('agent_id')->label('Agent')->options(fn () => User::query()->where('role', 'agent')->where('is_active', true)->pluck('name', 'id')),
            ])
            ->recordActions([
                Action::make('cancel')->label('Anulează')->color('danger')->requiresConfirmation()->visible(fn (AgentTask $r) => $r->status === 'open' && $r->type === 'admin')
                    ->action(fn (AgentTask $r) => $r->update(['status' => 'cancelled', 'closed_at' => now()])),
            ])
            ->defaultSort('due_on');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAgentTasks::route('/')];
    }
}
