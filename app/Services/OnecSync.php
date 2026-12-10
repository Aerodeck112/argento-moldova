<?php

namespace App\Services;

use App\Domain\Onec\OnecAdapter;
use App\Domain\Onec\OnecMappingError;
use App\Domain\Onec\OnecTimeout;
use App\Domain\Support\Money;
use App\Models\Company;
use App\Models\ExchangeLog;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\StockLevel;
use App\Models\StockReservation;
use App\Models\SyncState;
use App\Models\User;
use App\Models\Variant;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

/** Schimbul cu 1C: fiecare operație lasă urmă în jurnalul persistent, cu cheie de idempotență și reîncercări. */
class OnecSync
{
    /** minute până la reîncercare, după numărul încercării */
    public const BACKOFF = [1 => 2, 2 => 10, 3 => 30, 4 => 120, 5 => 360];

    public const MAX_ATTEMPTS = 6;

    public function __construct(private readonly OnecAdapter $adapter, private readonly AccountingQueue $queue) {}

    // ————————————————————————— comenzi către 1C —————————————————————————

    /** Trimite o comandă preluată de contabilă. Returnează rândul din jurnal. */
    public function pushOrder(Order $order, ?User $by = null): ExchangeLog
    {
        $key = 'ARG-ORD-'.$order->number;
        $log = ExchangeLog::query()->firstOrCreate(['idempotency_key' => $key], [
            'direction' => 'out', 'entity' => 'order', 'status' => 'pending', 'related_type' => Order::class, 'related_id' => $order->id,
        ]);
        if ($log->status === 'confirmed') {
            return $log; // deja în 1C: nu se retrimite
        }
        $problems = $this->queue->mappingProblems($order);
        if ($problems !== []) {
            return $this->fail($log, $order, 'mapping_error', implode('; ', $problems), 'accounting');
        }
        $doc = $this->queue->exportArray($order);
        $log->update(['payload' => json_encode($doc, JSON_UNESCAPED_UNICODE), 'attempts' => $log->attempts + 1, 'error' => null]);
        if ($order->accounting_status === 'to_pick') {
            $order->update(['accounting_status' => 'sent']);
            $order->logEvent('accounting', 'to_pick', 'sent', 'Trimisă către 1C ('.$this->adapter->name().').');
        }
        try {
            // după un timeout rezultatul e necunoscut: întâi întrebăm 1C dacă documentul există deja
            $res = ($log->status === 'sent' ? $this->adapter->findOrder($key) : null) ?? $this->adapter->pushOrder($doc, $key);
        } catch (OnecMappingError $e) {
            return $this->fail($log, $order, 'mapping_error', $e->getMessage(), 'accounting');
        } catch (OnecTimeout $e) {
            $log->update(['status' => 'sent', 'error' => $e->getMessage(), 'next_attempt_at' => $this->nextAttempt($log->attempts)]);

            return $log;
        } catch (\Throwable $e) {
            $giveUp = $log->attempts >= self::MAX_ATTEMPTS;
            $log->update(['status' => $giveUp ? 'failed' : 'pending', 'error' => mb_substr($e->getMessage(), 0, 990), 'owner' => $giveUp ? 'admin' : null,
                'next_attempt_at' => $giveUp ? null : $this->nextAttempt($log->attempts)]);

            return $log;
        }

        DB::transaction(function () use ($log, $order, $res) {
            $log->update(['status' => 'confirmed', 'external_key' => $res['ref'], 'response' => json_encode($res), 'next_attempt_at' => null, 'error' => null, 'owner' => null]);
            $from = $order->accounting_status;
            $order->update(['accounting_status' => 'confirmed_1c', 'onec_ref' => $res['ref']]);
            $order->logEvent('accounting', $from, 'confirmed_1c', '1C a confirmat documentul '.$res['ref'].'.');
            // din acest moment stocul raportat de 1C include comanda: rezervarea nu se mai scade a doua oară
            StockReservation::query()->where('order_id', $order->id)->where('status', 'active')->update(['status' => 'taken_by_1c']);
        });

        return $log;
    }

