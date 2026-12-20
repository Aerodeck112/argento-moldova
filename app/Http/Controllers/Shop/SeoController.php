<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;

class SeoController extends Controller
{
    public function robots()
    {
        $lines = config('argento.staging')
            ? ['User-agent: *', 'Disallow: /']
            : ['User-agent: *', 'Disallow: /admin/', 'Disallow: /portal/', 'Disallow: /agent/', 'Disallow: /contul-meu/', 'Disallow: /cos/', 'Disallow: /finalizare/', 'Disallow: /comanda/', 'Disallow: /cautare/', 'Disallow: /*?marca', 'Disallow: /*?a%5B', 'Disallow: /*?ordonare', '',
                // asistenții AI pot citi paginile publice, cu aceleași excepții ca motoarele de căutare
                'User-agent: GPTBot', 'User-agent: OAI-SearchBot', 'User-agent: ChatGPT-User', 'User-agent: ClaudeBot', 'User-agent: Claude-SearchBot', 'User-agent: PerplexityBot', 'User-agent: Google-Extended',
                'Disallow: /admin/', 'Disallow: /portal/', 'Disallow: /agent/', 'Disallow: /contul-meu/', 'Disallow: /cos/', 'Disallow: /finalizare/', 'Disallow: /comanda/', '',
                'Sitemap: '.u('/sitemap.xml')];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function index()
    {
        $maps = ['produse', 'categorii', 'marci', 'pagini', 'livrare'];

        return $this->xml('<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.implode('', array_map(fn ($m) => '<sitemap><loc>'.e(u("/sitemap-{$m}.xml")).'</loc></sitemap>', $maps)).'</sitemapindex>');
    }

    public function map(string $type)
    {
        $urls = match ($type) {
            'produse' => Product::query()->published()->orderBy('id')->get(['slug', 'updated_at'])->map(fn ($p) => [$p->url(), $p->updated_at]),
            'categorii' => Category::query()->where('is_active', true)->whereHas('products', fn ($q) => $q->published())->orWhere(fn ($q) => $q->where('is_active', true)->whereHas('children'))->get()->map(fn ($c) => [$c->url(), $c->updated_at]),
            'marci' => Brand::query()->whereHas('products', fn ($q) => $q->published())->get()->map(fn ($b) => [u('/brand/'.$b->slug).'/', $b->updated_at]),
            'pagini' => collect([[u('/'), null], [u('/magazin/'), null], [u('/plata-si-livrare/'), null], [u('/parteneriat/'), null], [u('/despre-noi/'), null], [u('/contact/'), null], [u('/solicita-oferta/'), null]])
                ->concat((\App\Models\Setting::get('quality', [])['published'] ?? false) ? [[u('/calitate/'), null]] : [])
                ->concat(Page::query()->where('is_published', true)->get()->map(fn ($p) => [u('/'.$p->slug).'/', $p->updated_at])),
            'livrare' => collect([[\App\Models\LocalPage::hubUrl(), null], [\App\Models\LocalPage::hubUrl('ru'), null]])
                ->concat(collect(array_keys(\App\Models\LocalPage::published()))->flatMap(fn ($s) => [[\App\Models\LocalPage::url($s), null], [\App\Models\LocalPage::url($s, 'ru'), null]])),
            default => abort(404),
        };
        $body = $urls->map(fn ($u) => '<url><loc>'.e($u[0]).'</loc>'.($u[1] ? '<lastmod>'.$u[1]->toDateString().'</lastmod>' : '').'</url>')->implode('');

        return $this->xml('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$body.'</urlset>');
    }

    private function xml(string $body)
    {
        return response('<?xml version="1.0" encoding="UTF-8"?>'.$body, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
