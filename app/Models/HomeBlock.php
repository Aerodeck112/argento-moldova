<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeBlock extends Model
{
    protected $guarded = [];

    protected $casts = ['data' => 'array', 'is_active' => 'boolean'];
}
