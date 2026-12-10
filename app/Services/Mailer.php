<?php

namespace App\Services;

use App\Domain\Support\Money;
use App\Models\NotificationTemplate;
use App\Models\Order;
use App\Models\OutboxEmail;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

/**
 * Emailuri tranzacționale prin „outbox”: fiecare mesaj este întâi salvat, apoi trimis.
 * În staging nu pleacă nimic către adrese reale. Șabloanele sunt administrabile.
 */
class Mailer
{
    public const DEFAULTS = [
        'order_placed' => ['Comanda {{numar}} a fost înregistrată', "<p>Bună ziua, {{client}},</p><p>Am înregistrat comanda <strong>{{numar}}</strong>.</p>{{linii}}{{totaluri}}{{plata}}<p>Puteți urmări starea comenzii aici: <a href=\"{{link}}\">{{link}}</a></p><p>Argento Metal SRL · {{telefon}}</p>"],
        'order_status' => ['Comanda {{numar}}: {{stare}}', "<p>Bună ziua, {{client}},</p><p>Comanda <strong>{{numar}}</strong> are acum starea: <strong>{{stare}}</strong>.</p><p>Detalii: <a href=\"{{link}}\">{{link}}</a></p><p>Argento Metal SRL · {{telefon}}</p>"],
        'shipping_quote' => ['Comanda {{numar}}: ofertă de transport', "<p>Bună ziua, {{client}},</p><p>Pentru comanda <strong>{{numar}}</strong> costul transportului este <strong>{{transport}}</strong>. Comanda devine fermă după ce acceptați costul:</p><p><a href=\"{{link}}\">{{link}}</a></p>{{totaluri}}<p>Argento Metal SRL · {{telefon}}</p>"],
        'staff_new_order' => ['Comandă nouă {{numar}} ({{canal}})', "<p>Comandă nouă <strong>{{numar}}</strong> de la {{client}}, {{telefon_client}}.</p>{{linii}}{{totaluri}}"],
    ];

    public function orderPlaced(Order $order): void
    {
        if ($order->customer_email) {
            $this->queue($order->customer_email, 'order_placed', $order);
        }
        if ($staff = Setting::get('company', [])['orders_email'] ?? null) {
            $this->queue($staff, 'staff_new_order', $order);
        }
    }

    public function orderStatus(Order $order): void
    {
        if ($order->customer_email) {
            $this->queue($order->customer_email, 'order_status', $order);
        }
    }

    public function shippingQuote(Order $order): void
    {
        if ($order->customer_email) {
            $this->queue($order->customer_email, 'shipping_quote', $order);
        }
    }

    public function queue(string $to, string $template, Order $order): OutboxEmail
    {
        [$subject, $body] = $this->render($template, $order);
        $mail = OutboxEmail::query()->create([
            'to' => $to, 'subject' => $subject, 'body' => $body, 'template' => $template,
            'related_type' => Order::class, 'related_id' => $order->id,
        ]);
        $this->send($mail);

        return $mail;
    }

