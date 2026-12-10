<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stand extends Model
{
    protected $guarded = [];

    protected $casts = ['installed_on' => 'date', 'last_checked_on' => 'date'];

    public function model()
    {
        return $this->belongsTo(StandModel::class, 'stand_model_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function events()
    {
        return $this->hasMany(StandEvent::class);
    }

    public const STATUSES = ['proposed' => 'Propus', 'approved' => 'Aprobat', 'installed' => 'Instalat', 'withdrawn' => 'Retras', 'rejected' => 'Respins'];

    public const EVENTS = ['proposed' => 'Propunere', 'approved' => 'Aprobare', 'rejected' => 'Respingere', 'installed' => 'Instalare', 'checked' => 'Verificare', 'refilled' => 'Completare', 'relocated' => 'Relocare', 'withdrawn' => 'Retragere'];

    public const GOODS = ['expusa' => 'Expusă', 'livrata' => 'Livrată', 'facturata' => 'Facturată', 'custodie' => 'În custodie (conform contractului)'];
}
