<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Setting;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Un singur flux de creare a comenzii pentru magazin, portal B2B, agent și AI.
 * Toate regulile (preț, transport, metodă de plată, aprobări, stoc) se aplică aici, pe server.
 */
class OrderService
{
    public function __construct(
        private readonly QuoteService $quotes,
        private readonly StockService $stock,
        private readonly Mailer $mailer,
    ) {}

    /** Metodele de plată permise în contextul dat, cu motivul pentru cele blocate. */
    public function paymentMethods(?User $user, ?Company $company = null): array
    {
        $company ??= ($user && $user->isB2b()) ? $user->company : null;
        $bank = Setting::get('bank_transfer', []);
        $bankReady = self::bankReady($bank);
        $terms = ($company && $company->status === 'approved') ? $company->activeTerms() : null;
        $out = [
            'cod' => ['label' => 'Numerar la livrare / la ridicare', 'enabled' => (bool) (Setting::get('payments', [])['cod_enabled'] ?? true)],
            'bank_transfer' => ['label' => 'Transfer bancar', 'enabled' => $bankReady && (bool) ($bank['enabled'] ?? false)],
        ];
        if ($terms && $terms->payment_term_days > 0) {
            $out['term'] = ['label' => "Plată la termen ({$terms->payment_term_days} zile)", 'enabled' => true, 'days' => (int) $terms->payment_term_days];
        }

        return $out;
    }

