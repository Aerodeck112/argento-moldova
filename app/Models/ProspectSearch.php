<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** O căutare de prospecți făcută de AI pe web: un raion și un sector. */
class ProspectSearch extends Model
{
    protected $guarded = [];

    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime'];

    public const STATUSES = ['queued' => 'În așteptare', 'running' => 'În lucru', 'done' => 'Încheiată', 'failed' => 'Eșuată'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function prospects()
    {
        return $this->hasMany(Prospect::class);
    }
}
