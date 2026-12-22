<?php

use App\Models\Page;
use App\Support\Legal;
use Illuminate\Database\Migrations\Migration;

/**
 * Înlocuiește paginile legale preluate de pe site-ul din România (maistor.ro, SC Euro Narcis SRL) cu textele pentru
 * Argento Metal SRL, Republica Moldova. O pagină pe care administratorul a rescris-o deja (nu mai conține numele vechi) rămâne neatinsă.
 */
return new class extends Migration
{
    private const OLD = '/maistor|euro\s*narcis/iu';

    public function up(): void
    {
        foreach (Legal::PAGES as $slug => $title) {
            $page = Page::query()->where('slug', $slug)->first();
            if ($page && ! preg_match(self::OLD, (string) $page->body) && ! str_contains((string) $page->body, 'Regulamentul (UE) 2016/679')) {
                continue;
            }
            if (! $page && Page::query()->count() === 0) {
                continue;   // magazin încă gol: paginile sunt create la importul inițial
            }
            $page ??= new Page(['slug' => $slug, 'locale' => 'ro']);
            $page->fill(['title' => $title, 'body' => Legal::source($slug), 'seo_title' => null, 'seo_description' => null, 'is_published' => true, 'needs_review' => true])->save();
        }
        // pagini publicate care vorbesc în numele altei firme: ascunse până la rescriere
        foreach (Page::query()->where('is_published', true)->whereNotIn('slug', array_keys(Legal::PAGES))->get() as $page) {
            // doar textul vizibil: adresele imaginilor pot conține numele vechiului site fără ca articolul să vorbească despre el
            if (preg_match(self::OLD, $page->title.' '.strip_tags((string) $page->body)) || $page->slug === 'formularele-de-colectare-de-date-de-pe-website') {
                $page->update(['is_published' => false, 'needs_review' => true]);
            }
        }
    }

    public function down(): void {}
};