    public static function bankReady(?array $bank): bool
    {
        foreach (['beneficiary', 'idno', 'bank', 'iban'] as $k) {
            if (trim((string) ($bank[$k] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{channel?: string, idempotency_key: string, items: array<int,int>, delivery_method: string, payment_method: string,
     *     customer_name: string, customer_phone: string, customer_email?: ?string, district?: ?string, locality_name?: ?string,
     *     street?: ?string, customer_note?: ?string, outlet_id?: ?int, locale?: string}  $in
     */
    public function place(array $in, ?User $user, ?Company $company = null, ?User $actor = null): Order
    {
        $key = (string) $in['idempotency_key'];
        if ($existing = Order::query()->where('idempotency_key', $key)->first()) {
            return $existing; // dublu clic / reluare după pierderea semnalului
        }

        $company ??= ($user && $user->isB2b()) ? $user->company : null;
        $outlet = null;
        if ($company) {
            $outlet = Outlet::query()->where('company_id', $company->id)->find($in['outlet_id'] ?? 0);
            if (! $outlet) {
                throw ValidationException::withMessages(['outlet_id' => 'Selectați punctul de vânzare al firmei.']);
            }
            if ($user && $user->isB2b() && ! in_array($outlet->id, $user->allowedOutletIds(), true)) {
                throw ValidationException::withMessages(['outlet_id' => 'Nu aveți drept de comandă pentru acest punct.']);
            }
        }

        $delivery = $in['delivery_method'];
        $q = $this->quotes->quote($user, $in['items'], $delivery, $in['district'] ?? null, $in['locality_name'] ?? null, $company);
        if ($q['pricing']->lines === []) {
            throw ValidationException::withMessages(['items' => 'Coșul este gol.']);
        }
        if ($q['errors'] !== []) {
            throw ValidationException::withMessages(['items' => $q['errors']]);
        }

        $methods = $this->paymentMethods($user, $company);
        $pm = $in['payment_method'];
        if (! isset($methods[$pm]) || ! $methods[$pm]['enabled']) {
            throw ValidationException::withMessages(['payment_method' => 'Metoda de plată aleasă nu este disponibilă.']);
        }

        try {
            return DB::transaction(function () use ($in, $user, $company, $outlet, $actor, $q, $pm, $methods, $delivery, $key) {
                // serializează comenzile concurente pe aceleași articole
                $ids = array_keys($in['items']);
                sort($ids);
                $locked = Variant::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                $needsVerification = [];
                foreach ($q['pricing']->lines as $line) {
                    $a = $this->stock->availability($locked[$line->variantId]);
                    if (! $a['known']) {
                        continue; // fără date 1C: nu blocăm și nu presupunem zero
                    }
                    if ($a['stale']) {
                        if ($this->stock->stalePolicy() === 'block') {
                            throw ValidationException::withMessages(['items' => "Stocul pentru {$line->sku} nu a fost actualizat recent. Încercați mai târziu sau contactați-ne."]);
                        }
                        $needsVerification[] = $line->sku;

                        continue;
                    }
                    if ($a['available'] < $line->qty) {
                        throw ValidationException::withMessages(['items' => "Stoc insuficient pentru {$line->sku}: disponibil ".rtrim(rtrim(number_format(max(0, $a['available']), 3, ',', ''), '0'), ',').'.']);
                    }
                }

                $ship = $q['shipping'];
                $isB2b = $company !== null;
                $channel = $in['channel'] ?? 'web';
                $status = 'new';
                $approval = 'not_required';
                if (! $ship->isPriced()) {
                    $status = 'awaiting_quote';
                }
                if ($isB2b) {
                    // comenzile B2B intră la contabilitate numai prin aprobare; aprobarea e aceeași indiferent cine a creat comanda
                    $approval = 'pending';
                    $status = $ship->isPriced() ? 'awaiting_approval' : 'awaiting_quote';
                }

                $order = Order::query()->create([
                    'number' => 'TMP-'.Str::random(12),
                    'public_token' => Str::random(48),
                    'idempotency_key' => $key,
                    'channel' => $channel,
                    'user_id' => $user?->id,
                    'company_id' => $company?->id,
                    'outlet_id' => $outlet?->id,
                    'created_by' => ($actor ?? $user)?->id,
                    'status' => $status,
                    'payment_method' => $pm,
                    'payment_term_days' => $pm === 'term' ? ($methods['term']['days'] ?? null) : null,
                    'delivery_method' => $delivery,
                    'customer_name' => $in['customer_name'],
                    'customer_email' => $in['customer_email'] ?? null,
                    'customer_phone' => $in['customer_phone'],
                    'district' => $delivery === 'delivery' ? ($in['district'] ?? null) : null,
                    'locality_name' => $delivery === 'delivery' ? ($in['locality_name'] ?? null) : null,
                    'street' => $delivery === 'delivery' ? ($in['street'] ?? null) : null,
                    'customer_note' => $in['customer_note'] ?? null,
                    'list_total_minor' => $q['pricing']->listTotalMinor,
                    'discount_total_minor' => $q['pricing']->discountTotalMinor(),
                    'goods_total_minor' => $q['pricing']->goodsTotalMinor,
                    'shipping_minor' => $ship->feeMinor,
                    'total_minor' => $q['total_minor'],
                    'shipping_status' => $ship->isPriced() ? 'priced' : 'quote_required',
                    'shipping_breakdown' => $ship->toArray(),
                    'shipping_rule_version' => $ship->ruleVersion,
                    'pricing_snapshot' => ['notes' => $q['pricing']->notes, 'threshold_tier' => $q['pricing']->thresholdTier, 'threshold_base_minor' => $q['pricing']->thresholdBaseMinor],
                    'terms_version' => $q['context']->termsVersion,
                    'approval_status' => $approval,
                    'internal_note' => $needsVerification ? 'Stoc de verificat (sincronizare veche): '.implode(', ', $needsVerification) : null,
                    'locale' => $in['locale'] ?? 'ro',
                    'placed_at' => now(),
                ]);
                $order->forceFill(['number' => 'ARG-'.now('Europe/Chisinau')->format('ym').'-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->save();

                foreach ($q['pricing']->lines as $line) {
                    $v = $locked[$line->variantId];
                    $item = $order->items()->create([
                        'variant_id' => $v->id, 'sku' => $v->sku, 'onec_id' => $v->onec_id,
                        'name' => $q['variants'][$v->id]->product->name, 'variant_label' => $v->label, 'unit' => $v->unit,
                        'qty' => $line->qty, 'list_unit_minor' => $line->listUnitMinor, 'unit_minor' => $line->finalUnitMinor,
                        'line_total_minor' => $line->lineTotalMinor, 'explanation' => $line->explanation,
                    ]);
                    StockReservation::query()->create(['variant_id' => $v->id, 'order_id' => $order->id, 'order_item_id' => $item->id, 'qty' => $line->qty, 'status' => 'active']);
                }

                $order->logEvent('status', null, $status, 'Comandă înregistrată.', true);
                if ($isB2b) {
                    app(ApprovalService::class)->requestOrderApproval($order, $actor ?? $user);
                }
                AuditLog::record('order.placed', $order, null, ['number' => $order->number, 'channel' => $channel, 'total_minor' => $order->total_minor]);
                $this->mailer->orderPlaced($order);

                return $order;
            }, 3);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // două cereri simultane cu aceeași cheie: a doua întoarce comanda primei
            if ($existing = Order::query()->where('idempotency_key', $key)->first()) {
                return $existing;
            }
            throw $e;
        }
    }

    /** Administratorul comunică oferta de transport pentru localități fără tarif fix. */
    public function setShippingQuote(Order $order, int $feeMinor, ?string $note = null): void
    {
        if ($order->shipping_status === 'quote_accepted' || ! in_array($order->status, ['awaiting_quote'], true)) {
            throw ValidationException::withMessages(['shipping' => 'Comanda nu așteaptă ofertă de transport.']);
        }
        $order->update(['shipping_minor' => $feeMinor, 'total_minor' => $order->goods_total_minor + $feeMinor, 'shipping_status' => 'quote_sent']);
        $order->logEvent('shipping_quote', null, 'quote_sent', 'Ofertă de transport: '.\App\Domain\Support\Money::format($feeMinor).($note ? " — {$note}" : ''), true);
        $this->mailer->shippingQuote($order);
    }

    /** Clientul acceptă costul înainte de confirmarea fermă. */
    public function acceptShippingQuote(Order $order): void
    {
        if ($order->shipping_status !== 'quote_sent') {
            return;
        }
        $next = $order->approval_status === 'pending' ? 'awaiting_approval' : 'new';
        $order->update(['shipping_status' => 'quote_accepted', 'status' => $next]);
        $order->logEvent('shipping_quote', 'quote_sent', 'quote_accepted', 'Clientul a acceptat costul transportului.', true);
    }

    /** Treceri de stare permise administratorului pentru comanda dată (aprobarea și oferta de transport au fluxuri separate). */
    public function allowedTransitions(Order $order): array
    {
        $map = [
            'new' => ['confirmed', 'cancelled'],
            'awaiting_quote' => ['cancelled'],
            'awaiting_approval' => ['cancelled'],
            'confirmed' => ['processing', 'cancelled'],
            'processing' => [$order->delivery_method === 'pickup' ? 'ready_for_pickup' : 'shipped', 'cancelled'],
            'shipped' => ['completed'],
            'ready_for_pickup' => ['completed', 'cancelled'],
        ];

        return $map[$order->status] ?? [];
    }

    public function changeStatus(Order $order, string $to, ?string $message = null, bool $public = true): void
    {
        $from = $order->status;
        if ($from === $to) {
            return;
        }
        if (! in_array($to, $this->allowedTransitions($order), true)) {
            throw ValidationException::withMessages(['status' => 'Trecere nepermisă: '.$order->statusLabel().' → '.(Order::STATUS_LABELS[$to] ?? $to).'.']);
        }
        if ($to === 'cancelled' && $order->onec_ref) {
            throw ValidationException::withMessages(['status' => 'Comanda are deja document în 1C ('.$order->onec_ref.'); anularea se face întâi în 1C.']);
        }
        $order->update(['status' => $to]);
        $order->logEvent('status', $from, $to, $message, $public);
        if ($to === 'confirmed') {
            app(AccountingQueue::class)->enqueue($order);
        }
        if (in_array($to, ['cancelled', 'rejected'], true)) {
            StockReservation::query()->where('order_id', $order->id)->where('status', 'active')->update(['status' => 'released']);
        }
        AuditLog::record('order.status', $order, ['status' => $from], ['status' => $to], $message);
        $this->mailer->orderStatus($order);
    }
}
