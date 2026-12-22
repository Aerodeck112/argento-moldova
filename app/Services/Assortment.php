<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Asortimentul site-ului după lista de stoc: rămân vizibile doar variantele ale căror coduri sunt în listă.
 * Nimic nu este șters din baza de date: variantele în plus sunt dezactivate, iar produsele rămase fără variante sunt arhivate,
 * astfel încât comenzile vechi rămân întregi și operația poate fi anulată.
 * Codurile care încep cu 373 sunt codurile pentru Republica Moldova ale acelorași articole: se potrivesc cu articolul de pe site
 * care are același cod după primele trei cifre.
 */
class Assortment
{
    public const BUNDLED = 'database/data/stoc-md-2026-12-22.csv';

    public static function norm(string $code): string
    {
        return strtoupper(rtrim(preg_replace('/\s+/u', '', $code), '.'));
    }

    /** @return array<int, array{code: string, name: string}> */
    public function read(string $path): array
    {
        $rows = str_ends_with(strtolower($path), '.xlsx') ? $this->xlsx($path) : $this->csv($path);
        $out = [];
        foreach ($rows as $r) {
            $a = trim((string) ($r[0] ?? ''));
            $b = trim((string) ($r[1] ?? ''));
            if ($a === '' || in_array(mb_strtolower($a), ['cod', 'denumire, cod', 'denumire', 'sku'], true)) {
                continue;
            }
            // „DENUMIRE, COD” într-o singură celulă (exportul din contabilitate) sau codul singur în prima coloană
            if (str_contains($a, ',')) {
                $i = strrpos($a, ',');
                [$name, $code] = [trim(substr($a, 0, $i)), trim(substr($a, $i + 1))];
            } else {
                [$name, $code] = [is_numeric($b) ? '' : $b, $a];
            }
            if ($code !== '' && mb_strlen($code) <= 64) {
                $out[self::norm($code)] = ['code' => $code, 'name' => $name];
            }
        }
        if (count($out) < 5) {
            throw ValidationException::withMessages(['file' => 'Nu am găsit coduri de produs în fișier. Prima coloană trebuie să conțină „denumire, cod” sau doar codul.']);
        }

        return array_values($out);
    }

    private function csv(string $path): array
    {
        $rows = [];
        $h = fopen($path, 'r');
        $first = (string) fgets($h);
        $sep = substr_count($first, ';') > substr_count($first, ',') && ! str_contains($first, '"') ? ';' : ',';
        rewind($h);
        while (($r = fgetcsv($h, 0, $sep, '"', '\\')) !== false) {
            $rows[] = $r;
        }
        fclose($h);

        return $rows;
    }

