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
        return url('/produs/'.$this->slug).'/';
    }

    public function refreshPriceRange(): void
    {
        $prices = $this->variants()->where('is_active', true)->whereNotNull('price_minor')->pluck('price_minor');
        $this->forceFill(['min_price_minor' => $prices->min(), 'max_price_minor' => $prices->max()])->saveQuietly();
    }
}
