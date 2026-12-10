<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProspectImport extends Model
{
    protected $guarded = [];

    protected $casts = ['report' => 'array', 'verified_on' => 'date'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