    /** Cititor minim de .xlsx (prima foaie, primele două coloane), fără bibliotecă externă. */
    private function xlsx(string $path): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => 'Fișierul Excel nu poate fi deschis.']);
        }
        $strings = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            foreach (simplexml_load_string($xml)->si as $si) {
                $t = isset($si->t) ? (string) $si->t : '';
                foreach ($si->r as $run) {
                    $t .= (string) $run->t;
                }
                $strings[] = $t;
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) {
            throw ValidationException::withMessages(['file' => 'Fișierul Excel nu are nicio foaie.']);
        }
        $rows = [];
        foreach (simplexml_load_string($sheet)->sheetData->row as $row) {
            $r = [];
            foreach ($row->c as $c) {
                $col = preg_replace('/\d+/', '', (string) $c['r']);
                if (! in_array($col, ['A', 'B'], true)) {
                    continue;
                }
                $type = (string) $c['t'];
                $val = $type === 's' ? ($strings[(int) $c->v] ?? '') : ($type === 'inlineStr' ? (string) $c->is->t : (string) $c->v);
                $r[$col === 'A' ? 0 : 1] = $val;
            }
            $rows[] = $r;
        }

        return $rows;
    }

    /** Compară lista cu site-ul, fără să schimbe nimic. */
    public function plan(array $list): array
    {
        $variants = Variant::query()->get(['id', 'product_id', 'sku', 'is_active']);
        $byCode = [];
        $bySuffix = [];
        foreach ($variants as $v) {
            $n = self::norm((string) $v->sku);
            $byCode[$n][] = $v->id;
            $bySuffix[substr($n, 3)][$n][] = $v->id;
        }
        $keep = [];
        $missing = [];
        $exact = $md = 0;
        foreach ($list as $row) {
            $n = self::norm($row['code']);
            if (isset($byCode[$n])) {
                $exact++;
                $keep = array_merge($keep, $byCode[$n]);
            } elseif (str_starts_with($n, '373') && strlen($n) > 6 && count($bySuffix[substr($n, 3)] ?? []) === 1) {
                $md++;
                $keep = array_merge($keep, array_merge(...array_values($bySuffix[substr($n, 3)])));
            } else {
                $missing[] = $row;
            }
        }
        $keep = array_flip($keep);
        $per = [];
        foreach ($variants as $v) {
            $per[$v->product_id] ??= ['all' => 0, 'keep' => 0];
            $per[$v->product_id]['all']++;
            $per[$v->product_id]['keep'] += isset($keep[$v->id]) ? 1 : 0;
        }

        // un produs publicat fără nicio variantă nu are cod, deci nu poate fi în listă
        foreach (Product::query()->published()->doesntHave('variants')->pluck('id') as $id) {
            $per[$id] = ['all' => 0, 'keep' => 0];
        }

        return [
            'list' => count($list), 'exact' => $exact, 'md' => $md, 'missing' => $missing,
            'keep' => array_keys($keep),
            'remove' => $variants->filter(fn ($v) => ! isset($keep[$v->id]))->pluck('id')->all(),
            'variants' => $variants->count(),
            'products_all' => count($per),
            'products_gone' => array_keys(array_filter($per, fn ($p) => $p['keep'] === 0)),
            'products_partial' => count(array_filter($per, fn ($p) => $p['keep'] > 0 && $p['keep'] < $p['all'])),
        ];
    }

    /** Aplică planul. Ține minte exact ce a schimbat, ca operația să poată fi anulată. */
    public function apply(array $plan, string $source): array
    {
        if (count($plan['keep']) < 20 || count($plan['keep']) < 0.1 * $plan['variants']) {
            throw ValidationException::withMessages(['file' => 'Lista se potrivește cu prea puține produse de pe site ('.count($plan['keep']).'). Nu am schimbat nimic: verificați fișierul.']);
        }

        return DB::transaction(function () use ($plan, $source) {
            $off = Variant::query()->whereIn('id', $plan['remove'])->where('is_active', true)->pluck('id')->all();
            $on = Variant::query()->whereIn('id', $plan['keep'])->where('is_active', false)->pluck('id')->all();
            foreach (array_chunk($off, 500) as $c) {
                Variant::query()->whereIn('id', $c)->update(['is_active' => false]);
            }
            foreach (array_chunk($on, 500) as $c) {
                Variant::query()->whereIn('id', $c)->update(['is_active' => true]);
            }
            $archived = Product::query()->whereIn('id', $plan['products_gone'])->where('status', 'published')->pluck('id')->all();
            Product::query()->whereIn('id', $archived)->update(['status' => 'archived']);
            $touched = Variant::query()->whereIn('id', array_merge($off, $on))->distinct()->pluck('product_id');
            Product::query()->whereIn('id', $touched)->whereNotIn('id', $archived)->get()->each(function (Product $p) {
                $p->refreshPriceRange();
                $p->rebuildSearchText();
            });
            $cats = $this->hideEmptyCategories();
            $run = ['at' => now()->toIso8601String(), 'source' => $source, 'variants_off' => $off, 'variants_on' => $on, 'products_archived' => $archived, 'categories_off' => $cats];
            Setting::put('assortment_last', $run);
            AuditLog::record('assortment.apply', null, null, ['source' => $source, 'variants_off' => count($off), 'variants_on' => count($on), 'products_archived' => count($archived), 'categories_off' => count($cats)]);

            return ['variants_off' => count($off), 'variants_on' => count($on), 'products_archived' => count($archived), 'categories_off' => count($cats)];
        });
    }

    /** Ascunde categoriile active rămase fără niciun produs publicat, nici în subcategorii. */
    private function hideEmptyCategories(): array
    {
        $has = array_flip(array_merge(
            DB::table('category_product')->join('products', 'products.id', '=', 'category_product.product_id')->where('products.status', 'published')->distinct()->pluck('category_id')->all(),
            Product::query()->published()->whereNotNull('primary_category_id')->distinct()->pluck('primary_category_id')->all(),
        ));
        $off = [];
        foreach (Category::query()->orderByDesc('depth')->get(['id', 'parent_id', 'is_active']) as $c) {
            if (isset($has[$c->id])) {
                if ($c->parent_id) {
                    $has[$c->parent_id] = true;   // părintele unei categorii cu produse rămâne vizibil
                }
            } elseif ($c->is_active) {
                $off[] = $c->id;
            }
        }
        Category::query()->whereIn('id', $off)->update(['is_active' => false]);

        return $off;
    }

    /** Anulează ultima aplicare: readuce exact variantele, produsele și categoriile schimbate atunci. */
    public function undo(): ?array
    {
        $run = Setting::get('assortment_last');
        if (! $run || ! empty($run['undone_at'])) {
            return null;
        }

        return DB::transaction(function () use ($run) {
            foreach (array_chunk($run['variants_off'], 500) as $c) {
                Variant::query()->whereIn('id', $c)->update(['is_active' => true]);
            }
            foreach (array_chunk($run['variants_on'], 500) as $c) {
                Variant::query()->whereIn('id', $c)->update(['is_active' => false]);
            }
            Product::query()->whereIn('id', $run['products_archived'])->where('status', 'archived')->update(['status' => 'published']);
            Category::query()->whereIn('id', $run['categories_off'])->update(['is_active' => true]);
            Product::query()->whereIn('id', Variant::query()->whereIn('id', array_merge($run['variants_off'], $run['variants_on']))->distinct()->pluck('product_id'))->get()->each(function (Product $p) {
                $p->refreshPriceRange();
                $p->rebuildSearchText();
            });
            Setting::put('assortment_last', $run + ['undone_at' => now()->toIso8601String()]);
            AuditLog::record('assortment.undo', null, null, ['from' => $run['at']]);

            return ['variants' => count($run['variants_off']), 'products' => count($run['products_archived']), 'categories' => count($run['categories_off'])];
        });
    }
}
