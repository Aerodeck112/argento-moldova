<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Paginile legale folosesc marcaje ([[firma]], [[identificare]], [[contact]] …) completate la afișare din Setări → Firmă,
 * ca denumirea, IDNO-ul, adresa și contactele să fie mereu cele actuale. O dată care lipsește din setări este omisă, nu inventată.
 */
class Legal
{
    public const PAGES = ['termeni-si-conditii' => 'Termeni și condiții', 'politica-de-confidentialitate' => 'Politica de confidențialitate', 'politica-de-cookie' => 'Politica de cookie'];

    public static function fill(string $body): string
    {
        if (! str_contains($body, '[[')) {
            return $body;
        }
        $co = Setting::get('company', []);
        $name = e($co['name'] ?? 'Argento Metal SRL');
        $email = filled($co['email'] ?? null) ? '<a href="mailto:'.e($co['email']).'">'.e($co['email']).'</a>' : '';
        $phone = e($co['phone'] ?? '');
        $id = $name.(filled($co['idno'] ?? null) ? ', IDNO '.e($co['idno']) : '').(filled($co['address'] ?? null) ? ', cu sediul în '.e($co['address']) : '');

        return strtr($body, [
            '[[firma]]' => $name, '[[identificare]]' => $id, '[[adresa]]' => e($co['address'] ?? ''), '[[telefon]]' => $phone, '[[email]]' => $email,
            '[[contact]]' => implode(', ', array_filter([$email ? 'email '.$email : '', $phone ? 'telefon '.$phone : ''])) ?: 'pagina de contact',
            '[[site]]' => e(parse_url(url('/'), PHP_URL_HOST) ?: 'argento.md'),
        ]);
    }

    /** Textul paginii, așa cum este livrat cu aplicația. */
    public static function source(string $slug): string
    {
        return (string) file_get_contents(database_path('data/legal/'.$slug.'.html'));
    }
}
