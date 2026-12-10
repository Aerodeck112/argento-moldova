@php
    /** @var \App\Models\Order $o */
    $o = $getRecord()->loadMissing('items', 'events.user', 'company', 'outlet', 'invoices');
    $m = fn ($v) => $v === null ? '—' : \App\Domain\Support\Money::format($v);
    $problems = $o->accounting_status ? app(\App\Services\AccountingQueue::class)->mappingProblems($o) : [];
    $pay = ['cod' => 'Numerar la livrare', 'bank_transfer' => 'Transfer bancar', 'term' => 'La termen: '.$o->payment_term_days.' zile'][$o->payment_method] ?? $o->payment_method;
    $txt = fn ($x) => is_array($x) ? implode(' ', \Illuminate\Support\Arr::flatten($x)) : (string) $x;
    $tiers = $o->pricing_snapshot['notes'] ?? [];
@endphp
<style>
    .ao{display:grid;gap:16px;font-size:14px}.ao h3{font-weight:700;font-size:13px;text-transform:uppercase;letter-spacing:.04em;margin:0 0 8px;color:#525252}
    .ao .g{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px}
    .ao .c{border:1px solid rgba(120,120,120,.3);border-radius:10px;padding:14px;background:rgba(255,255,255,.6)}
    .dark .ao .c{background:rgba(255,255,255,.04)}.dark .ao h3{color:#a3a3a3}
    .ao table{width:100%;border-collapse:collapse}.ao th,.ao td{padding:7px 8px;border-bottom:1px solid rgba(120,120,120,.25);text-align:left;vertical-align:top}
    .ao th{font-size:12px;color:#737373;font-weight:600}.ao .r{text-align:right;white-space:nowrap}.ao .mono{font-family:ui-monospace,Menlo,monospace}
    .ao .muted{color:#737373;font-size:12.5px}.ao .warn{border-color:#dc2626;background:rgba(220,38,38,.08)}.ao .tot td{font-weight:700;border-bottom:0}
    .ao .x{overflow-x:auto}
</style>
<div class="ao">
    @if ($problems)
        <div class="c warn"><strong>Nu poate fi trimisă în 1C:</strong> {{ implode('; ', $problems) }}.</div>
    @endif
    @php $ex = $o->company && in_array($o->approval_status, ['pending', 'recheck'], true) ? $o->company->exposure() : null; @endphp
    @if ($ex && $ex['limit_minor'] !== null)
        @php $after = $ex['invoices_minor'] + $ex['orders_minor'] + (int) $o->total_minor; @endphp
        <div class="c {{ $after > $ex['limit_minor'] ? 'warn' : '' }}"><strong>Expunere după această comandă:</strong> {{ $m($after) }} din limita de {{ $m($ex['limit_minor']) }}
            (facturi neîncasate {{ $m($ex['invoices_minor']) }}, comenzi nefacturate {{ $m($ex['orders_minor']) }}, comanda aceasta {{ $m($o->total_minor) }}).
            @if ($after > $ex['limit_minor']) Limita ar fi depășită cu {{ $m($after - $ex['limit_minor']) }}. @endif</div>
    @endif
    @if ($o->approval_status === 'recheck')
        <div class="c warn"><strong>Reverificare:</strong> condițiile comerciale ale firmei s-au schimbat după acceptarea comenzii. Prețurile de mai jos sunt cele acceptate inițial (versiunea {{ $o->terms_version ?? '—' }}).</div>
    @endif
    <div class="g">
        <div class="c"><h3>Client</h3>
            @if ($o->company)
                <strong>{{ $o->company->name }}</strong><br>IDNO {{ $o->company->idno }}<br>
                <span class="muted">Partener 1C: {{ $o->company->onec_partner_id ?: 'lipsește' }}</span><br>
                @if ($o->outlet) Punct: {{ $o->outlet->name }}<br>@endif
            @endif
            {{ $o->customer_name }}<br>{{ $o->customer_phone }}@if ($o->customer_email)<br>{{ $o->customer_email }}@endif
        </div>
        <div class="c"><h3>Livrare</h3>
            @if ($o->delivery_method === 'pickup') Ridicare din depozit
            @else {{ $o->street }}<br>{{ $o->locality_name }}, {{ $o->district }} @endif
            <br><span class="muted">{{ $txt($o->shipping_breakdown['explanation'] ?? '') }}</span>
            <br><span class="muted">Reguli de livrare: versiunea {{ $o->shipping_rule_version ?? '—' }}</span>
        </div>
        <div class="c"><h3>Plată și stare</h3>
            {{ $pay }}<br>Stare: <strong>{{ $o->statusLabel() }}</strong><br>
            Aprobare: {{ ['not_required' => 'nu este necesară', 'pending' => 'în așteptare', 'approved' => 'aprobată', 'rejected' => 'refuzată', 'recheck' => 'de reverificat'][$o->approval_status] ?? $o->approval_status }}<br>
            Contabilitate: {{ \App\Models\Order::ACCOUNTING_LABELS[$o->accounting_status] ?? '—' }}@if ($o->onec_ref) · 1C {{ $o->onec_ref }}@endif
            <br><span class="muted">Canal: {{ $o->channel }} · {{ $o->placed_at?->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</span>
        </div>
    </div>
    @if ($o->customer_note)<div class="c"><h3>Observațiile clientului</h3>{{ $o->customer_note }}</div>@endif
    <div class="c x"><h3>Articole</h3>
        <table>
            <thead><tr><th>Cod articol</th><th>Denumire</th><th class="r">Cant.</th><th>UM</th><th class="r">Preț listă</th><th class="r">Preț</th><th class="r">Valoare</th><th class="r">Livrat / facturat</th></tr></thead>
            <tbody>
            @foreach ($o->items as $i)
                <tr>
                    <td class="mono">{{ $i->sku ?: '— lipsă —' }}@if ($i->onec_id)<br><span class="muted">1C {{ $i->onec_id }}</span>@endif</td>
                    <td>{{ $i->name }}@if ($i->variant_label) <span class="muted">· {{ $i->variant_label }}</span>@endif
                        @foreach ((array) ($i->explanation ?? []) as $e)<br><span class="muted">{{ $txt($e) }}</span>@endforeach
                    </td>
                    <td class="r">{{ $i->qty }}</td><td>{{ $i->unit }}</td>
                    <td class="r">{{ $m($i->list_unit_minor) }}</td><td class="r">{{ $m($i->unit_minor) }}</td><td class="r">{{ $m($i->line_total_minor) }}</td>
                    <td class="r">{{ $i->qty_delivered }} / {{ $i->qty_invoiced }}</td>
                </tr>
            @endforeach
            <tr><td colspan="6" class="r">Preț de listă</td><td class="r">{{ $m($o->list_total_minor) }}</td><td></td></tr>
            <tr><td colspan="6" class="r">Reduceri</td><td class="r">−{{ $m($o->discount_total_minor) }}</td><td></td></tr>
            <tr><td colspan="6" class="r">Marfă (baza de transport)</td><td class="r">{{ $m($o->goods_total_minor) }}</td><td></td></tr>
            <tr><td colspan="6" class="r">Transport</td><td class="r">{{ $o->shipping_minor === null ? 'de stabilit' : $m($o->shipping_minor) }}</td><td></td></tr>
            <tr class="tot"><td colspan="6" class="r">Total</td><td class="r">{{ $o->total_minor === null ? 'după oferta de transport' : $m($o->total_minor) }}</td><td></td></tr>
            </tbody>
        </table>
        @foreach ((array) $tiers as $n)<div class="muted">{{ $txt($n) }}</div>@endforeach
    </div>
    @if ($o->invoices->count())
        <div class="c x"><h3>Facturi din 1C</h3>
            <table><thead><tr><th>Număr</th><th>Data</th><th>Scadență</th><th class="r">Valoare</th><th class="r">Sold</th></tr></thead><tbody>
            @foreach ($o->invoices as $inv)
                <tr><td class="mono">{{ $inv->number }}</td><td>{{ $inv->issued_on?->format("d.m.Y") }}</td><td>{{ $inv->due_on?->format("d.m.Y") ?? "—" }}</td><td class="r">{{ $m($inv->total_minor) }}</td><td class="r">{{ $m($inv->balance_minor) }}</td></tr>
            @endforeach
            </tbody></table>
        </div>
    @endif
    <div class="c x"><h3>Istoric</h3>
        <table><tbody>
        @foreach ($o->events as $e)
            <tr><td class="muted" style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($e->created_at)->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</td>
                <td>{{ $e->user?->name ?? 'sistem / client' }}</td>
                <td>{{ ['status' => 'Stare', 'approval' => 'Aprobare', 'accounting' => 'Contabilitate', 'shipping_quote' => 'Transport', 'correction_requested' => 'Corecții cerute', 'note' => 'Notă', 'email' => 'E-mail'][$e->type] ?? $e->type }}
                    @if ($e->to) → {{ \App\Models\Order::STATUS_LABELS[$e->to] ?? \App\Models\Order::ACCOUNTING_LABELS[$e->to] ?? $e->to }}@endif</td>
                <td>{{ $e->message }} @if ($e->is_public)<span class="muted">(vizibil clientului)</span>@endif</td></tr>
        @endforeach
        </tbody></table>
    </div>
</div>
