<?php

namespace App\Support;

use App\Domain\Support\Money;
use App\Models\Media;
use Illuminate\Support\HtmlString;

final class Ui
{
    public static function money(?int $minor): string
    {
        return $minor === null ? '—' : Money::format($minor);
    }

    /** Imagine servită local; folosește miniatura copiată din WooCommerce când există. */
    public static function img(?Media $m, string $alt, string $size = 'thumb', bool $lazy = true, string $sizes = ''): HtmlString
    {
        if (! $m || ! $m->path || $m->status !== 'ok') {
            return new HtmlString('<svg viewBox="0 0 120 120" width="120" height="120" role="img" aria-label="'.e($alt).'"><rect width="120" height="120" fill="#f1f1ef"/><path d="M30 84l20-24 14 16 10-12 16 20z" fill="#d6d6d2"/></svg>');
        }
        $r = $m->renditions ?? [];
        $ok = fn ($k) => isset($r[$k]) && ($r[$k]['status'] ?? '') === 'ok';
        $full = asset('media/'.$m->path);
        if ($size === 'thumb' && $ok('thumb')) {
            $src = asset('media/'.$r['thumb']['path']);
            [$w, $h] = [$r['thumb']['width'] ?? 600, $r['thumb']['height'] ?? 600];
            $srcset = '';
        } else {
            $src = $full;
            [$w, $h] = [$m->width, $m->height];
            $set = [];
            foreach (['768', '800'] as $k) {
                if ($ok($k)) {
                    $set[] = asset('media/'.$r[$k]['path']).' '.$k.'w';
                }
            }
            $srcset = $set && $m->width ? ' srcset="'.implode(', ', $set).', '.$full.' '.$m->width.'w" sizes="'.($sizes ?: '(max-width: 900px) 100vw, 520px').'"' : '';
        }

        return new HtmlString('<img src="'.e($src).'"'.$srcset.' alt="'.e($m->alt ?: $alt).'"'.($w && $h ? ' width="'.$w.'" height="'.$h.'"' : '').($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"').'>');
    }

    /**
     * Descrierile migrate trimit către fișiere găzduite pe maistor.ro. Unde există copia locală
     * (public/media/maistor), legătura este servită de pe acest sit; altfel rămâne neschimbată.
     */
    public static function localMedia(?string $html): string
    {
        return (string) preg_replace_callback('~https?://(?:www\.)?maistor\.ro/wp-content/uploads/([^\s"\'<>)?]+)~i', function ($m) {
            $rel = rawurldecode($m[1]);
            if (str_contains($rel, '..') || ! is_file(public_path('media/maistor/'.$rel))) {
                return $m[0];
            }

            return asset('media/maistor/'.implode('/', array_map('rawurlencode', explode('/', $rel))));
        }, (string) $html);
    }

    public static function jsonLd(array $data): HtmlString
    {
        return new HtmlString('<script type="application/ld+json">'.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG).'</script>');
    }

    public static function breadcrumbLd(array $crumbs): HtmlString
    {
        $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Acasă', 'item' => u('/')]];
        foreach ($crumbs as $i => [$name, $url]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => $url];
        }

        return self::jsonLd(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items]);
    }
}
