<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeLog extends Model
{
    protected $guarded = [];

    protected $table = 'exchange_log';

    protected $casts = ['next_attempt_at' => 'datetime'];

    public function related()
    {
        return $this->morphTo();
    }
}
