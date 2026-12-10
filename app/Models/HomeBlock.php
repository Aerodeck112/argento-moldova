<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeBlock extends Model
{
    protected $guarded = [];

    protected $casts = ['data' => 'array', 'is_active' => 'boolean'];

    public const TYPES = [
        'slider' => 'Slider cu imagini', 'configurator' => 'Configurator de dimensiuni', 'hero' => 'Titlu simplu (fără imagini)',
        'categories' => 'Categorii', 'own_brand' => 'Gama proprie', 'new_products' => 'Produse noi', 'brands' => 'Mărci distribuite',
        'partner_cta' => 'Îndemn parteneriat B2B', 'text' => 'Text liber (HTML)',
    ];

    /** Diapozitivele inițiale: fotografii preluate din biblioteca sitului vechi (public/media/slider). */
    public static function defaultSlides(): array
    {
        return [
            ['image' => 'slider/productie.webp', 'tab' => 'Catalog', 'title' => 'Feronerie, elemente de fixare și scule pentru profesioniști', 'text' => 'Catalog cu coduri de articol, dimensiuni și prețuri în MDL. Livrare în Chișinău și ridicare din depozit.', 'button' => 'Vezi catalogul', 'url' => '/magazin/', 'focus' => 'center'],
            ['image' => 'slider/control.webp', 'tab' => 'Dimensiuni', 'title' => 'Găsești piesa după dimensiune', 'text' => 'Alegi diametrul și lungimea și vezi pe loc variantele din catalog, cu cod și preț.', 'button' => 'Deschide configuratorul', 'url' => '/#configurator', 'focus' => 'right'],
            ['image' => 'slider/distribuitor.webp', 'tab' => 'Distribuitori', 'title' => 'Devino distribuitor', 'text' => 'Parteneriat stabil pentru profesioniști: prețuri B2B, standuri de prezentare și reprezentant dedicat.', 'button' => 'Solicită parteneriat', 'url' => '/parteneriat/', 'focus' => 'right'],
            ['image' => 'slider/scule.webp', 'tab' => 'Scule', 'title' => 'Scule și unelte pentru atelier și șantier', 'text' => 'Clești, chei, burghie și accesorii, fiecare cu cod de articol.', 'button' => 'Vezi sculele', 'url' => '/categorie-produs/scule-si-unelte/', 'focus' => 'right'],
        ];
    }

    public function slides(): array
    {
        return collect($this->data['slides'] ?? [])->filter(fn ($s) => ! empty($s['image']) && is_file(public_path('media/'.$s['image'])))->values()->all();
    }
}
