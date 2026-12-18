<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Contact din lista de email marketing. Fiecare contact are un segment, un temei și o sursă declarată. */
class MailContact extends Model
{
    protected $guarded = [];

    protected $casts = ['consent_at' => 'datetime', 'unsubscribed_at' => 'datetime'];

    public const SEGMENTS = [
        'retail' => 'Retail (persoane fizice)',
        'constructii' => 'Firme de construcții',
        'acoperisuri' => 'Acoperișuri și tinichigerie',
        'magazine' => 'Magazine de materiale și feronerii',
        'ateliere' => 'Ateliere și producători',
        'instalatii' => 'Instalații și amenajări',
        'altele' => 'Alte firme interesate',
    ];

    public const BASES = [
        'consent' => 'Acord propriu (s-a abonat)',
        'client' => 'Client existent (relație comercială)',
        'public_b2b' => 'Adresă publică de firmă (prim contact B2B)',
    ];

    public const STATUSES = ['pending' => 'Așteaptă confirmarea', 'active' => 'Activ', 'unsubscribed' => 'Dezabonat', 'bounced' => 'Adresă nevalidă'];

    protected static function booted(): void
    {
        static::creating(function (self $c) {
            $c->email = mb_strtolower(trim($c->email));
            $c->token ??= Str::random(40);
        });
    }

    public function unsubscribeUrl(): string
    {
        return url('/dezabonare/'.$this->token.'/');
    }

    /** Segmentul de marketing potrivit unui sector din Radar. */
    public static function segmentForSector(?string $sector): string
    {
        return ['magazin_materiale' => 'magazine', 'feronerie' => 'magazine', 'distribuitor' => 'magazine', 'constructii' => 'constructii', 'acoperisuri' => 'acoperisuri', 'atelier' => 'ateliere', 'productie' => 'ateliere', 'instalatii' => 'instalatii'][$sector] ?? 'altele';
    }
}