    private function fail(ExchangeLog $log, Order $order, string $status, string $error, string $owner): ExchangeLog
    {
        $log->update(['status' => $status, 'error' => mb_substr($error, 0, 990), 'owner' => $owner, 'next_attempt_at' => null]);
        if ($status === 'mapping_error' && $order->accounting_status !== 'mapping_error') {
            $from = $order->accounting_status;
            $order->update(['accounting_status' => 'mapping_error']);
            $order->logEvent('accounting', $from, 'mapping_error', $error);
        }

        return $log;
    }

    private function nextAttempt(int $attempts): \Illuminate\Support\Carbon
    {
        return now()->addMinutes(self::BACKOFF[min($attempts, 5)]);
    }

    /** Reia trimiterile scadente (apelat din cron). @return int câte au fost reluate */
    public function retryDue(): int
    {
        $n = 0;
        foreach (ExchangeLog::query()->where('entity', 'order')->whereIn('status', ['pending', 'sent'])->whereNotNull('next_attempt_at')->where('next_attempt_at', '<=', now())->get() as $log) {
            if ($order = Order::query()->find($log->related_id)) {
                $this->pushOrder($order);
                $n++;
            }
        }

        return $n;
    }

    // ————————————————————————— stoc din 1C —————————————————————————

    /** @return array{updated: int, unknown: list<string>} */
    public function syncStock(): array
    {
        return $this->stream('stock', function () {
            $rows = $this->adapter->fetchStock();
            $wh = Warehouse::query()->get()->keyBy('code');
            $updated = 0;
            $unknown = [];
            foreach ($rows as $r) {
                $v = (! empty($r['onec_id']) ? Variant::query()->where('onec_id', $r['onec_id'])->first() : null) ?? (! empty($r['sku']) ? Variant::query()->where('sku', $r['sku'])->first() : null);
                $w = $wh[$r['warehouse']] ?? null;
                if (! $v || ! $w) {
                    $unknown[] = ($r['sku'] ?? $r['onec_id'] ?? '?').'@'.$r['warehouse'];

                    continue;
                }
                StockLevel::query()->updateOrCreate(['variant_id' => $v->id, 'warehouse_id' => $w->id], ['qty' => $r['qty'], 'as_of' => \Illuminate\Support\Carbon::parse($r['as_of'])]);
                $v->forceFill(['stock_synced_at' => now()])->saveQuietly();
                $updated++;
            }
            // Articolele care lipsesc din răspuns își păstrează ultimul stoc cunoscut (cu data lui): lipsa nu înseamnă zero.
            if ($unknown !== []) {
                ExchangeLog::query()->create(['direction' => 'in', 'entity' => 'stock', 'status' => 'mapping_error', 'owner' => 'accounting',
                    'error' => 'Coduri necunoscute în platformă: '.mb_substr(implode(', ', $unknown), 0, 900)]);
            }

            return ['updated' => $updated, 'unknown' => $unknown];
        });
    }

    // ————————————————————————— facturi și plăți din 1C —————————————————————————

