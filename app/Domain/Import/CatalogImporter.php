<?php

namespace App\Domain\Import;

use App\Domain\Catalog\SearchNormalizer;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ImportItem;
use App\Models\ImportRun;
use App\Models\Media;
use App\Models\Page;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Variant;
use App\Models\VariantAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Import reluabil din WooCommerce. Cheia de potrivire este ID-ul WooCommerce (wc_id), deci o a doua
 * rulare nu creează duplicate. În modul simulare toate scrierile sunt anulate, iar raportul se păstrează.
 * Valorile lipsă ajung în raport; nimic nu se completează din presupuneri.
 */
final class CatalogImporter
{
    /** @var list<array> */
    private array $items = [];

    private array $counts = [];

    /** Câmpuri editoriale pe care administrarea le preia după lansare: importul nu le mai suprascrie dacă $preserveEditorial. */
    private const EDITORIAL = ['name', 'description', 'short_description', 'seo_title', 'seo_description'];

    /** Prefixul căii fișierelor media: „wc/” pentru site-ul vechi, altul pentru completările din altă sursă. */
    private string $mediaRoot = 'wc/';

    /**
     * Adaugă produse dintr-o altă sursă (aceeași structură Store API), fără să atingă restul catalogului.
     * Fiecare produs își ia marca și categoriile din hărțile primite (id din sursă => id local).
     */
    public function supplement(array $products, array $variations, array $brandMap, array $catMap, string $source, string $mediaRoot): ImportRun
    {
        $this->items = [];
        $this->counts = [];
        $started = now();
        $this->mediaRoot = $mediaRoot;
        try {
            DB::transaction(fn () => $this->importProducts($products, $variations, $brandMap, $catMap, false, true));
        } finally {
            $this->mediaRoot = 'wc/';
        }
        $run = ImportRun::query()->create(['source' => $source, 'dry_run' => false, 'status' => 'done', 'summary' => $this->summary(), 'started_at' => $started, 'finished_at' => now()]);
        foreach (array_chunk($this->items, 500) as $chunk) {
            ImportItem::query()->insert(array_map(fn ($i) => $i + ['import_run_id' => $run->id], $chunk));
        }
        \Illuminate\Support\Facades\Cache::forget(\App\Services\SizeFinder::CACHE_KEY);

        return $run;
    }

    public function run(WooSnapshot $snap, bool $dryRun = false, bool $preserveEditorial = false): ImportRun
    {
        $this->items = [];
        $this->counts = [];
        $started = now();

        DB::beginTransaction();
        try {
            $brandMap = $this->importBrands($this->withEmptyTerms($snap->load('brands'), $snap->load('wp-product_brand')));
            $catMap = $this->importCategories($this->withEmptyTerms($snap->load('categories'), $snap->load('wp-product_cat')));
            $this->importProducts($snap->load('products'), $snap->load('variations'), $brandMap, $catMap, $preserveEditorial);
            $this->importTagsRedirects($snap->load('tags'));
            $this->importPages($snap->load('pages'), $snap->load('posts'));
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->log('run', null, null, 'error', 'error', null, $e->getMessage());
            $failed = $e;
        }

        $run = ImportRun::query()->create([
            'source' => 'woocommerce-store-api:'.basename($snap->dir),
            'dry_run' => $dryRun,
            'status' => isset($failed) ? 'failed' : 'done',
            'summary' => $this->summary(),
            'started_at' => $started,
            'finished_at' => now(),
        ]);
        foreach (array_chunk($this->items, 500) as $chunk) {
            ImportItem::query()->insert(array_map(fn ($i) => $i + ['import_run_id' => $run->id], $chunk));
        }
        if (isset($failed)) {
            throw $failed;
        }
        // configuratorul de dimensiuni își reface indexul din catalogul proaspăt importat
        \Illuminate\Support\Facades\Cache::forget(\App\Services\SizeFinder::CACHE_KEY);

        return $run;
    }

    private function summary(): array
    {
        $s = $this->counts;
        ksort($s);

        return $s;
    }

