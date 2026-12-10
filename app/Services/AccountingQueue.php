<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Coada contabilei: aprobată → de preluat → trimisă → confirmată de 1C → facturată parțial/integral,
 * cu ramura „eroare de mapare”. Facturarea rămâne în 1C; aici se urmărește doar predarea comenzii.
 */
class AccountingQueue
{
    public const TRANSITIONS = [
        'approved' => ['to_pick', 'mapping_error'],
        'to_pick' => ['sent', 'mapping_error', 'approved'],
        'mapping_error' => ['to_pick', 'approved'],
        'sent' => ['confirmed_1c', 'mapping_error', 'to_pick'],
        'confirmed_1c' => ['invoiced_partial', 'invoiced_full'],
        'invoiced_partial' => ['invoiced_full'],
        'invoiced_full' => [],
    ];

    /** Comanda intră în coadă numai după confirmare fermă (și aprobare, dacă era necesară). */
    public function enqueue(Order $order): void
    {
        if ($order->accounting_status === null && in_array($order->approval_status, ['not_required', 'approved'], true)) {
            $order->update(['accounting_status' => 'approved']);
            $order->logEvent('accounting', null, 'approved', 'Comanda a intrat în coada contabilității.');
        }
    }

    public function move(Order $order, string $to, User $by, ?string $note = null, ?string $onecRef = null): void
    {
        abort_unless($by->isAdmin() || $by->isAccountant(), 403);
        $from = $order->accounting_status;
        if ($from === null || ! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw ValidationException::withMessages(['accounting_status' => 'Trecere nepermisă: '.(Order::ACCOUNTING_LABELS[$from] ?? '—').' → '.(Order::ACCOUNTING_LABELS[$to] ?? $to).'.']);
        }
        if ($to === 'mapping_error' && trim((string) $note) === '') {
            throw ValidationException::withMessages(['note' => 'Descrieți eroarea de mapare (ce cod sau partener lipsește în 1C).']);
        }
        if ($to === 'confirmed_1c' && trim((string) ($onecRef ?? $order->onec_ref)) === '') {
            throw ValidationException::withMessages(['onec_ref' => 'Introduceți numărul documentului din 1C.']);
        }
        if ($to === 'sent') {
            $missing = $this->mappingProblems($order);
            if ($missing !== []) {
                throw ValidationException::withMessages(['accounting_status' => 'Comanda nu poate fi trimisă: '.implode('; ', $missing)]);
            }
        }
        $data = ['accounting_status' => $to];
        if ($to === 'to_pick' && ! $order->accountant_id) {
            $data['accountant_id'] = $by->id;
        }
        if ($onecRef !== null && $onecRef !== '') {
            $data['onec_ref'] = $onecRef;
        }
        $order->update($data);
        $order->logEvent('accounting', $from, $to, $note);
        AuditLog::record('order.accounting', $order, ['accounting_status' => $from], ['accounting_status' => $to, 'onec_ref' => $order->onec_ref], $note);
    }

    /** Contabila cere corecții: comanda rămâne în coadă, cu notă vizibilă administratorului și agentului. */
    public function requestCorrection(Order $order, User $by, string $note): void
    {
        abort_unless($by->isAdmin() || $by->isAccountant(), 403);
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Scrieți ce trebuie corectat.']);
        }
        $order->logEvent('correction_requested', null, null, $note);
        AuditLog::record('order.correction_requested', $order, null, null, $note);
    }

    private static function dec(?int $minor): ?string
    {
        return $minor === null ? null : \App\Domain\Support\Money::decimal($minor);
    }

    /** @return string[] ce lipsește pentru ca documentul să poată fi introdus în 1C fără ghicit */
    public function mappingProblems(Order $order): array
    {
        $p = [];
        foreach ($order->items as $i) {
            if (trim((string) $i->sku) === '' && trim((string) $i->onec_id) === '') {
                $p[] = "linia „{$i->name}” nu are cod de articol";
            }
        }
        if ($order->company_id && ! $order->company?->onec_partner_id) {
            $p[] = 'firma nu are identificatorul de partener din 1C';
        }

        return $p;
    }

    /** Export structurat pentru preluare manuală: aceleași câmpuri ca mesajul către 1C. */
    public function exportArray(Order $order): array
    {
        $order->loadMissing('items', 'company', 'outlet');

        return [
            'document' => 'comanda_client',
            'cheie_idempotenta' => 'ARG-ORD-'.$order->number,
            'numar_site' => $order->number,
            'data' => $order->placed_at?->timezone('Europe/Chisinau')->format('Y-m-d H:i:s'),
            'moneda' => 'MDL',
            'partener' => [
                'id_1c' => $order->company?->onec_partner_id,
                'idno' => $order->company?->idno,
                'denumire' => $order->company?->name ?? $order->customer_name,
                'persoana_fizica' => $order->company_id === null,
                'telefon' => $order->customer_phone,
                'email' => $order->customer_email,
            ],
            'punct_livrare' => [
                'id_1c' => $order->outlet?->onec_address_id,
                'denumire' => $order->outlet?->name,
                'raion' => $order->district, 'localitate' => $order->locality_name, 'strada' => $order->street,
            ],
            'livrare' => ['metoda' => $order->delivery_method === 'pickup' ? 'ridicare' : 'transport', 'cost' => self::dec($order->shipping_minor), 'versiune_reguli' => $order->shipping_rule_version],
            'plata' => ['metoda' => $order->payment_method, 'termen_zile' => $order->payment_term_days, 'versiune_conditii' => $order->terms_version],
            'linii' => $order->items->map(fn ($i) => [
                'cod_articol' => $i->sku, 'id_1c' => $i->onec_id, 'denumire' => trim($i->name.' '.$i->variant_label), 'um' => $i->unit,
                'cantitate' => $i->qty, 'pret_lista' => self::dec($i->list_unit_minor), 'pret' => self::dec($i->unit_minor), 'valoare' => self::dec($i->line_total_minor),
            ])->all(),
            'total_marfa' => self::dec($order->goods_total_minor),
            'total' => self::dec($order->total_minor),
            'observatii' => $order->customer_note,
        ];
    }

    public function exportCsv(Order $order): string
    {
        $d = $this->exportArray($order);
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['numar_site', 'data', 'partener_id_1c', 'idno', 'partener', 'cod_articol', 'id_1c', 'denumire', 'um', 'cantitate', 'pret', 'valoare', 'termen_zile', 'livrare', 'cost_transport'], ';');
        foreach ($d['linii'] as $l) {
            fputcsv($out, [$d['numar_site'], $d['data'], $d['partener']['id_1c'], $d['partener']['idno'], $d['partener']['denumire'], $l['cod_articol'], $l['id_1c'], $l['denumire'], $l['um'], $l['cantitate'], $l['pret'], $l['valoare'], $d['plata']['termen_zile'], $d['livrare']['metoda'], $d['livrare']['cost']], ';');
        }
        rewind($out);

        return stream_get_contents($out);
    }
}
