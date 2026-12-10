<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockLevel extends Model
{
    protected $guarded = [];

    protected $casts = ['as_of' => 'datetime', 'qty' => 'float'];
}