    private function log(string $entity, int|string|null $extId, ?string $sku, string $action, string $level = 'info', ?array $diff = null, ?string $message = null): void
    {
        $this->counts["{$entity}.{$action}"] = ($this->counts["{$entity}.{$action}"] ?? 0) + 1;
        if ($level !== 'info') {
            $this->counts["{$entity}.{$level}"] = ($this->counts["{$entity}.{$level}"] ?? 0) + 1;
        }
        if ($action === 'unchanged' && $level === 'info') {
            return; // numărat, dar fără rând în jurnal
        }
        $this->items[] = [
            'entity' => $entity, 'external_id' => $extId !== null ? (string) $extId : null, 'sku' => $sku,
            'action' => $action, 'level' => $level,
            'diff' => $diff ? json_encode($diff, JSON_UNESCAPED_UNICODE) : null,
            'message' => $message ? mb_substr($message, 0, 1000) : null,
        ];
    }

    /** Salvează și întoarce acțiunea + diferențele câmp cu câmp. */
    private function upsert(Model $model, array $attrs, string $entity, int|string|null $extId, ?string $sku = null): string
    {
        $exists = $model->exists;
        $model->fill($attrs);
        $dirty = $model->getDirty();
        if ($exists && $dirty === []) {
            $this->log($entity, $extId, $sku, 'unchanged');

            return 'unchanged';
        }
        $diff = [];
        foreach ($dirty as $k => $new) {
            $old = $exists ? $model->getRawOriginal($k) : null;
            $diff[$k] = [self::short($old), self::short($new)];
        }
        $model->save();
        $this->log($entity, $extId, $sku, $exists ? 'updated' : 'created', 'info', $diff);

        return $exists ? 'updated' : 'created';
    }

    private static function short(mixed $v): mixed
    {
        return is_string($v) && mb_strlen($v) > 160 ? mb_substr($v, 0, 160).'… ['.mb_strlen($v).' car.]' : $v;
    }

    /** Store API ascunde mărcile și categoriile fără produse; lista WordPress le conține și pe acestea. */
    private function withEmptyTerms(array $terms, array $wpTerms): array
    {
        $known = array_column($terms, 'id');
        foreach ($wpTerms as $t) {
            if (! in_array($t['id'], $known, true)) {
                $terms[] = ['id' => $t['id'], 'name' => $t['name'], 'slug' => $t['slug'], 'parent' => $t['parent'] ?? 0, 'description' => $t['description'] ?? '', 'image' => null];
            }
        }

        return $terms;
    }

    private function importBrands(array $brands): array
    {
        $map = [];
        foreach ($brands as $b) {
            $m = Brand::query()->firstOrNew(['wc_id' => $b['id']]);
            $data = ['name' => html_entity_decode($b['name']), 'slug' => $b['slug']];
            if (! empty($b['image']['src'])) {
                $data['logo_media_id'] = $this->media($b['image'])?->id;
            }
            if (trim(strip_tags((string) ($b['description'] ?? ''))) !== '' && ! $m->description) {
                $data['description'] = $b['description'];
            }
            $this->upsert($m, $data, 'brand', $b['id']);
            $map[$b['id']] = $m->id;
        }

        return $map;
    }

    private function importCategories(array $cats): array
    {
        $byId = collect($cats)->keyBy('id');
        $pathOf = function (array $c) use (&$pathOf, $byId): array {
            $parent = $c['parent'] ? $byId->get($c['parent']) : null;

            return $parent ? [...$pathOf($parent), $c['slug']] : [$c['slug']];
        };
        $map = [];
        // părinții înaintea copiilor
        $sorted = collect($cats)->sortBy(fn ($c) => count($pathOf($c)))->values();
        foreach ($sorted as $c) {
            $path = $pathOf($c);
            $m = Category::query()->firstOrNew(['wc_id' => $c['id']]);
            $imgId = null;
            if (! empty($c['image']['src'])) {
                $imgId = $this->media($c['image'])?->id;
            }
            $this->upsert($m, [
                'name' => html_entity_decode($c['name']), 'slug' => $c['slug'], 'path' => implode('/', $path),
                'depth' => count($path) - 1, 'parent_id' => $c['parent'] ? ($map[$c['parent']] ?? null) : null,
                'description' => $c['description'] ?: null, 'image_media_id' => $imgId,
            ], 'category', $c['id']);
            $map[$c['id']] = $m->id;
        }

        return $map;
    }

