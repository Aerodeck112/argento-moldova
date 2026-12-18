<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MailCampaign;
use App\Models\MailCampaignRecipient;
use App\Models\MailContact;
use App\Models\Order;
use App\Models\OutboxEmail;
use App\Models\Prospect;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Email marketing pe segmente. Reguli:
 *  - pleacă doar către contacte active, care au un temei și o sursă înregistrate;
 *  - fiecare mesaj are legătură de dezabonare, iar un dezabonat nu mai primește nimic;
 *  - prospecții din Radar nu intră automat în listă: îi adaugă un om, cu temeiul ales;
 *  - în staging nu pleacă nimic.
 */
class Marketing
{
    /** Abonare de pe site: contactul rămâne „în așteptare” până confirmă din email. */
    public function subscribe(string $email, string $segment, ?string $name, ?string $ip): MailContact
    {
        $email = mb_strtolower(trim($email));
        $segment = isset(MailContact::SEGMENTS[$segment]) ? $segment : 'retail';
        $c = MailContact::query()->where('email', $email)->first();
        if ($c && $c->status === 'active') {
            return $c;
        }
        if ($c) {
            $c->update(['status' => 'pending', 'segment' => $segment, 'name' => $name ?: $c->name, 'basis' => 'consent', 'source' => 'formularul de pe site', 'consent_ip' => $ip, 'unsubscribed_at' => null]);
        } else {
            $c = MailContact::query()->create(['email' => $email, 'segment' => $segment, 'name' => $name, 'basis' => 'consent', 'source' => 'formularul de pe site', 'status' => 'pending', 'consent_ip' => $ip]);
        }
        $link = url('/abonare/confirmare/'.$c->token.'/');
        $co = Setting::get('company', []);
        $body = '<p>Bună ziua,</p><p>Ați cerut să primiți noutăți și oferte de la '.e($co['name'] ?? 'Argento Metal SRL').'. Confirmați abonarea aici:</p><p><a href="'.$link.'">'.$link.'</a></p><p>Dacă nu ați cerut dumneavoastră, ignorați acest mesaj și nu veți primi nimic.</p>';
        $mail = OutboxEmail::query()->create(['to' => $email, 'subject' => 'Confirmați abonarea la noutățile Argento', 'body' => $body, 'template' => 'newsletter_confirm', 'related_type' => MailContact::class, 'related_id' => $c->id]);
        app(Mailer::class)->send($mail);

        return $c;
    }

    public function confirm(string $token, ?string $ip): ?MailContact
    {
        $c = MailContact::query()->where('token', $token)->first();
        if ($c && $c->status === 'pending') {
            $c->update(['status' => 'active', 'consent_at' => now(), 'consent_ip' => $ip]);
        }

        return $c;
    }

    public function unsubscribe(string $token): ?MailContact
    {
        $c = MailContact::query()->where('token', $token)->first();
        if ($c && $c->status !== 'unsubscribed') {
            $c->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
            MailCampaignRecipient::query()->where('mail_contact_id', $c->id)->where('status', 'queued')->update(['status' => 'skipped', 'error' => 'dezabonat']);
        }

        return $c;
    }

    /**
     * Adaugă un contact din panou. Un contact dezabonat nu este reactivat de aici.
     *
     * @return string created|exists|unsubscribed|invalid
     */
    public function add(array $in, string $segment, string $basis, string $source, ?int $by, ?int $prospectId = null): string
    {
        $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! isset(MailContact::SEGMENTS[$segment]) || ! isset(MailContact::BASES[$basis])) {
            return 'invalid';
        }
        if ($c = MailContact::query()->where('email', $email)->first()) {
            return $c->status === 'unsubscribed' ? 'unsubscribed' : 'exists';
        }
        $cut = fn ($v, $n) => ($v = trim((string) ($v ?? ''))) !== '' ? mb_substr($v, 0, $n) : null;
        MailContact::query()->create([
            'email' => $email, 'name' => $cut($in['name'] ?? null, 255), 'company_name' => $cut($in['company_name'] ?? null, 255), 'phone' => $cut($in['phone'] ?? null, 32),
            'district' => $cut($in['district'] ?? null, 120), 'segment' => $segment, 'basis' => $basis, 'source' => mb_substr($source, 0, 160), 'status' => 'active',
            'consent_at' => $basis === 'consent' ? now() : null, 'prospect_id' => $prospectId, 'created_by' => $by,
        ]);

