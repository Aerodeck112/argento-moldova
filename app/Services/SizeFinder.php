<?php

namespace App\Services;

use App\Models\Variant;
use Illuminate\Support\Facades\Cache;

/**
 * Configuratorul de dimensiuni de pe prima pagină: indexul variantelor care au
 * diametru și lungime citibile din datele migrate (eticheta variantei sau atributele
 * „Diametrul filetului” / „Lungime șurub”). Variantele fără ambele valori nu intră în index.
 */
class SizeFinder
{
    public const CACHE_KEY = 'size-finder-index-v2';

    /** „6,0×80”, „M10 x 160 mm”, „12X050” → [diametru, lungime] în mm; altfel null. */
    public static function parse(?string $label): ?array
    {
        $s = mb_strtolower(trim((string) $label));
        $s = str_replace([',', '×', '*', 'х'], ['.', 'x', 'x', 'x'], $s);
        if (! preg_match('/^(m|ø)?\s*(\d{1,2}(?:\.\d{1,2})?)\s*(?:mm)?\s*x\s*(\d{1,4}(?:\.\d)?)\s*(?:mm)?$/u', rtrim($s, '* '), $m)) {
            return null;
        }
        $d = (float) $m[2];
        $l = (float) $m[3];
        if ($d < 1 || $d > 30 || $l < 5 || $l > 1500 || $l <= $d) {
            return null;
        }

        return [$d, $l, $m[1] === 'm'];
    }

    public static function shape(string $text, bool $metric): string
    {
        $t = mb_strtolower($text);
        if (str_contains($t, 'burghi')) {
            return 'drill';
        }
        if ($metric || preg_match('/bol[țt]|hexagonal|tij[aă] filetat/u', $t)) {
            return 'bolt';
        }
        if (preg_match('/[șs]urub|holz|autoforant|autofiletant/u', $t)) {
            return 'screw';
        }

        return 'rod';
    }

    public function index(): array
    {
        return Cache::remember(self::CACHE_KEY, 600, fn () => $this->build());
    }

    public function build(): array
    {
        $products = [];
        $groups = [];
        $rows = [];
        $variants = Variant::query()->where('is_active', true)->whereNotNull('price_minor')->where('price_minor', '>', 0)
            ->whereHas('product', fn ($q) => $q->published())
            ->with(['product.primaryCategory', 'product.media'])->orderBy('id')->get();
        foreach ($variants as $v) {
            $attrs = collect($v->getAttribute('attributes') ?? []);
            $size = self::parse($v->label);
            if (! $size) {
                $d = $l = null;
                foreach ($attrs as $name => $value) {
                    $n = mb_strtolower((string) $name);
                    $num = (float) str_replace(',', '.', preg_replace('/[^0-9.,]/', '', (string) $value));
                    if (str_starts_with($n, 'diametrul filetului')) {
                        $d = $num;
                    } elseif (preg_match('/^lungime [sș]urub/u', $n)) {
                        $l = $num;
                    }
                }
                if (! $d || ! $l || $l <= $d) {
                    continue;
                }
                $size = [$d, $l, false];
            }
            $p = $v->product;
            if (! isset($products[$p->id])) {
                $group = $p->primaryCategory?->name ?: 'Altele';
                $groups[$group] ??= count($groups);
                $thumb = $p->media->first();
                $r = $thumb?->renditions['thumb'] ?? null;
                $products[$p->id] = [
                    'i' => count($products), 'n' => $p->name, 'u' => parse_url($p->url(), PHP_URL_PATH), 'g' => $groups[$group],
                    'm' => $thumb && $thumb->status === 'ok' ? '/media/'.(($r['status'] ?? '') === 'ok' ? $r['path'] : $thumb->path) : null,
                    's' => self::shape($p->name, $size[2]),
                ];
            }
            $rows[] = [$v->id, $products[$p->id]['i'], $size[0], $size[1], (string) $v->sku, (int) $v->price_minor, $v->unit, (int) $v->min_qty];
        }

        return [
            'groups' => array_keys($groups),
            'products' => array_map(fn ($p) => [$p['n'], $p['u'], $p['m'], $p['g'], $p['s']], array_values($products)),
            'variants' => $rows,
        ];
    }
}
