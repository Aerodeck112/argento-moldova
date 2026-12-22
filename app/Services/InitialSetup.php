<?php

namespace App\Services;

use App\Domain\Import\CatalogImporter;
use App\Domain\Import\MediaSync;
use App\Domain\Import\WooSnapshot;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\Product;

/**
 * Prima umplere a magazinului: dacă nu există niciun produs, importă catalogul din instantaneul
 * livrat în pachet și marchează imaginile aflate deja în public/media. Nu descarcă nimic din rețea
 * și nu face nimic dacă magazinul are deja produse.
 */
class InitialSetup
{
    public static function snapshotDir(): ?string
    {
        $dirs = glob(database_path('snapshots/*'), GLOB_ONLYDIR) ?: [];
        sort($dirs);

        return $dirs ? end($dirs) : null;
    }

    /** @return array{imported: bool, products: int, media: ?array} */
    public function run(): array
    {
        @set_time_limit(600);
        $imported = false;
        if (Product::query()->count() === 0 && ($dir = self::snapshotDir())) {
            app(CatalogImporter::class)->run(new WooSnapshot($dir));
            $imported = true;
            try {
                app(GebolCatalog::class)->run();
            } catch (\Throwable $e) {
                report($e);
            }
            AuditLog::record('system.initial_import', null, null, ['snapshot' => basename($dir), 'products' => Product::query()->count()]);
        }
        $media = null;
        if (Media::query()->where('status', '!=', 'ok')->whereNull('error')->exists()) {
            $media = app(MediaSync::class)->sync(null, false, null, true);
        }

        return ['imported' => $imported, 'products' => Product::query()->count(), 'media' => $media];
    }
}