    private function media(array $img): ?Media
    {
        if (empty($img['src'])) {
            return null;
        }
        $m = Media::query()->firstOrNew(['source_hash' => hash('sha256', $img['src'])]);
        $path = fn (string $url) => $this->mediaRoot.substr(self::mediaPath($url), 3);
        $rel = $path($img['src']);
        $rend = $m->renditions ?? [];
        // dimensiunile deja generate de WooCommerce: miniatura pătrată și o lățime medie
        $wanted = [];
        if (! empty($img['thumbnail']) && $img['thumbnail'] !== $img['src']) {
            $wanted['thumb'] = $img['thumbnail'];
        }
        if (! empty($img['srcset'])) {
            foreach (explode(',', $img['srcset']) as $part) {
                if (preg_match('/^\s*(\S+)\s+(\d+)w/', $part, $mm) && in_array((int) $mm[2], [768, 800], true) && $mm[1] !== $img['src']) {
                    $wanted[$mm[2]] = $mm[1];
                }
            }
        }
        foreach ($wanted as $k => $url) {
            if (($rend[$k]['source_url'] ?? null) !== $url) {
                $rend[$k] = ['source_url' => $url, 'path' => $path($url), 'status' => 'pending'];
            }
        }
        $attrs = ['source_url' => $img['src'], 'alt' => ($img['alt'] ?? '') !== '' ? $img['alt'] : null, 'renditions' => $rend ?: null];
        if (! empty($img['id'])) {
            $attrs['wc_id'] = $img['id'];
        }
        if (! $m->exists) {
            $attrs['path'] = $rel;
            $attrs['status'] = 'pending';
        }
        $this->upsert($m, $attrs, 'media', $img['id'] ?? null);

        return $m;
    }

    public static function mediaPath(string $url): string
    {
        $p = parse_url($url, PHP_URL_PATH) ?: '';
        $p = preg_replace('#^.*/wp-content/uploads/#', '', $p) ?? $p;
        $p = implode('/', array_map(fn ($s) => preg_replace('/[^A-Za-z0-9._\-]/', '_', rawurldecode($s)), explode('/', ltrim($p, '/'))));

        return 'wc/'.$p;
    }

