<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prospect extends Model
{
    protected $guarded = [];

    protected $casts = ['verified_on' => 'date', 'next_on' => 'date', 'approved_at' => 'datetime', 'confirmed' => 'array', 'has_outlet' => 'boolean', 'space_available' => 'boolean'];

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public const SECTORS = ['magazin_materiale' => 'Magazin de materiale', 'feronerie' => 'Feronerie', 'constructii' => 'Firmă de construcții', 'acoperisuri' => 'Acoperișuri și tinichigerie', 'instalatii' => 'Instalații și amenajări', 'distribuitor' => 'Distribuitor', 'atelier' => 'Atelier', 'productie' => 'Producător / confecții metalice', 'altul' => 'Altul'];

    public const STATUSES = ['new' => 'Nou', 'approved' => 'Alocat agentului', 'visited' => 'Vizitat', 'converted' => 'Devenit client', 'rejected' => 'Respins'];

    public static function phoneKey(?string $phone): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if ($d === '') {
            return null;
        }
        $d = preg_replace('/^(00373|373|0)/', '', $d);

        return $d !== '' ? $d : null;
    }

    public static function addressKey(?string $district, ?string $locality, ?string $address): ?string
    {
        if (! $address || ! $locality) {
            return null;
        }
        $norm = fn (string $s) => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(\Illuminate\Support\Str::ascii($s))));
        $a = preg_replace('/\b(str|strada|bd|bulevardul|sos|soseaua|nr|or|orasul|s|satul|mun)\b/', '', $norm($address));

        $strip = fn (string $s) => trim(preg_replace('/\s+/', ' ', preg_replace('/\b(str|strada|bd|bulevardul|sos|soseaua|nr|or|orasul|s|satul|mun|municipiul|r|raionul)\b/', '', $norm($s))));

        return mb_substr($strip((string) $district).'|'.$strip($locality).'|'.$strip($address), 0, 190);
    }

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            $p->phone_key = self::phoneKey($p->phone);
            $p->address_key = self::addressKey($p->district, $p->locality_name, $p->address);
        });
    }
}
