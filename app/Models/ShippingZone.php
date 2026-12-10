<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    protected $guarded = [];

    protected $casts = ['free_eligible' => 'boolean', 'is_active' => 'boolean'];

    public function localities()
    {
        return $this->hasMany(Locality::class);
    }
}
