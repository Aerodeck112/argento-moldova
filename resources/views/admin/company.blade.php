@php
    $c = $getRecord(); $ex = $c->exposure(); $t = $c->activeTerms();
    $m = fn ($v) => \App\Domain\Support\Money::format((int) $v);
    $st = \App\Filament\Resources\Companies\Tables\CompaniesTable::STATUS;
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;font-size:14px">
    <div style="border:1px solid rgba(120,120,120,.3);border-radius:10px;padding:14px"><div style="font-size:12px;color:#737373">CLIENT</div>
        <strong>{{ $st[$c->status] ?? $c->status }}</strong>@if ($c->approved_at) <span style="color:#737373">· {{ $c->approved_at->format('d.m.Y') }}</span>@endif
        @if ($c->decision_reason)<div style="color:#737373">{{ $c->decision_reason }}</div>@endif</div>
    <div style="border:1px solid rgba(120,120,120,.3);border-radius:10px;padding:14px"><div style="font-size:12px;color:#737373">CONDIȚII ACTIVE</div>
        @if ($t)<strong>v{{ $t->version }} · {{ $t->payment_term_days ? $t->payment_term_days.' zile' : 'fără termen' }}</strong>@else<strong>fără condiții aprobate</strong><div style="color:#737373">Firma cumpără la preț de listă, fără plată la termen.</div>@endif</div>
    <div style="border:1px solid rgba(120,120,120,.3);border-radius:10px;padding:14px"><div style="font-size:12px;color:#737373">EXPUNERE</div>
        <strong>{{ $m($ex['invoices_minor'] + $ex['orders_minor']) }}</strong>
        @if ($ex['limit_minor'] !== null)<div @if ($ex['over_limit_minor'] > 0) style="color:#b91c1c;font-weight:700" @endif>limită {{ $m($ex['limit_minor']) }}@if ($ex['over_limit_minor'] > 0) · depășită cu {{ $m($ex['over_limit_minor']) }}@endif</div>@endif
        <div style="color:#737373">facturi {{ $m($ex['invoices_minor']) }} · comenzi nefacturate {{ $m($ex['orders_minor']) }}<br>{{ $ex['synced_at'] ? 'solduri 1C: '.\Illuminate\Support\Carbon::parse($ex['synced_at'])->timezone('Europe/Chisinau')->format('d.m.Y H:i') : 'soldurile 1C nu sunt încă sincronizate' }}</div></div>
</div>
