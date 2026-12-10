<?php

namespace App\Domain\Catalog;

/**
 * Normalizare comună pentru indexare și interogare:
 * fără diacritice, litere mici, „40 × 40” / „40*40” / „40х40” (chirilic) => „40x40”.
 */
final class SearchNormalizer
{
    private const MAP = [
        'ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't',
        'Ă' => 'a', 'Â' => 'a', 'Î' => 'i', 'Ș' => 's', 'Ş' => 's', 'Ț' => 't', 'Ţ' => 't',
        'é' => 'e', 'è' => 'e', 'ö' => 'o', 'ü' => 'u', 'ä' => 'a', 'ß' => 'ss',
    ];

    public static function normalize(string $text): string
    {
        $t = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = mb_strtolower(strtr($t, self::MAP));
        // separatorul de dimensiuni între cifre
        $t = preg_replace('/(?<=\d)\s*[×xх\*]\s*(?=\d)/u', 'x', $t) ?? $t;
        // virgulă zecimală între cifre => punct (2,5 => 2.5)
        $t = preg_replace('/(?<=\d),(?=\d)/', '.', $t) ?? $t;
        $t = preg_replace('/[^\p{L}\p{N}\.\-\/x]+/u', ' ', $t) ?? $t;

        return trim(preg_replace('/\s+/', ' ', $t) ?? $t);
    }

    /** @return list<string> */
    public static function tokens(string $query): array
    {
        $n = self::normalize($query);

        return $n === '' ? [] : array_values(array_unique(array_filter(explode(' ', $n), fn ($w) => $w !== '' && $w !== '-')));
    }

    public static function key(string $value): string
    {
        return mb_substr(self::normalize($value), 0, 191);
    }
}
