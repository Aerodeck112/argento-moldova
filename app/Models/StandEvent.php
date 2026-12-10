<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StandEvent extends Model
{
    protected $guarded = [];

    public function stand()
    {
        return $this->belongsTo(Stand::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function files()
    {
        return $this->hasMany(FieldFile::class, 'owner_id')->where('owner_type', 'stand_event');
    }
}
