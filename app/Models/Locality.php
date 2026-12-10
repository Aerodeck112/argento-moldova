<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Locality extends Model
{
    protected $guarded = [];

    public function zone()
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    protected static function booted(): void
    {
        static::saving(fn (Locality $l) => $l->key = \App\Domain\Shipping\ShippingRules::localityKey($l->name, $l->district));
    }
}
