<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/**
 * Setările SMTP din panou (setarea „smtp”). Parola este criptată cu cheia aplicației și stă separat
 * de cheia AI și de datele 1C. Când gazda este completată, setările din panou au prioritate față de .env.
 */
class MailSetup
{
    public static function settings(): array
    {
        return (array) Setting::get('smtp', []);
    }

    public static function password(): ?string
    {
        $enc = self::settings()['password'] ?? null;
        try {
            return $enc ? Crypt::decryptString($enc) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function apply(): void
    {
        $s = self::settings();
        if (! empty($s['host'])) {
            $port = (int) ($s['port'] ?? 465);
            $enc = $s['encryption'] ?? ($port === 465 ? 'ssl' : 'tls');
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.url' => null,
                'mail.mailers.smtp.scheme' => $enc === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.host' => $s['host'],
                'mail.mailers.smtp.port' => $port,
                'mail.mailers.smtp.username' => $s['username'] ?? null,
                'mail.mailers.smtp.password' => self::password(),
                'mail.mailers.smtp.timeout' => 20,
            ]);
            if ($enc === 'none') {
                config(['mail.mailers.smtp.auto_tls' => false]);
            }
        }
        if (! empty($s['from_address'])) {
            config(['mail.from.address' => $s['from_address']]);
        }
        if (! empty($s['from_name'])) {
            config(['mail.from.name' => $s['from_name']]);
        }
        if (! empty($s['host']) || ! empty($s['from_address'])) {
            Mail::purge('smtp');
        }
    }

    /** Câte emailuri de campanie pleacă la o rulare de cron (la 5 minute). */
    public static function campaignBatch(): int
    {
        return max(1, min(500, (int) (self::settings()['campaign_batch'] ?? 40)));
    }

    /** Trimite un mesaj de probă direct, fără coadă, și întoarce eroarea serverului dacă există. */
    public static function test(string $to): ?string
    {
        try {
            Mail::html('<p>Acesta este un mesaj de probă trimis din panoul Argento.</p><p>Dacă îl citiți, setările de email funcționează.</p>', fn ($m) => $m->to($to)->subject('Probă email Argento'));

            return null;
        } catch (\Throwable $e) {
            return mb_substr($e->getMessage(), 0, 600);
        }
    }
}
