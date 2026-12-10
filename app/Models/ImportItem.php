<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportItem extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['diff' => 'array'];
}
