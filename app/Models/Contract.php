<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contract extends Model
{
    protected $guarded = [];

    protected $casts = ['signed_on' => 'date', 'expires_on' => 'date'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function files()
    {
        return $this->hasMany(FieldFile::class, 'owner_id')->where('owner_type', 'contract')->orderBy('page');
    }
}
