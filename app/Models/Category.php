<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class);
    }

    public function image()
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function url(): string
    {
        return url('/categorie-produs/'.$this->path).'/';
    }

    /** @return list<int> ID-ul propriu + toți descendenții */
    public function subtreeIds(): array
    {
        return static::query()->where('path', $this->path)->orWhere('path', 'like', $this->path.'/%')->pluck('id')->all();
    }

    /** @return \Illuminate\Support\Collection<int, Category> de la rădăcină la categoria curentă */
    public function ancestorsAndSelf()
    {
        $chain = collect([$this]);
        $c = $this;
        while ($c->parent_id && ($c = $c->parent)) {
            $chain->prepend($c);
        }

        return $chain;
    }
}
