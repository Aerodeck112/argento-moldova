<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyTermDiscount extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
