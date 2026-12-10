<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $guarded = [];

    protected $casts = ['is_own_range' => 'boolean'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function logo()
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }
}