        return 'created';
    }

    public function addProspect(Prospect $p, string $basis, ?int $by): string
    {
        return $this->add(['email' => $p->email, 'company_name' => $p->name, 'name' => $p->contact_name, 'phone' => $p->phone, 'district' => $p->district],
            MailContact::segmentForSector($p->sector), $basis, 'Radar: '.$p->source, $by, $p->id);
    }

    /** Clienții care au comandat din magazin fără cont de firmă intră în segmentul retail, ca relație comercială existentă. */
    public function addRetailCustomers(?int $by): array
    {
        $stats = ['created' => 0, 'exists' => 0, 'unsubscribed' => 0, 'invalid' => 0];
        Order::query()->whereNotNull('customer_email')->whereNull('company_id')->select('customer_email', 'customer_name', 'customer_phone')->orderBy('id')
            ->chunk(500, function ($rows) use (&$stats, $by) {
                foreach ($rows->unique('customer_email') as $o) {
                    $stats[$this->add(['email' => $o->customer_email, 'name' => $o->customer_name, 'phone' => $o->customer_phone], 'retail', 'client', 'comenzi din magazin', $by)]++;
                }
            });

        return $stats;
    }

    /** Import CSV: coloane email (obligatoriu), nume, firma, telefon, raion. */
    public function importCsv(string $path, string $segment, string $basis, string $source, ?int $by): array
    {
        $stats = ['created' => 0, 'exists' => 0, 'unsubscribed' => 0, 'invalid' => 0];
        $h = fopen($path, 'r');
        $first = fgets($h) ?: '';
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($h);
        $map = null;
        $names = ['email' => 'email', 'e-mail' => 'email', 'mail' => 'email', 'nume' => 'name', 'name' => 'name', 'firma' => 'company_name', 'companie' => 'company_name', 'denumire' => 'company_name', 'telefon' => 'phone', 'raion' => 'district'];
        while (($row = fgetcsv($h, 0, $sep, '"', '\\')) !== false) {
            if ($map === null) {
                $map = [];
                foreach ($row as $i => $col) {
                    $key = mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $col)));
                    if (isset($names[$key])) {
                        $map[$i] = $names[$key];
                    }
                }
                if (! in_array('email', $map, true)) {
                    fclose($h);
                    throw ValidationException::withMessages(['file' => 'Fișierul nu are coloana „email”. Coloane recunoscute: email, nume, firma, telefon, raion.']);
                }

                continue;
            }
            $in = [];
            foreach ($map as $i => $f) {
                $in[$f] = $row[$i] ?? null;
            }
            if (trim(implode('', array_map('strval', $in))) === '') {
                continue;
            }
            $stats[$this->add($in, $segment, $basis, $source, $by)]++;
        }
        fclose($h);
        AuditLog::record('marketing.import', null, null, $stats + ['segment' => $segment, 'basis' => $basis, 'source' => $source]);

        return $stats;
    }

    public function audience(array $segments)
    {
        return MailContact::query()->where('status', 'active')->whereIn('segment', $segments ?: ['-']);
    }

    /** Pornește campania: îngheață lista de destinatari. Trimiterea o face cronul, în tranșe. */
    public function start(MailCampaign $c): int
    {
        if (config('argento.staging')) {
            throw ValidationException::withMessages(['campaign' => 'Site-ul este în staging: campaniile nu pot fi pornite. Treceți site-ul pe live din Sistem.']);
        }
        $c->status ??= 'draft';
        if (! in_array($c->status, ['draft', 'paused'], true)) {
            throw ValidationException::withMessages(['campaign' => 'Campania este deja pornită sau încheiată.']);
        }
        if ($c->status === 'draft') {
            $this->audience($c->segments ?? [])->select('id')->orderBy('id')->chunk(1000, function ($rows) use ($c) {
                MailCampaignRecipient::query()->insertOrIgnore($rows->map(fn ($r) => ['mail_campaign_id' => $c->id, 'mail_contact_id' => $r->id, 'status' => 'queued'])->all());
            });
            $c->total = $c->recipients()->count();
            if ($c->total === 0) {
                throw ValidationException::withMessages(['campaign' => 'Niciun contact activ în segmentele alese.']);
            }
            $c->started_at = now();
        }
        $c->status = 'sending';
        $c->save();
        AuditLog::record('marketing.campaign_started', $c, null, ['total' => $c->total, 'segments' => $c->segments]);

        return $c->total;
    }

    /** Rulată din cron: trimite următoarea tranșă din campaniile pornite. */
    public function tick(): int
    {
        if (config('argento.staging')) {
            return 0;
        }
        $left = MailSetup::campaignBatch();
        $done = 0;
        foreach (MailCampaign::query()->where('status', 'sending')->orderBy('id')->get() as $c) {
            $batch = $c->recipients()->where('status', 'queued')->with('contact')->orderBy('id')->limit($left)->get();
            foreach ($batch as $r) {
                $contact = $r->contact;
                if (! $contact || $contact->status !== 'active') {
                    $r->update(['status' => 'skipped', 'error' => 'contact inactiv']);

                    continue;
                }
                try {
                    $this->deliver($c, $contact, $contact->email);
                    $r->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
                    $c->increment('sent');
                } catch (\Throwable $e) {
                    $r->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
                    $c->increment('failed');
                }
                $done++;
                $left--;
            }
            if (! $c->recipients()->where('status', 'queued')->exists()) {
                $c->update(['status' => 'sent', 'finished_at' => now()]);
            }
            if ($left <= 0) {
                break;
            }
        }

        return $done;
    }

    /** Mesaj de probă către o adresă aleasă de operator; folosește un contact fictiv pentru câmpuri. */
    public function sendTest(MailCampaign $c, string $to): void
    {
        $fake = new MailContact(['email' => $to, 'name' => 'Nume Exemplu', 'company_name' => 'Firma Exemplu SRL', 'token' => 'proba']);
        $this->deliver($c, $fake, $to, '[PROBĂ] ');
    }

    public function render(MailCampaign $c, MailContact $contact): string
    {
        $co = Setting::get('company', []);
        $unsub = $contact->unsubscribeUrl();
        $body = strtr($c->body, ['{{nume}}' => e($contact->name ?: ''), '{{firma}}' => e($contact->company_name ?: ''), '{{dezabonare}}' => $unsub]);
        $why = match ($contact->basis) {
            'consent' => 'Primiți acest mesaj pentru că v-ați abonat la noutățile noastre.',
            'client' => 'Primiți acest mesaj pentru că ați cumpărat de la noi.',
            default => 'Primiți acest mesaj la adresa de contact publicată de firma dumneavoastră, pentru că produsele noastre pot fi utile activității ei.',
        };
        $foot = '<hr style="border:0;border-top:1px solid #ddd;margin:24px 0 12px"><p style="font-size:12px;color:#666;line-height:1.5">'.e($co['name'] ?? 'Argento Metal SRL').' · '.e($co['address'] ?? '').' · '.e($co['phone'] ?? '').'<br>'.$why.' <a href="'.$unsub.'">Dezabonare</a></p>';

        return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#1a1a1a;max-width:640px;margin:0 auto">'.$body.$foot.'</div>';
    }

    private function deliver(MailCampaign $c, MailContact $contact, string $to, string $prefix = ''): void
    {
        $html = $this->render($c, $contact);
        $unsub = $contact->unsubscribeUrl();
        Mail::html($html, function ($m) use ($to, $c, $prefix, $unsub) {
            $m->to($to)->subject($prefix.$c->subject);
            $m->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$unsub.'>');
        });
    }
}
