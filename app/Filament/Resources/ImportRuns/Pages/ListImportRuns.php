<?php

namespace App\Filament\Resources\ImportRuns\Pages;

use App\Domain\Import\CatalogImporter;
use App\Domain\Import\MediaSync;
use App\Domain\Import\WooSnapshot;
use App\Filament\Resources\ImportRuns\ImportRunResource;
use App\Models\AuditLog;
use App\Models\Media;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListImportRuns extends ListRecords
{
    protected static string $resource = ImportRunResource::class;

    /** instantaneele livrate cu aplicația sau încărcate prin File Manager în database/snapshots */
    private function snapshots(): array
    {
        $out = [];
        foreach (glob(database_path('snapshots/*'), GLOB_ONLYDIR) ?: [] as $d) {
            $out[basename($d)] = basename($d);
        }

        return $out;
    }

    private function runImport(array $data, bool $dry): void
    {
        abort_unless(isset($this->snapshots()[$data['snapshot']]), 404);
        @set_time_limit(300);
        $run = app(CatalogImporter::class)->run(new WooSnapshot(database_path('snapshots/'.$data['snapshot'])), $dry, (bool) ($data['preserve'] ?? true));
        AuditLog::record($dry ? 'import.dry_run' : 'import.run', $run, null, $run->summary);
        Notification::make()->title(($dry ? 'Simulare încheiată' : 'Import încheiat').' (#'.$run->id.')')
            ->body(collect($run->summary)->map(fn ($v, $k) => "{$k}: {$v}")->take(12)->implode(' · '))->success()->persistent()->send();
    }

    protected function getHeaderActions(): array
    {
        $form = fn () => [
            Select::make('snapshot')->label('Instantaneu')->options($this->snapshots())->required()->default(array_key_last($this->snapshots())),
            Toggle::make('preserve')->label('Păstrează denumirile, descrierile și SEO deja editate în panou')->default(true),
        ];

        return [
            Action::make('dry')->label('Simulare import')->color('gray')->icon('heroicon-o-beaker')->schema($form)
                ->modalDescription('Parcurge tot instantaneul și scrie raportul de diferențe, fără nicio modificare în catalog.')
                ->action(fn (array $data) => $this->runImport($data, true)),
            Action::make('run')->label('Importă catalogul')->icon('heroicon-o-arrow-down-on-square-stack')->schema($form)->requiresConfirmation()
                ->modalDescription('Reluabil: produsele existente sunt actualizate după identificatorul din magazinul vechi, fără dubluri.')
                ->action(fn (array $data) => $this->runImport($data, false)),
            Action::make('media')->label('Verifică imaginile (următoarele 150)')->color('gray')->icon('heroicon-o-photo')
                ->action(function () {
                    @set_time_limit(300);
                    $stats = app(MediaSync::class)->sync(150);
                    $bad = Media::query()->where('status', '!=', 'ok')->count();
                    Notification::make()->title('Verificare imagini')->body(json_encode($stats).' · fără copie locală validă: '.$bad.' din '.Media::query()->count())->success()->persistent()->send();
                }),
        ];
    }
}
