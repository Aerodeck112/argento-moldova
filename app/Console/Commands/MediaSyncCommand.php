<?php

namespace App\Console\Commands;

use App\Domain\Import\MediaSync;
use App\Models\Media;
use Illuminate\Console\Command;

class MediaSyncCommand extends Command
{
    protected $signature = 'argento:media-sync {--limit= : Numai primele N} {--force : Redescarcă tot}';

    protected $description = 'Copiază local fișierele media și verifică integritatea lor';

    public function handle(MediaSync $sync): int
    {
        $bar = $this->output->createProgressBar($this->option('limit') ? (int) $this->option('limit') : Media::query()->count());
        $stats = $sync->sync($this->option('limit') ? (int) $this->option('limit') : null, (bool) $this->option('force'), fn () => $bar->advance());
        $bar->finish();
        $this->newLine();
        $this->info(json_encode($stats));
        $bad = Media::query()->where('status', '!=', 'ok')->count();
        $this->line("Fișiere fără copie locală validă: {$bad}");

        return self::SUCCESS;
    }
}
