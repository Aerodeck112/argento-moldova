<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportRun extends Model
{
    protected $guarded = [];

    protected $casts = ['summary' => 'array', 'dry_run' => 'boolean', 'started_at' => 'datetime', 'finished_at' => 'datetime'];

    public function items()
    {
        return $this->hasMany(ImportItem::class);
    }
}
