@php
    $m = fn ($v) => \App\Domain\Support\Money::format((int) $v);
    $col = function (?array $t) {
        if (! $t) return null;
        return [
            'Versiune' => 'v'.$t['version'],
            'Termen de plată' => $t['payment_term_days'] ? $t['payment_term_days'].' zile'.($t['term_exception'] ? ' — EXCEPȚIE' : '') : 'fără termen',
            'Numai la ridicare' => $t['pickup_only'] ? 'da' : 'nu',
            'Valabilitate' => ($t['valid_from'] ?? '…').' – '.($t['valid_to'] ?? '…'),
            'Discount pe categorii' => collect($t['discounts'])->map(fn ($d) => $d['category'].' −'.\App\Domain\Support\Money::percentLabel($d['bp']))->implode('; ') ?: '—',
            'Excepții pe articol' => collect($t['items'])->map(fn ($i) => $i['sku'].': '.($i['type'] === 'price' ? \App\Domain\Support\Money::format($i['value']) : '−'.\App\Domain\Support\Money::percentLabel($i['value'])))->implode('; ') ?: '—',
        ];
    };
    $cur = $col($s['current']); $req = $col($s['requested']);
@endphp
<div style="font-size:14px;display:grid;gap:12px">
    <table style="width:100%;border-collapse:collapse">
        <thead><tr><th style="text-align:left;padding:6px"></th><th style="text-align:left;padding:6px">Condiții actuale</th><th style="text-align:left;padding:6px">Condiții cerute</th></tr></thead>
        <tbody>
        @foreach ($req as $k => $v)
            @php $c = $cur[$k] ?? '—'; @endphp
            <tr style="border-top:1px solid rgba(120,120,120,.3)"><td style="padding:6px;color:#737373">{{ $k }}</td><td style="padding:6px">{{ $c }}</td>
                <td style="padding:6px;{{ $c !== $v && $k !== 'Versiune' ? 'font-weight:700;background:rgba(255,212,0,.25)' : '' }}">{{ $v }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <div><strong>Expunere curentă:</strong> facturi neîncasate {{ $m($s['exposure']['invoices_minor']) }} · comenzi aprobate nefacturate {{ $m($s['exposure']['orders_minor']) }}
        <span style="color:#737373">({{ $s['exposure']['synced_at'] ? 'solduri 1C la '.\Illuminate\Support\Carbon::parse($s['exposure']['synced_at'])->timezone('Europe/Chisinau')->format('d.m.Y H:i') : 'soldurile din 1C nu au fost încă sincronizate' }})</span></div>
    @if (($s['exposure']['limit_minor'] ?? null) !== null)<div @if ($s['exposure']['over_limit_minor'] > 0) style="color:#b91c1c;font-weight:700" @endif><strong>Limită de expunere:</strong> {{ $m($s['exposure']['limit_minor']) }}@if ($s['exposure']['over_limit_minor'] > 0) — depășită cu {{ $m($s['exposure']['over_limit_minor']) }}@endif</div>@endif
    @if ($terms->justification)<div><strong>Justificare:</strong> {{ $terms->justification }} <span style="color:#737373">— {{ $terms->proposer?->name }}</span></div>@endif
    <div><strong>Comenzi afectate:</strong>
        @forelse ($s['affected_orders'] as $o) {{ $o['number'] }} ({{ \App\Models\Order::STATUS_LABELS[$o['status']] ?? $o['status'] }}, {{ $o['total_minor'] === null ? 'total nestabilit' : $m($o['total_minor']) }})@if (! $loop->last); @endif
        @empty niciuna în lucru @endforelse
        <div style="color:#737373">Comenzile confirmate și neexpediate, fără document 1C, trec la reverificare; istoricul păstrează prețurile acceptate.</div>
    </div>
</div>
