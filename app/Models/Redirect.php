<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $guarded = [];

    protected $casts = ['last_hit_at' => 'datetime'];

    public static function normalize(string $path): string
    {
        $path = '/'.trim(rawurldecode(parse_url($path, PHP_URL_PATH) ?: '/'), '/');

        return mb_strtolower($path);
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $r) {
            $r->from_path = static::normalize($r->from_path);
            $r->from_hash = hash('sha256', $r->from_path);
        });
    }
}
