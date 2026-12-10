<?php

namespace App\Console\Commands;

use App\Domain\Import\CatalogImporter;
use App\Domain\Import\WooSnapshot;
use Illuminate\Console\Command;

class ImportCatalog extends Command
{
    protected $signature = 'argento:import-catalog {dir : Directorul instantaneului WooCommerce} {--dry-run : Simulare, fără scriere} {--preserve-editorial : Nu suprascrie denumiri/descrieri/SEO deja existente}';

    protected $description = 'Importă (reluabil) catalogul din instantaneul WooCommerce';

    public function handle(CatalogImporter $importer): int
    {
        $run = $importer->run(new WooSnapshot($this->argument('dir')), (bool) $this->option('dry-run'), (bool) $this->option('preserve-editorial'));
        $this->info(($run->dry_run ? '[SIMULARE] ' : '')."Import #{$run->id} încheiat.");
        foreach ($run->summary as $k => $v) {
            $this->line(sprintf('  %-28s %d', $k, $v));
        }

        return self::SUCCESS;
    }
}
