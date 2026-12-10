<?php

namespace App\Domain\Support;

/**
 * Sume în MDL, păstrate ca întreg în bani (1 MDL = 100 bani).
 * Toate calculele comerciale lucrează pe întregi; rotunjirea este explicită.
 */
final class Money
{
    public static function fromDecimal(string|int|float $value): int
    {
        $s = str_replace([' ', "\u{00A0}"], '', (string) $value);
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = str_replace('.', '', $s); // 1.234,56
        }
        $s = str_replace(',', '.', $s);
        if (! is_numeric($s)) {
            throw new \InvalidArgumentException("Sumă invalidă: {$value}");
        }

        return (int) round(((float) $s) * 100, 0, PHP_ROUND_HALF_UP);
    }

    public static function format(int $minor, bool $withCurrency = true): string
    {
        $out = number_format($minor / 100, 2, ',', '.');

        return $withCurrency ? $out.' MDL' : $out;
    }

    /** Pentru date structurate (schema.org) și exporturi: 123.90 */
    public static function decimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }

    /**
     * Aplică un procent exprimat în sutimi de procent (basis points: 12,5% = 1250)
     * și rotunjește jumătatea în sus, la ban.
     */
    public static function percentOf(int $minor, int $basisPoints): int
    {
        return intdiv($minor * $basisPoints + 5000, 10000);
    }

    public static function percentLabel(int $basisPoints): string
    {
        return rtrim(rtrim(number_format($basisPoints / 100, 2, ',', ''), '0'), ',').'%';
    }
}
