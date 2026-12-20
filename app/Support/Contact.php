<?php

namespace App\Support;

use App\Models\Setting;

/** Canalele de contact rapid afișate pe site. Un canal fără adresă confirmată nu este afișat. */
class Contact
{
    public static function channels(): array
    {
        $c = Setting::get('contact', []);
        $co = Setting::get('company', []);
        $digits = preg_replace('/\D+/', '', (string) ($c['whatsapp'] ?? ''));
        $phone = preg_replace('/[^+0-9]/', '', (string) ($co['phone'] ?? ''));

        return [
            'on' => (bool) ($c['dock'] ?? true),
            'whatsapp' => strlen($digits) >= 8 ? 'https://wa.me/'.$digits.'?text='.rawurlencode('Bună ziua! Am o întrebare despre produsele Argento.') : null,
            'phone' => $phone ?: null,
            'phoneLabel' => $co['phone'] ?? null,
            'facebook' => self::social($c['facebook'] ?? null, ['facebook.com', 'fb.com', 'm.me']),
            'instagram' => self::social($c['instagram'] ?? null, ['instagram.com']),
        ];
    }

    /** Acceptă doar adrese https de pe domeniul rețelei respective. */
    public static function social(?string $url, array $hosts): ?string
    {
        $url = trim((string) $url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^(www|m)\./', '', $host);
        if (! str_starts_with($url, 'https://') || ! in_array($host, $hosts, true)) {
            return null;
        }

        return $url;
    }
}
