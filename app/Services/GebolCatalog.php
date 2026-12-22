<?php

namespace App\Services;

use App\Domain\Import\CatalogImporter;
use App\Domain\Import\MediaSync;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Variant;

/**
 * Mănușile GEBOL aflate în stocul din Republica Moldova, dar fără pagină pe argento.md: denumirea, descrierea și
 * fotografiile sunt cele de pe maistor.ro (22.12.2026), iar prețul este cel de acolo în lei românești înmulțit cu 4.
 * Sunt incluse doar codurile din lista de stoc. Se adaugă o singură dată; după aceea se administrează din panou.
 */
class GebolCatalog
{
    public const FILE = 'data/gebol-ro-2026-12-22.json.gz';

    /** @return array{added:int,variants:int,skipped:string}|array{added:0,variants:0,skipped:string} */
    public function run(): array
    {
        // totul sau nimic: o eroare la mijloc nu lasă produse pe jumătate adăugate
        return \Illuminate\Support\Facades\DB::transaction(fn () => $this->add());
    }

    private function add(): array
    {
        $data = json_decode((string) gzdecode((string) file_get_contents(database_path(self::FILE))), true);
        $ids = array_column($data['products'], 'id');
        if (Product::query()->whereIn('wc_id', $ids)->exists()) {
            return ['added' => 0, 'variants' => 0, 'skipped' => 'produsele au fost deja adăugate'];
        }
        $cat = Category::query()->where('path', 'echipamente-de-protectie/manusi')->first();
        if (! $cat) {
            return ['added' => 0, 'variants' => 0, 'skipped' => 'categoria „Echipamente de protecție / Mănuși” nu există'];
        }
        // un cod care există deja în magazin nu se dublează
        $taken = Variant::query()->whereIn('sku', array_column($data['variations'], 'sku'))->pluck('sku')->flip();
        $variations = array_values(array_filter($data['variations'], fn ($v) => ! isset($taken[$v['sku']])));
        $parents = array_flip(array_column($variations, 'parent'));
        $brand = Brand::query()->firstOrCreate(['slug' => 'gebol'], ['name' => 'GEBOL']);
        $products = [];
        foreach ($data['products'] as $p) {
            if (! isset($parents[$p['id']]) || Product::query()->where('slug', $p['slug'])->exists()) {
                continue;
            }
            $p['variations'] = array_values(array_filter($p['variations'], fn ($x) => in_array($x['id'], array_column($variations, 'id'), true)));
            $p['brands'] = [['id' => 1]];
            $p['categories'] = [['id' => 1], ['id' => 2]];
            $products[] = $p;
        }
        if ($products === []) {
            return ['added' => 0, 'variants' => 0, 'skipped' => 'toate codurile există deja'];
        }
        $keep = array_flip(array_column($products, 'id'));
        $variations = array_values(array_filter($variations, fn ($v) => isset($keep[$v['parent']])));
        $catMap = [1 => $cat->id] + ($cat->parent_id ? [2 => $cat->parent_id] : []);
        app(CatalogImporter::class)->supplement($products, $variations, [1 => $brand->id], $catMap, 'maistor.ro: GEBOL din stoc', 'ro/');

        // mărimea, ca etichetă a variantei (pe maistor.ro e atribut, nu rând de tabel)
        $size = array_column($variations, 'variation', 'id');
        foreach (Variant::query()->whereIn('wc_id', array_keys($size))->get() as $v) {
            if (preg_match('/(\d+)\s*$/', (string) $size[$v->wc_id], $m)) {
                $v->update(['label' => 'Mărimea '.$m[1]]);
            }
        }
        foreach (Product::query()->whereIn('wc_id', array_keys($keep))->get() as $p) {
            $p->rebuildSearchText();
        }
        // fotografiile sunt livrate cu aplicația (actualizările nu ating public/media, deci se copiază de aici)
        $this->copyMedia();
        $this->refreshMedia();
        Category::query()->whereIn('id', array_values($catMap))->update(['is_active' => true]);
        app(CategoryImages::class)->fill();
        AuditLog::record('catalog.gebol_added', null, null, ['products' => count($products), 'variants' => count($variations), 'source' => 'maistor.ro', 'rate' => $data['rate']]);

        return ['added' => count($products), 'variants' => count($variations), 'skipped' => ''];
    }

    /** Copiază fotografiile livrate și le marchează pe cele ajunse la locul lor. Se poate rula oricând. @return int câte au rămas fără fișier */
    public function refreshMedia(): int
    {
        $this->copyMedia();
        $q = fn () => Media::query()->where('path', 'like', 'ro/%')->where(fn ($w) => $w->where('status', '!=', 'ok')->orWhere('renditions', 'like', '%"status":"missing"%')->orWhere('renditions', 'like', '%"status":"pending"%'));
        foreach ($q()->pluck('id')->chunk(200) as $chunk) {
            $this->verify($chunk->all());
        }
        app(CategoryImages::class)->fill();

        return Media::query()->where('path', 'like', 'ro/%')->where('status', '!=', 'ok')->count();
    }

    /** Copiază fotografiile livrate în public/media/ro; ce există deja rămâne neatins. */
    private function copyMedia(): void
    {
        $from = database_path('data/gebol-media');
        $to = app(MediaSync::class)->root().'/ro';
        if (! is_dir($from)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $dest = $to.'/'.ltrim(substr($f->getPathname(), strlen($from)), '/');
            if (! is_file($dest)) {
                @mkdir(dirname($dest), 0775, true);
                @copy($f->getPathname(), $dest);
            }
        }
    }

    private function verify(array $ids): void
    {
        $root = app(MediaSync::class)->root();
        foreach (Media::query()->whereIn('id', $ids)->get() as $m) {
            $ok = function (string $rel) use ($root) {
                $f = $root.'/'.$rel;

                return is_file($f) && ($b = file_get_contents($f)) !== false ? [MediaSync::probe($b), strlen($b), hash('sha256', $b)] : null;
            };
            $main = $ok($m->path);
            $rend = $m->renditions ?? [];
            foreach ($rend as $k => $info) {
                $r = $ok($info['path']);
                $rend[$k] = ['source_url' => $info['source_url'], 'path' => $info['path'], 'status' => $r && $r[0] ? 'ok' : 'missing', 'width' => $r[0][1] ?? null, 'height' => $r[0][2] ?? null];
            }
            $m->fill($main && $main[0]
                ? ['status' => 'ok', 'error' => null, 'mime' => $main[0][0], 'width' => $main[0][1], 'height' => $main[0][2], 'bytes' => $main[1], 'sha256' => $main[2]]
                : ['status' => 'pending', 'error' => null])->fill(['renditions' => $rend ?: null])->save();
        }
    }
}