    public function send(OutboxEmail $mail): void
    {
        if (config('argento.staging')) {
            $mail->update(['status' => 'suppressed', 'error' => 'Staging: emailul nu a fost expediat.']);

            return;
        }
        try {
            Mail::html($mail->body, fn ($m) => $m->to($mail->to)->subject($mail->subject));
            $mail->update(['status' => 'sent', 'sent_at' => now(), 'attempts' => $mail->attempts + 1, 'error' => null]);
        } catch (\Throwable $e) {
            $mail->update(['status' => 'failed', 'attempts' => $mail->attempts + 1, 'error' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }

    /** @return array{0: string, 1: string} */
    public function render(string $template, Order $order): array
    {
        $tpl = NotificationTemplate::query()->where('key', $template)->where('locale', $order->locale ?: 'ro')->first()
            ?? NotificationTemplate::query()->where('key', $template)->where('locale', 'ro')->first();
        [$subject, $body] = $tpl ? [$tpl->subject, $tpl->body] : self::DEFAULTS[$template];
        $vars = $this->vars($order);

        return [strip_tags(strtr($subject, $vars)), strtr($body, $vars)];
    }

    private function vars(Order $order): array
    {
        $order->loadMissing('items');
        $e = fn ($s) => e((string) $s);
        $rows = '';
        foreach ($order->items as $i) {
            $rows .= '<tr><td style="padding:4px 8px;border-bottom:1px solid #ddd">'.$e($i->sku).'</td><td style="padding:4px 8px;border-bottom:1px solid #ddd">'.$e($i->name).($i->variant_label ? ' — '.$e($i->variant_label) : '').'</td><td style="padding:4px 8px;border-bottom:1px solid #ddd;text-align:right">'.$i->qty.' '.$e($i->unit).'</td><td style="padding:4px 8px;border-bottom:1px solid #ddd;text-align:right">'.Money::format($i->unit_minor).'</td><td style="padding:4px 8px;border-bottom:1px solid #ddd;text-align:right">'.Money::format($i->line_total_minor).'</td></tr>';
        }
        $lines = '<table style="border-collapse:collapse;width:100%;font-size:14px"><tr><th align="left" style="padding:4px 8px">Cod</th><th align="left" style="padding:4px 8px">Articol</th><th align="right" style="padding:4px 8px">Cantitate</th><th align="right" style="padding:4px 8px">Preț</th><th align="right" style="padding:4px 8px">Valoare</th></tr>'.$rows.'</table>';

        $ship = $order->shipping_minor === null ? 'se ofertează separat' : ($order->shipping_minor === 0 ? 'gratuit' : Money::format($order->shipping_minor));
        $shipLabel = $order->delivery_method === 'pickup' ? 'Ridicare din depozit' : 'Transport';
        $totals = '<p>Marfă: <strong>'.Money::format($order->goods_total_minor).'</strong><br>'.$shipLabel.': <strong>'.$ship.'</strong><br>Total: <strong>'.($order->total_minor === null ? 'se confirmă după oferta de transport' : Money::format($order->total_minor)).'</strong></p>';
        foreach (($order->shipping_breakdown['explanation'] ?? []) as $line) {
            $totals .= '<p style="color:#555;font-size:13px;margin:0">'.$e($line).'</p>';
        }

        $pay = match ($order->payment_method) {
            'cod' => '<p>Plată: numerar la '.($order->delivery_method === 'pickup' ? 'ridicare' : 'livrare').'.</p>',
            'term' => '<p>Plată la termen: '.(int) $order->payment_term_days.' zile, conform condițiilor aprobate. Scadența finală este cea din factura emisă în 1C.</p>',
            'bank_transfer' => $this->bankBlock($order),
            default => '',
        };
        $company = Setting::get('company', []);

        return [
            '{{numar}}' => $e($order->number), '{{client}}' => $e($order->customer_name), '{{telefon_client}}' => $e($order->customer_phone),
            '{{stare}}' => $e($order->statusLabel()), '{{link}}' => $order->trackUrl(), '{{canal}}' => $e($order->channel),
            '{{transport}}' => $ship, '{{linii}}' => $lines, '{{totaluri}}' => $totals, '{{plata}}' => $pay,
            '{{telefon}}' => $e($company['phone'] ?? ''),
        ];
    }

    public function bankBlock(Order $order): string
    {
        $b = Setting::get('bank_transfer', []);
        $e = fn ($s) => e((string) $s);

        return '<p>Plată prin transfer bancar:<br>Beneficiar: <strong>'.$e($b['beneficiary'] ?? '').'</strong><br>IDNO: '.$e($b['idno'] ?? '').'<br>Banca: '.$e($b['bank'] ?? '').'<br>IBAN: <strong>'.$e($b['iban'] ?? '').'</strong><br>Referința plății: <strong>'.$e($order->number).'</strong></p>';
    }
}
