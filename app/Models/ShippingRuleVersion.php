<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingRuleVersion extends Model
{
    protected $guarded = [];

    protected $casts = ['rules' => 'array'];
}
