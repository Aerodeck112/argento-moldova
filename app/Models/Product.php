<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = ['spec_table' => 'array', 'origin_confirmed' => 'boolean', 'wc_modified_at' => 'datetime'];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function primaryCategory()
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function variants()
    {
        return $this->hasMany(Variant::class)->orderBy('position')->orderBy('id');
    }

    public function media()
    {
        return $this->belongsToMany(Media::class, 'product_media')->withPivot('position')->orderBy('product_media.position');
    }

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }

    public function url(): string
    {
        return u('/produs/'.$this->slug).'/';
    }

    /** Reconstruiește indexul de căutare: denumire, coduri (cu și fără spații), dimensiuni, marcă, categorii, etichete. */
    public function rebuildSearchText(): void
    {
        $n = fn (?string $x) => \App\Domain\Catalog\SearchNormalizer::normalize((string) $x);
        $parts = [$n($this->name), $n($this->brand?->name), $n($this->categories()->pluck('name')->join(' ')), $n($this->keywords)];
        foreach ($this->variants()->where('is_active', true)->get() as $v) {   // codurile scoase din asortiment nu mai sunt găsite
            $parts[] = $n($v->sku);
            $parts[] = mb_strtolower(preg_replace('/\s+/', '', (string) $v->sku) ?? '');
            $parts[] = $n($v->label);
            $parts[] = $n(implode(' ', $v->attributes ?? []));
            // dimensiuni pe coloane separate (A, B, C) devin căutabile ca „40x40” și „40x40x2”
            $nums = array_values(array_filter(array_map(fn ($x) => str_replace(',', '.', (string) $x), $v->attributes ?? []), fn ($x) => (bool) preg_match('/^\d+(\.\d+)?$/', $x)));
            if (count($nums) >= 2) {
                $parts[] = implode('x', $nums);
                $parts[] = $nums[0].'x'.$nums[1];
            }
        }
        $this->forceFill(['search_text' => implode(' ', array_unique(array_filter(explode(' ', implode(' ', $parts)))))])->saveQuietly();
    }

    public function refreshPriceRange(): void
    {
        $prices = $this->variants()->where('is_active', true)->whereNotNull('price_minor')->pluck('price_minor');
        $this->forceFill(['min_price_minor' => $prices->min(), 'max_price_minor' => $prices->max()])->saveQuietly();
    }
}
