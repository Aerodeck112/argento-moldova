<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatLog extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['tools' => 'array', 'created_at' => 'datetime'];
}
