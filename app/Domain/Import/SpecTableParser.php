<?php

namespace App\Domain\Import;

/**
 * Extrage tabelele tehnice din descrierea WooCommerce. Pe argento.md variațiile NU au atribute
 * WooCommerce; dimensiunea, ambalarea și U.M. există doar în aceste tabele, legate prin codul articolului.
 */
final class SpecTableParser
{
    /**
     * @return array{html: string, tables: list<array{header: list<string>, rows: list<list<string>>}>}
     *                                                                                                 html = descrierea fără tabele
     */
    public static function extract(string $html): array
    {
        $tables = [];
        $clean = preg_replace_callback('/<table\b.*?<\/table>/is', function ($m) use (&$tables) {
            $grid = self::grid($m[0]);
            if ($grid === []) {
                return '';
            }
            $header = array_shift($grid['rows']);
            // al doilea rând de antet (sub-coloane sub o celulă cu colspan, ex. DIMENSIUNI => A | B)
            if ($grid['headerSpans'] && $grid['rows'] !== []) {
                $sub = array_shift($grid['rows']);
                foreach ($header as $i => $h) {
                    if (($grid['spanned'][$i] ?? false) && ($sub[$i] ?? '') !== '' && $sub[$i] !== $h) {
                        $header[$i] = preg_match('/^DIMENSIUN/iu', $h) ? $sub[$i] : trim($h.' '.$sub[$i]);
                    }
                }
            }
            $tables[] = ['header' => $header, 'rows' => array_values($grid['rows'])];

            return '';
        }, $html) ?? $html;

        // paragrafe rămase goale
        $clean = preg_replace('/<p[^>]*>(\s|&nbsp;)*<\/p>/iu', '', $clean) ?? $clean;

        return ['html' => trim($clean), 'tables' => $tables];
    }

