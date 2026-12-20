<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Conținutul paginii „Calitate”. Afirmațiile despre produse sunt ale firmei și se publică numai după ce
 * administratorul le confirmă; ciorna inițială marchează cu [de completat] tot ce nu este încă confirmat.
 */
class Quality
{
    public const TODO = '[de completat';

    public static function data(): array
    {
        return array_replace(self::draft(), Setting::get('quality', []) ?: []);
    }

    public static function draft(): array
    {
        return [
            'published' => false,
            'title' => 'Calitatea produselor Argento',
            'intro' => 'Conectorii pentru lemn, colțarele și papucii de grindă Argento sunt făcuți să țină: tablă zincată, dimensiuni constante și documente pentru fiecare produs. [de completat: confirmați textul]',
            'points' => [
                ['title' => 'Fabricat în România', 'text' => '[de completat: ce game sunt fabricate în fabrica din România și din ce an]'],
                ['title' => 'Tablă mai groasă', 'text' => '[de completat: grosimea tablei pe game, în mm, măsurată]'],
                ['title' => 'Zincare', 'text' => '[de completat: tipul și grosimea stratului de zinc, de exemplu Z275]'],
                ['title' => 'Produse certificate', 'text' => '[de completat: denumirea exactă a certificatului sau a declarației de performanță]'],
            ],
            'specs' => [
                ['label' => 'Grosimea tablei', 'value' => ''],
                ['label' => 'Strat de zinc', 'value' => ''],
                ['label' => 'Țara de fabricație', 'value' => ''],
                ['label' => 'Documente disponibile la cerere', 'value' => ''],
            ],
        ];
    }

    /** Textele care mai conțin marcajul de ciornă; cât timp există, pagina nu poate fi publicată. */
    public static function unfinished(array $d): array
    {
        $bad = [];
        foreach (['title', 'intro'] as $k) {
            if (str_contains((string) ($d[$k] ?? ''), self::TODO)) {
                $bad[] = $k === 'title' ? 'titlu' : 'introducere';
            }
        }
        foreach ($d['points'] ?? [] as $p) {
            if (str_contains(($p['title'] ?? '').($p['text'] ?? ''), self::TODO)) {
                $bad[] = 'argumentul „'.($p['title'] ?? '').'”';
            }
        }

        return $bad;
    }
}
