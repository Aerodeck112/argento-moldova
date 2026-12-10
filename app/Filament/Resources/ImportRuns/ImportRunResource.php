<?php

namespace App\Filament\Resources\ImportRuns;

use App\Models\ImportRun;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Listă numai pentru citire. */
class ImportRunResource extends Resource
{
    protected static ?string $model = ImportRun::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'Importuri catalog';

    protected static ?string $modelLabel = 'rulare';

    protected static ?string $pluralModelLabel = 'Importuri catalog';

    protected static ?int $navigationSort = 7;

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
            ->columns([
                TextColumn::make('started_at')->label('Pornit')->dateTime('d.m.Y H:i', 'Europe/Chisinau')->sortable(),
                TextColumn::make('source')->label('Sursă')->wrap(),
                IconColumn::make('dry_run')->label('Simulare')->boolean(),
                TextColumn::make('status')->label('Stare')->badge(),
                TextColumn::make('summary')->label('Rezumat')->state(fn ($record) => $record->summary)->formatStateUsing(fn ($state) => $state ? \Illuminate\Support\Str::limit(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 300) : '—')->wrap(),
            ])
            ->recordActions([\Filament\Actions\Action::make('report')->label('Raport CSV')->icon('heroicon-o-arrow-down-tray')
                ->action(fn ($record) => response()->streamDownload(function () use ($record) {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['entitate', 'id_magazin_vechi', 'cod', 'actiune', 'nivel', 'mesaj', 'diferente'], ';');
                    \App\Models\ImportItem::query()->where('import_run_id', $record->id)->where(fn ($q) => $q->where('level', '!=', 'info')->orWhere('action', '!=', 'unchanged'))->orderBy('id')
                        ->chunk(1000, function ($rows) use ($out) {
                            foreach ($rows as $r) {
                                fputcsv($out, [$r->entity, $r->external_id, $r->sku, $r->action, $r->level, $r->message, $r->diff ? json_encode($r->diff, JSON_UNESCAPED_UNICODE) : ''], ';');
                            }
                        });
                    fclose($out);
                }, "import-{$record->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']))])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListImportRuns::route('/')];
    }
}