    /** @return array{invoices: int, payments: int} */
    public function syncInvoices(): array
    {
        return $this->stream('invoices', function () {
            $state = SyncState::query()->find('invoices');
            $invoices = $this->adapter->fetchInvoices($state?->cursor);
            $payments = $this->adapter->fetchPayments($state?->cursor);
            $touchedOrders = [];
            DB::transaction(function () use ($invoices, $payments, &$touchedOrders) {
                foreach ($invoices as $r) {
                    $company = (! empty($r['partner_id']) ? Company::query()->where('onec_partner_id', $r['partner_id'])->first() : null) ?? (! empty($r['idno']) ? Company::query()->where('idno', $r['idno'])->first() : null);
                    $order = ! empty($r['order_key']) ? Order::query()->where('number', preg_replace('/^ARG-ORD-/', '', $r['order_key']))->first() : null;
                    $total = Money::fromDecimal($r['total']);
                    $inv = Invoice::query()->updateOrCreate(['onec_ref' => $r['ref']], [
                        'number' => $r['number'], 'company_id' => $company?->id ?? $order?->company_id, 'order_id' => $order?->id,
                        'issued_on' => $r['issued_on'], 'due_on' => $r['due_on'] ?? null, 'total_minor' => $total, 'balance_minor' => $total,
                        'status' => ($r['status'] ?? '') === 'storno' ? 'storno' : 'open', 'synced_at' => now(),
                    ]);
                    $inv->lines()->delete();
                    foreach ($r['lines'] ?? [] as $l) {
                        $item = $order ? OrderItem::query()->where('order_id', $order->id)->where('sku', $l['sku'])->first() : null;
                        $inv->lines()->create(['order_item_id' => $item?->id, 'sku' => $l['sku'] ?? null, 'name' => $l['name'], 'qty' => $l['qty'],
                            'unit_minor' => Money::fromDecimal($l['price']), 'line_total_minor' => Money::fromDecimal($l['total'])]);
                    }
                    if ($order) {
                        $touchedOrders[$order->id] = $order;
                    }
                }
                foreach ($payments as $r) {
                    $inv = ! empty($r['invoice_ref']) ? Invoice::query()->where('onec_ref', $r['invoice_ref'])->first() : null;
                    Payment::query()->updateOrCreate(['onec_ref' => $r['ref']], ['invoice_id' => $inv?->id, 'company_id' => $inv?->company_id,
                        'paid_on' => $r['paid_on'], 'amount_minor' => Money::fromDecimal(ltrim($r['amount'], '-')) * (str_starts_with($r['amount'], '-') ? -1 : 1), 'synced_at' => now()]);
                }
                // soldul se recalculează integral din plățile cunoscute (stornările sunt plăți negative)
                foreach (Invoice::query()->where('status', '!=', 'storno')->get() as $inv) {
                    $paid = (int) Payment::query()->where('invoice_id', $inv->id)->sum('amount_minor');
                    $balance = $inv->total_minor - $paid;
                    $inv->update(['paid_minor' => $paid, 'balance_minor' => $balance, 'status' => $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'open')]);
                }
                foreach ($touchedOrders as $order) {
                    $this->recomputeInvoicing($order);
                }
            });

            return ['invoices' => count($invoices), 'payments' => count($payments)];
        });
    }

    /** Facturare parțială/integrală la nivel de linie: cantitățile facturate vin numai din liniile facturilor 1C (fără stornate). */
    public function recomputeInvoicing(Order $order): void
    {
        $full = true;
        $any = false;
        foreach ($order->items as $item) {
            $q = (float) DB::table('invoice_lines')->join('invoices', 'invoices.id', '=', 'invoice_lines.invoice_id')
                ->where('invoice_lines.order_item_id', $item->id)->where('invoices.status', '!=', 'storno')->sum('invoice_lines.qty');
            $item->update(['qty_invoiced' => (int) floor($q)]);
            $any = $any || $q > 0;
            $full = $full && $q >= $item->qty;
        }
        $to = $full ? 'invoiced_full' : ($any ? 'invoiced_partial' : null);
        if ($to && $order->accounting_status !== $to && in_array($order->accounting_status, ['sent', 'confirmed_1c', 'invoiced_partial', 'invoiced_full'], true)) {
            $from = $order->accounting_status;
            $order->update(['accounting_status' => $to]);
            $order->logEvent('accounting', $from, $to, 'Actualizat din facturile 1C.');
        }
    }

    private function stream(string $name, \Closure $run): array
    {
        $state = SyncState::query()->firstOrCreate(['stream' => $name]);
        $state->update(['last_attempt_at' => now()]);
        try {
            $out = $run();
            $state->update(['last_success_at' => now(), 'last_error' => null]);

            return $out;
        } catch (\Throwable $e) {
            // eșecul nu atinge datele existente: ultimul stoc/sold rămâne afișat cu data lui
            $state->update(['last_error' => mb_substr($e->getMessage(), 0, 990)]);
            ExchangeLog::query()->create(['direction' => 'in', 'entity' => $name === 'stock' ? 'stock' : 'invoice', 'status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 990), 'owner' => '1c_specialist']);
            throw $e;
        }
    }
}
