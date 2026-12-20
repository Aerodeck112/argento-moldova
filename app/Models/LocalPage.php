<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocalPage extends Model
{
    protected $guarded = [];

    protected $casts = ['is_published' => 'boolean'];

    /** Regiunile publicate, în ordinea din configurare. */
    public static function published(): array
    {
        $off = static::query()->where('is_published', false)->pluck('slug')->all();

        return array_diff_key(config('local_seo.regions'), array_flip($off));
    }

    public static function url(string $slug, string $lang = 'ro'): string
    {
        return u(($lang === 'ru' ? '/ru/dostavka/' : '/livrare/').$slug.'/');
    }

    public static function hubUrl(string $lang = 'ro'): string
    {
        return u($lang === 'ru' ? '/ru/dostavka/' : '/livrare-in-moldova/');
    }
}