    private function importProducts(array $products, array $variations, array $brandMap, array $catMap, bool $preserveEditorial, bool $partial = false): void
    {
        $varsByParent = collect($variations)->groupBy('parent');
        $catDepth = Category::query()->pluck('depth', 'id');
        $seenSku = [];

        foreach ($products as $p) {
            $pid = $p['id'];
            $spec = SpecTableParser::extract($p['description'] ?? '');
            if (preg_match('/<img[^>]+src="https?:\/\/(?!argento\.md)/i', $spec['html'])) {
                $this->log('product', $pid, $p['sku'] ?: null, 'note', 'warn', null, 'Descrierea conține imagini găzduite pe alt domeniu; trebuie copiate sau eliminate.');
            }

            $catIds = array_values(array_filter(array_map(fn ($c) => $catMap[$c['id']] ?? null, $p['categories'] ?? [])));
            $primary = collect($catIds)->sortByDesc(fn ($id) => $catDepth[$id] ?? 0)->first();
            if ($catIds === []) {
                $this->log('product', $pid, $p['sku'] ?: null, 'note', 'warn', null, 'Produs fără categorie în sursă.');
            }
            $brandId = isset($p['brands'][0]) ? ($brandMap[$p['brands'][0]['id']] ?? null) : null;
            if ($brandId === null) {
                $this->log('product', $pid, $p['sku'] ?: null, 'note', 'warn', null, 'Produs fără marcă în sursă.');
            }

            $m = Product::query()->firstOrNew(['wc_id' => $pid]);
            $attrs = [
                'type' => $p['type'] === 'variable' ? 'variable' : 'simple',
                'name' => trim(html_entity_decode($p['name'], ENT_QUOTES | ENT_HTML5)),
                'slug' => $p['slug'],
                'brand_id' => $brandId,
                'primary_category_id' => $primary,
                'description' => $spec['html'] ?: null,
                'short_description' => ($p['short_description'] ?? '') !== '' ? $p['short_description'] : null,
                'spec_table' => $spec['tables'] ?: null,
                'status' => 'published',
            ];
            if ($preserveEditorial && $m->exists) {
                $attrs = array_diff_key($attrs, array_flip(self::EDITORIAL));
            }
            if (! in_array($p['type'], ['simple', 'variable'], true)) {
                $this->log('product', $pid, $p['sku'] ?: null, 'skipped', 'warn', null, "Tip de produs netratat: {$p['type']}.");

                continue;
            }
            $this->upsert($m, $attrs, 'product', $pid, $p['sku'] ?: null);
            $m->categories()->sync($catIds);

            // galerie, în ordinea din sursă
            $sync = [];
            foreach (array_values($p['images'] ?? []) as $pos => $img) {
                if ($media = $this->media($img)) {
                    $sync[$media->id] = ['position' => $pos];
                }
            }
            $m->media()->sync($sync);
            if ($sync === []) {
                $this->log('product', $pid, $p['sku'] ?: null, 'note', 'warn', null, 'Produs fără imagine.');
            }

            // variante
            $sources = $p['type'] === 'variable' ? ($varsByParent[$pid] ?? collect())->sortBy('id')->values()->all() : [$p];
            if ($p['type'] === 'variable' && count($sources) !== count($p['variations'] ?? [])) {
                $this->log('product', $pid, null, 'note', 'error', null, 'Numărul de variații descărcate ('.count($sources).') diferă de cel declarat de produs ('.count($p['variations'] ?? []).').');
            }
            $bySku = SpecTableParser::bySku($spec['tables'], array_values(array_filter(array_map(fn ($x) => trim((string) ($x['sku'] ?? '')), $sources))));
            // ordinea variantelor: ordinea rândurilor din tabelul tehnic, apoi ID
            $order = array_flip(array_keys($bySku));
            usort($sources, fn ($a, $b) => [$order[$a['sku']] ?? PHP_INT_MAX, $a['id']] <=> [$order[$b['sku']] ?? PHP_INT_MAX, $b['id']]);

            $keep = [];
            foreach ($sources as $pos => $v) {
                $sku = trim((string) ($v['sku'] ?? '')) ?: null;
                $row = $sku ? ($bySku[$sku] ?? null) : null;
                if ($sku === null) {
                    $this->log('variant', $v['id'], null, 'note', 'warn', null, 'Articol fără cod (SKU) în sursă: „'.$attrs['slug'].'”. Nu poate fi mapat pe 1C până la completare.');
                } elseif (isset($seenSku[$sku])) {
                    $this->log('variant', $v['id'], $sku, 'skipped', 'error', null, "SKU duplicat în sursă (apare și la #{$seenSku[$sku]}).");

                    continue;
                }
                if ($sku) {
                    $seenSku[$sku] = $v['id'];
                }
                if ($p['type'] === 'variable' && $row === null) {
                    $this->log('variant', $v['id'], $sku, 'note', 'warn', null, 'Varianta nu apare în tabelul tehnic al produsului: dimensiunea/eticheta lipsește, se afișează doar codul.');
                }

                $price = self::minor($v['prices']['price'] ?? null, $v['prices']['currency_minor_unit'] ?? 2);
                $regular = self::minor($v['prices']['regular_price'] ?? null, $v['prices']['currency_minor_unit'] ?? 2);
                $sale = ! empty($v['on_sale']) ? self::minor($v['prices']['sale_price'] ?? null, $v['prices']['currency_minor_unit'] ?? 2) : null;
                if (($v['prices']['currency_code'] ?? 'MDL') !== 'MDL') {
                    $this->log('variant', $v['id'], $sku, 'note', 'error', null, 'Monedă neașteptată: '.$v['prices']['currency_code']);
                }
                if (! $price) {
                    $price = null;
                    $this->log('variant', $v['id'], $sku, 'note', 'warn', null, 'Preț lipsă sau zero în sursă: articolul rămâne necomandabil până la completare.');
                }

                $imgId = isset($v['images'][0]) ? $this->media($v['images'][0])?->id : null;
                $vm = Variant::query()->firstOrNew(['wc_id' => $v['id']]);
                $this->upsert($vm, [
                    'product_id' => $m->id,
                    'sku' => $sku,
                    'label' => $row['label'] ?? null,
                    'attributes' => ($row['attributes'] ?? []) ?: null,
                    'unit' => $row['unit'] ?? 'buc',
                    'packaging' => $row['packaging'] ?? (trim(strip_tags($v['description'] ?? '')) !== '' && $p['type'] === 'variable' ? trim(html_entity_decode(strip_tags($v['description']))) : null),
                    'pack_qty' => $row['pack_qty'] ?? null,
                    'min_qty' => max(1, (int) ($v['add_to_cart']['minimum'] ?? 1)),
                    'qty_step' => max(1, (int) ($v['add_to_cart']['multiple_of'] ?? 1)),
                    'price_minor' => $price,
                    'regular_price_minor' => $regular ?: null,
                    'sale_price_minor' => $sale ?: null,
                    'image_media_id' => $imgId,
                    'position' => $pos,
                    'is_active' => true,
                    'stock_status' => ($v['is_in_stock'] ?? true) ? 'in_stock' : 'out_of_stock',
                ], 'variant', $v['id'], $sku);
                $keep[] = $vm->id;

                VariantAttribute::query()->where('variant_id', $vm->id)->delete();
                foreach (($row['attributes'] ?? []) as $name => $value) {
                    VariantAttribute::query()->create(['variant_id' => $vm->id, 'product_id' => $m->id, 'name' => mb_substr($name, 0, 120), 'value' => mb_substr($value, 0, 191), 'value_key' => SearchNormalizer::key($value)]);
                }
            }

            // variante dispărute din sursă: dezactivate, nu șterse (pot exista în comenzi)
            foreach (Variant::query()->where('product_id', $m->id)->whereNotIn('id', $keep)->where('is_active', true)->get() as $gone) {
                $gone->update(['is_active' => false]);
                $this->log('variant', $gone->wc_id, $gone->sku, 'deactivated', 'warn', null, 'Varianta nu mai există în sursă; a fost dezactivată.');
            }

            $tags = implode(', ', array_map(fn ($t) => html_entity_decode($t['name']), $p['tags'] ?? []));
            if ($m->keywords !== ($tags ?: null)) {
                $m->forceFill(['keywords' => $tags ?: null])->saveQuietly();
            }
            $m->rebuildSearchText();
            $m->refreshPriceRange();
        }

        if ($partial) {
            return; // completare: restul catalogului nu se atinge
        }
        // produse dispărute din sursă
        $ids = array_column($products, 'id');
        foreach (Product::query()->whereNotNull('wc_id')->whereNotIn('wc_id', $ids)->where('status', 'published')->get() as $gone) {
            $gone->update(['status' => 'archived']);
            $this->log('product', $gone->wc_id, null, 'archived', 'warn', null, 'Produsul nu mai există în sursă; a fost arhivat.');
        }
    }

