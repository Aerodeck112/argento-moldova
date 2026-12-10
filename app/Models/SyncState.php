<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncState extends Model
{
    protected $guarded = [];

    protected $primaryKey = 'stream';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = ['last_success_at' => 'datetime', 'last_attempt_at' => 'datetime'];
}
