<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Media;
use Illuminate\Support\Facades\DB;

/**
 * Nicio categorie fără imagine: unde imaginea proprie lipsește sau nu s-a putut descărca, se folosește fotografia
 * unui produs publicat din acea categorie (sau din subcategoriile ei). O imagine bună, aleasă de administrator, nu se schimbă.
 */
class CategoryImages
{
    /** @return array{filled:int,empty:list<string>} câte categorii au primit imagine și care au rămas fără (nu au niciun produs cu fotografie) */
    public function fill(): array
    {
        $cats = Category::query()->with('image')->orderBy('depth')->orderBy('position')->get();
        $good = fn (?Media $m) => $m && $m->path && $m->status === 'ok';
        $used = $cats->filter(fn ($c) => $good($c->image))->pluck('image_media_id')->flip()->all();
        $filled = 0;
        $empty = [];
        foreach ($cats as $c) {
            if ($good($c->image)) {
                continue;
            }
            $ids = $cats->filter(fn ($x) => $x->path === $c->path || str_starts_with($x->path, $c->path.'/'))->pluck('id')->all();
            $candidates = DB::table('product_media')
                ->join('products', 'products.id', '=', 'product_media.product_id')
                ->join('media', 'media.id', '=', 'product_media.media_id')
                ->join('category_product', 'category_product.product_id', '=', 'products.id')
                ->whereIn('category_product.category_id', $ids)->where('products.status', 'published')
                ->where('media.status', 'ok')->whereNotNull('media.path')
                // întâi produsele puse direct în categorie, apoi fotografia principală a produsului
                ->orderByRaw('category_product.category_id = ? desc', [$c->id])->orderBy('product_media.position')->orderBy('products.id')
                ->limit(40)->pluck('media.id')->unique()->values();
            // pe cât se poate, altă fotografie decât cea a categoriilor vecine
            $pick = $candidates->first(fn ($id) => ! isset($used[$id])) ?? $candidates->first();
            if (! $pick) {
                if ($c->is_active) {
                    $empty[] = $c->path;
                }

                continue;
            }
            $used[$pick] = true;
            Category::query()->whereKey($c->id)->update(['image_media_id' => $pick]);
            $filled++;
        }

        return ['filled' => $filled, 'empty' => $empty];
    }
}