    /** Desfășoară colspan/rowspan într-o grilă dreptunghiulară. */
    private static function grid(string $tableHtml): array
    {
        preg_match_all('/<tr\b.*?<\/tr>/is', $tableHtml, $trs);
        $rows = [];
        $carry = [];      // col => [rămase, text]
        $spanned = [];    // coloane de antet acoperite de un colspan
        $headerSpans = false;
        foreach ($trs[0] as $r => $tr) {
            preg_match_all('/<t[dh]\b([^>]*)>(.*?)<\/t[dh]>/is', $tr, $cells, PREG_SET_ORDER);
            if ($cells === []) {
                continue;
            }
            $row = [];
            $col = 0;
            foreach ($cells as $c) {
                while (isset($carry[$col]) && $carry[$col][0] > 0) {
                    $row[$col] = $carry[$col][1];
                    $carry[$col][0]--;
                    $col++;
                }
                $text = trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($c[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
                $cs = preg_match('/colspan\s*=\s*"?(\d+)/i', $c[1], $mm) ? max(1, (int) $mm[1]) : 1;
                $rs = preg_match('/rowspan\s*=\s*"?(\d+)/i', $c[1], $mm) ? max(1, (int) $mm[1]) : 1;
                for ($k = 0; $k < $cs; $k++) {
                    $row[$col] = $text;
                    if ($rows === [] && $cs > 1) {
                        $spanned[$col] = true;
                        $headerSpans = true;
                    }
                    if ($rs > 1) {
                        $carry[$col] = [$rs - 1, $text];
                    }
                    $col++;
                }
            }
            while (isset($carry[$col]) && $carry[$col][0] > 0) {
                $row[$col] = $carry[$col][1];
                $carry[$col][0]--;
                $col++;
            }
            $rows[] = $row;
        }
        if ($rows === []) {
            return [];
        }
        $width = max(array_map('count', $rows));
        $rows = array_map(fn ($r) => array_pad($r, $width, ''), $rows);

        return ['rows' => $rows, 'spanned' => $spanned, 'headerSpans' => $headerSpans];
    }

    /** Rolul unei coloane după antet. */
    public static function role(string $header): string
    {
        $h = mb_strtoupper(trim($header));
        $h = strtr($h, ['Ă' => 'A', 'Â' => 'A', 'Î' => 'I', 'Ș' => 'S', 'Ț' => 'T']);

        return match (true) {
            $h === '' => 'ignore',
            (bool) preg_match('/^(POZA|FOTO|IMAGINE)/', $h) => 'ignore',
            (bool) preg_match('/PRET|PRICE|RON\\b|EUR\\b/', $h) => 'ignore', // prețuri din tabele-sursă (alte monede): nu se afișează
            (bool) preg_match('/^(DENUMIRE|DENUMRIE)/', $h) => 'name',
            (bool) preg_match('/^COD\b/', $h) => 'sku',
            (bool) preg_match('/^(DIMEN|MARIME)/', $h) => 'dimension',
            (bool) preg_match('/^U\.?\s?M\.?$/', $h) => 'unit',
            (bool) preg_match('/MINIM|\\bMIN\\b/', $h) => 'min_qty',
            (bool) preg_match('/^(CANT|AMBALARE BUC)/', $h) => 'pack_qty',
            (bool) preg_match('/^(MOD AMBALARE|AMBALARE)$/', $h) => 'packaging',
            default => 'attribute',
        };
    }

    /**
     * Leagă rândurile de codurile cunoscute ale produsului. Potrivirea ignoră spațiile și majusculele
     * și acceptă celule de forma „COD text suplimentar”.
     *
     * @param  list<array{header: list<string>, rows: list<list<string>>}>  $tables
     * @param  list<string>  $skus
     * @return array<string, array{label: ?string, unit: ?string, packaging: ?string, pack_qty: ?int, attributes: array<string,string>}>  cheie = SKU
     */
    public static function bySku(array $tables, array $skus): array
    {
        $norm = fn (string $x) => mb_strtoupper(preg_replace('/\s+/u', '', $x) ?? $x);
        $known = [];
        foreach ($skus as $sku) {
            $known[$norm($sku)] = $sku;
        }
        uksort($known, fn ($a, $b) => strlen($b) <=> strlen($a)); // cel mai lung cod întâi
        $out = [];
        foreach ($tables as $table) {
            $roles = array_map([self::class, 'role'], $table['header']);
            $skuCol = array_search('sku', $roles, true);
            if ($skuCol === false) {
                continue;
            }
            foreach ($table['rows'] as $row) {
                $cell = $norm($row[$skuCol] ?? '');
                if ($cell === '') {
                    continue;
                }
                $sku = $known[$cell] ?? null;
                if ($sku === null) {
                    foreach ($known as $n => $orig) {
                        if (str_starts_with($cell, $n) && ! ctype_alnum(substr($cell, strlen($n), 1)) ) {
                            $sku = $orig;
                            break;
                        }
                    }
                }
                if ($sku === null || isset($out[$sku])) {
                    continue;
                }
                $rec = ['label' => null, 'unit' => null, 'packaging' => null, 'pack_qty' => null, 'attributes' => []];
                $dims = [];
                foreach ($roles as $i => $role) {
                    $v = $row[$i] ?? '';
                    if ($v === '' || preg_match('/^[\-–—]+$/u', $v)) {
                        continue;
                    }
                    switch ($role) {
                        case 'dimension': $dims[] = $v;
                            break;
                        case 'name': $rec['name'] = $v;
                            break;
                        case 'unit': $rec['unit'] = mb_strtolower($v);
                            break;
                        case 'packaging': $rec['packaging'] = trim(($rec['packaging'] ? $rec['packaging'].' · ' : '').$v);
                            break;
                        case 'pack_qty':
                            if (preg_match('/^\d+$/', $v)) {
                                $rec['pack_qty'] = (int) $v;
                            } else {
                                $rec['packaging'] = trim(($rec['packaging'] ? $rec['packaging'].' · ' : '').$v);
                            }
                            break;
                        case 'attribute': $rec['attributes'][self::cleanName($table['header'][$i])] = $v;
                            break;
                    }
                }
                if ($dims !== []) {
                    $rec['label'] = implode(' · ', array_unique($dims));
                    $rec['attributes'] = ['Dimensiune' => $rec['label']] + $rec['attributes'];
                } elseif ($rec['attributes'] !== []) {
                    // coloane A/B/C numerice => „160×98×45”; restul atributelor urmează cu numele lor
                    $abc = [];
                    $rest = [];
                    foreach ($rec['attributes'] as $k => $v) {
                        if (preg_match('/^[A-E]\b/u', $k) && preg_match('/^\d+([.,]\d+)?$/', $v)) {
                            $abc[] = $v;
                        } else {
                            $rest[] = "{$k} {$v}";
                        }
                    }
                    $rec['label'] = trim(implode('×', $abc).(count($abc) > 1 && $rest ? ' · ' : (count($abc) === 1 ? ' ' : '')).implode(' · ', count($abc) === 1 ? array_map(fn ($k, $v) => "{$k} {$v}", array_keys($rec['attributes']), $rec['attributes']) : $rest));
                    if (count($abc) === 1) {
                        $rec['label'] = implode(' · ', array_map(fn ($k, $v) => "{$k} {$v}", array_keys($rec['attributes']), $rec['attributes']));
                    }
                } elseif (isset($rec['name'])) {
                    $rec['label'] = $rec['name'];
                }
                unset($rec['name']);
                $out[$sku] = $rec;
            }
        }

        return $out;
    }

    private static function cleanName(string $h): string
    {
        return trim(preg_replace('/\s+/', ' ', $h) ?? $h);
    }
}
