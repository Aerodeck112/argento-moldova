<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerRequest extends Model
{
    protected $guarded = [];

    protected $casts = ['sales_channels' => 'array', 'product_interests' => 'array', 'needs_display' => 'boolean', 'consent_at' => 'datetime'];
}
