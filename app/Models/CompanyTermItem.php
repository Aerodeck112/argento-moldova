<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyTermItem extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['threshold_eligible' => 'boolean'];

    public function variant()
    {
        return $this->belongsTo(Variant::class);
    }
}