    private static function minor(mixed $raw, int $minorUnit): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        return (int) round(((int) $raw) * (100 / (10 ** $minorUnit)));
    }

    /** Arhivele de etichete nu se păstrează ca pagini; fiecare primește 301 individual către căutare. */
    private function importTagsRedirects(array $tags): void
    {
        foreach ($tags as $t) {
            $from = Redirect::normalize('/eticheta-produs/'.$t['slug']);
            $r = Redirect::query()->firstOrNew(['from_hash' => hash('sha256', $from)]);
            if ($r->exists && $r->source !== 'migration') {
                continue;
            }
            $this->upsert($r, ['from_path' => $from, 'to_path' => '/cautare/?q='.rawurlencode(html_entity_decode($t['name'])), 'code' => 301, 'source' => 'migration'], 'redirect', $t['id']);
        }
    }

    private function importPages(array $pages, array $posts): void
    {
        $system = ['magazin', 'cos', 'finalizare', 'contul-meu', 'favorite', 'compara', 'urmarire-comanda', 'blog', 'sample-page', 'acasa-maistor', 'maistor-build-and-connect-magyar', 'discount-maistor'];
        $commercial = ['plata-si-livrare', 'suport-clienti', 'despre-noi', 'regulament-tombola', 'formularele-de-colectare-de-date-de-pe-website'];
        foreach ($pages as $pg) {
            if (in_array($pg['slug'], $system, true)) {
                $this->log('page', $pg['id'], null, 'skipped', 'info', null, "Pagină de sistem/constructor („{$pg['slug']}”): reconstruită în platformă, nu importată.");

                continue;
            }
            // paginile legale ale vechiului site vorbesc în numele altei firme: se folosesc textele Argento livrate cu aplicația
            if (isset(\App\Support\Legal::PAGES[$pg['slug']])) {
                Page::query()->firstOrCreate(['slug' => $pg['slug']], ['wc_id' => $pg['id'], 'title' => \App\Support\Legal::PAGES[$pg['slug']], 'body' => \App\Support\Legal::source($pg['slug']), 'is_published' => true, 'needs_review' => true]);
                $this->log('page', $pg['id'], null, 'skipped', 'info', null, "Pagina legală „{$pg['slug']}”: text propriu Argento, nu cel importat.");

                continue;
            }
            $m = Page::query()->firstOrNew(['wc_id' => $pg['id']]);
            if ($m->exists) { // conținutul editorial se administrează în platformă după primul import
                $this->log('page', $pg['id'], null, 'unchanged');

                continue;
            }
            $review = in_array($pg['slug'], $commercial, true);
            $this->upsert($m, [
                'slug' => $pg['slug'], 'title' => html_entity_decode($pg['title']['rendered'] ?? $pg['slug'], ENT_QUOTES | ENT_HTML5),
                'body' => self::sanitize($pg['content']['rendered'] ?? ''), 'is_published' => ! $review, 'needs_review' => $review,
            ], 'page', $pg['id']);
            if ($review) {
                $this->log('page', $pg['id'], null, 'note', 'warn', null, "Pagina „{$pg['slug']}” conține text comercial vechi; rămâne nepublicată până la revizuire.");
            }
        }
        foreach ($posts as $post) {
            $m = Page::query()->firstOrNew(['wc_id' => $post['id']]);
            if ($m->exists) {
                $this->log('page', $post['id'], null, 'unchanged');

                continue;
            }
            $slug = 'blog/'.$post['slug'];
            $this->upsert($m, [
                'slug' => $slug, 'title' => html_entity_decode($post['title']['rendered'] ?? $post['slug'], ENT_QUOTES | ENT_HTML5),
                'body' => $body = self::sanitize($post['content']['rendered'] ?? ''),
                // un articol care vorbește în numele vechiului magazin rămâne nepublicat până la rescriere
                'is_published' => ! ($old = (bool) preg_match('/maistor|euro\s*narcis/iu', strip_tags(($post['title']['rendered'] ?? '').' '.$body))), 'needs_review' => $old,
            ], 'page', $post['id']);
            $from = Redirect::normalize(parse_url($post['link'], PHP_URL_PATH) ?: '');
            if ($from !== '/'.$slug) {
                $r = Redirect::query()->firstOrNew(['from_hash' => hash('sha256', $from)]);
                $this->upsert($r, ['from_path' => $from, 'to_path' => '/'.$slug.'/', 'code' => 301, 'source' => 'migration'], 'redirect', $post['id']);
            }
        }
    }

    public static function sanitize(string $html): string
    {
        $html = preg_replace('#<(script|style|noscript|svg|form|iframe)\b.*?</\1>#is', '', $html) ?? $html;
        $html = strip_tags($html, '<p><h2><h3><h4><ul><ol><li><strong><b><em><i><a><br><table><thead><tbody><tr><td><th><blockquote>');
        // păstrează numai href pe linkuri; elimină restul atributelor
        $html = preg_replace_callback('/<(\w+)\b([^>]*)>/', function ($m) {
            if (strtolower($m[1]) === 'a' && preg_match('/href\s*=\s*"(https?:\/\/[^"]*|\/[^"]*|mailto:[^"]*|tel:[^"]*)"/i', $m[2], $h)) {
                return '<a href="'.$h[1].'">';
            }

            return '<'.$m[1].'>';
        }, $html) ?? $html;
        $html = preg_replace('/<p>(\s|&nbsp;)*<\/p>/iu', '', $html) ?? $html;

        return trim(preg_replace("/\n{3,}/", "\n\n", $html) ?? $html);
    }
}
