<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $guarded = [];

    protected $casts = ['visited_at' => 'datetime', 'received_at' => 'datetime', 'payment_promise_on' => 'date', 'return_on' => 'date', 'lat' => 'float', 'lng' => 'float'];

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function prospect()
    {
        return $this->belongsTo(Prospect::class);
    }

    public function files()
    {
        return $this->hasMany(FieldFile::class, 'owner_id')->where('owner_type', 'visit');
    }

    public function place(): string
    {
        return $this->company ? $this->company->name.($this->outlet ? ' — '.$this->outlet->name : '') : ($this->prospect?->name ?? '—');
    }
}
