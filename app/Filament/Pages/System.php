<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\ExchangeLog;
use App\Models\SyncState;
use App\Services\Updater;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;

/** Starea sistemului, copii de siguranță și actualizare din arhivă semnată. Numai administratorul. */
class System extends Page
{
    protected string $view = 'filament.pages.system';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'Stare, copii și actualizare';

    protected static ?string $title = 'Stare, copii de siguranță și actualizare';

    protected static ?int $navigationSort = 9;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server-stack';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    protected function getViewData(): array
    {
        $u = Updater::make();

        return [
            'version' => $u->currentVersion(), 'staging' => config('argento.staging'), 'backups' => $u->backups(),
            'keySet' => config('argento.update_public_key') !== '', 'php' => PHP_VERSION,
            'streams' => SyncState::query()->get(), 'onec' => app(\App\Domain\Onec\OnecAdapter::class)->name(),
            'onecVerified' => (bool) config('argento.onec.verified_with_real_instance'),
            'exchangeOpen' => ExchangeLog::query()->whereIn('status', ['failed', 'mapping_error'])->latest('id')->limit(10)->get(),
            'cronLock' => \Illuminate\Support\Facades\DB::table('cache_locks')->where('key', 'like', '%argento:cron')->exists(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backup')->label('Copie de siguranță acum')->icon('heroicon-o-archive-box')->color('gray')
                ->action(function () {
                    @set_time_limit(300);
                    $dir = Updater::make()->backup([], 'manual');
                    AuditLog::record('system.backup', null, null, ['backup' => basename($dir)]);
                    Notification::make()->title('Copie creată: '.basename($dir))->success()->send();
                }),
            Action::make('update')->label('Actualizează din arhivă')->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Arhiva este verificată (semnătură și sume de control) înainte de orice modificare. Se face automat o copie de siguranță, iar la eroare se revine la ea.')
                ->schema([
                    FileUpload::make('zip')->label('Arhiva de actualizare (.zip)')->disk('local')->directory('updates')->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])->maxSize(204800)->required(),
                    TextInput::make('confirm')->label('Scrieți ACTUALIZEZ pentru confirmare')->required()->in(['ACTUALIZEZ']),
                ])
                ->action(function (array $data) {
                    @set_time_limit(600);
                    $path = Storage::disk('local')->path($data['zip']);
                    try {
                        $r = Updater::make()->apply($path);
                        Notification::make()->title("Actualizat la versiunea {$r['version']}")->body("{$r['files']} fișiere · copie: {$r['backup']}")->success()->persistent()->send();
                    } catch (\Throwable $e) {
                        AuditLog::record('system.update_failed', null, null, null, mb_substr($e->getMessage(), 0, 480));
                        Notification::make()->title('Actualizare respinsă')->body($e->getMessage())->danger()->persistent()->send();
                    } finally {
                        Storage::disk('local')->delete($data['zip']);
                    }
                }),
            Action::make('restore')->label('Restaurează o copie')->icon('heroicon-o-arrow-uturn-left')->color('danger')
                ->modalDescription('Baza de date și fișierele salvate revin la starea copiei. Comenzile înregistrate după copie se pierd: folosiți numai pentru revenire după o actualizare eșuată.')
                ->schema([
                    Select::make('backup')->label('Copie')->options(fn () => collect(Updater::make()->backups())->mapWithKeys(fn ($b) => [$b['name'] => $b['name'].' · v'.$b['version']]))->required(),
                    TextInput::make('confirm')->label('Scrieți RESTAUREZ pentru confirmare')->required()->in(['RESTAUREZ']),
                ])
                ->action(function (array $data) {
                    @set_time_limit(600);
                    $u = Updater::make();
                    $r = $u->restore($u->backupsDir().'/'.basename($data['backup']));
                    Notification::make()->title("Restaurat la versiunea {$r['version']}")->body("{$r['rows']} rânduri, {$r['files']} fișiere. Autentificați-vă din nou.")->success()->persistent()->send();
                }),
        ];
    }
}
