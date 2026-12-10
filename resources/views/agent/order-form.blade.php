@extends('layouts.agent', ['title' => 'Comandă'])
@php use App\Support\Ui;
$stockTxt = function ($a) { if (! $a || ! $a['known']) return ['fără date de stoc', '']; $q = rtrim(rtrim(number_format(max(0, $a['available']), 3, ',', ''), '0'), ','); return [$a['available'] > 0 ? 'disponibil '.$q : 'fără stoc', $a['stale'] ? 'yel' : ($a['available'] > 0 ? 'grn' : 'red')]; };
@endphp
@section('content')
<h1>Comandă</h1>
<form method="get" action="{{ u('/agent/comanda/') }}" class="card">
  <div class="f"><label for="firma">Firmă</label><select id="firma" name="firma" onchange="this.form.submit()"><option value="">alegeți clientul…</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected($company?->id === $c->id)>{{ $c->name }}{{ $c->status !== 'approved' ? ' (neaprobată)' : '' }}</option>@endforeach</select></div>
  @if($company)
  <div class="f"><label for="punct">Punct de vânzare</label><select id="punct" name="punct" onchange="this.form.submit()">@foreach($company->outlets as $o)<option value="{{ $o->id }}" @selected($outlet?->id === $o->id)>{{ $o->name }} — {{ $o->locality_name }}</option>@endforeach</select></div>
  <div class="f"><label for="livrare">Livrare</label><select id="livrare" name="livrare" onchange="this.form.submit()"><option value="delivery" @selected($method === 'delivery')>Livrare la punct</option><option value="pickup" @selected($method === 'pickup')>Ridicare din depozit</option></select></div>
  @endif
  <noscript><button class="btn s">Aplică</button></noscript>
</form>

@if($company)
  @if($company->status !== 'approved')<p class="note err">Firma nu este aprobată: comanda nu poate fi trimisă.</p>@endif
  <p class="mut sm">Prețurile sunt cele permise firmei{{ $terms ? ' (condiții v'.$terms->version.', termen '.$terms->payment_term_days.' zile)' : ' (fără condiții aprobate: preț de listă)' }}.</p>

  <form method="get" action="{{ u('/agent/comanda/') }}" class="f"><label for="q">Caută cod sau denumire</label>
    <div class="qty"><input type="search" id="q" name="q" value="{{ $q }}" minlength="2" enterkeyhint="search" autocomplete="off" autocapitalize="characters" style="width:100%"><button class="btn k">Caută</button></div>
    <small>Scanerul de coduri al telefonului poate scrie direct în acest câmp.</small></form>

  @if($q !== '')
  <section class="card"><h2>Rezultate ({{ $results->count() }})</h2>
    @if($results->isEmpty())<p class="mut">Niciun articol pentru „{{ $q }}”.</p>@endif
    <ul class="list">@foreach($results as $v) @php [$st, $cls] = $stockTxt($avail[$v->id] ?? null); @endphp
      <li style="padding:10px 0"><span class="mono t">{{ $v->sku }}</span> <span class="tag {{ $cls }}">{{ $st }}</span><br><span class="sm">{{ $v->product->name }}{{ $v->label ? ' · '.$v->label : '' }}</span><br>
        <strong class="mono">{{ Ui::money($prices[$v->id] ?? $v->price_minor) }}</strong> <span class="mut sm">/ {{ $v->unit }}@if(($prices[$v->id] ?? $v->price_minor) < $v->price_minor) · listă {{ Ui::money($v->price_minor) }}@endif</span>
        @if($v->isSellable())
        <form method="post" action="{{ u('/agent/comanda/articol') }}" class="qty" style="margin-top:6px">@csrf<input type="hidden" name="variant_id" value="{{ $v->id }}"><input type="hidden" name="q" value="{{ $q }}">
          <label class="sr" for="qty{{ $v->id }}" style="position:absolute;left:-9999px">Cantitate {{ $v->sku }}</label><input type="number" id="qty{{ $v->id }}" name="qty" value="{{ $items[$v->id] ?? max(1, $v->min_qty) }}" min="0" step="{{ max(1, $v->qty_step) }}" inputmode="numeric"><button class="btn s">{{ isset($items[$v->id]) ? 'Actualizează' : 'Adaugă' }}</button></form>
        @else<span class="tag red">nu se poate comanda</span>@endif</li>
    @endforeach</ul>
  </section>
  @endif

  <section class="card" id="rezumat"><h2>Comanda ({{ count($items) }} articole)</h2>
    @if(! $quote)<p class="mut">Niciun articol adăugat.</p>@else
      @foreach($quote['errors'] as $e)<p class="note err">{{ $e }}</p>@endforeach
      <table class="t"><tbody>@foreach($quote['pricing']->lines as $l) @php $vv = $quote['variants'][$l->variantId] ?? null; [$st, $cls] = $stockTxt($avail[$l->variantId] ?? null); @endphp
        <tr><td><span class="mono">{{ $l->sku }}</span> <span class="tag {{ $cls }}">{{ $st }}</span><br><span class="sm">{{ $vv?->product?->name }}</span><br><span class="sm mut">{{ $l->qty }} × {{ Ui::money($l->finalUnitMinor) }}@if($l->finalUnitMinor < $l->listUnitMinor) <s>{{ Ui::money($l->listUnitMinor) }}</s>@endif</span>
          <form method="post" action="{{ u('/agent/comanda/articol') }}" style="display:inline">@csrf<input type="hidden" name="variant_id" value="{{ $l->variantId }}"><input type="hidden" name="qty" value="0"><button class="link sm">Scoate</button></form></td>
          <td class="n mono">{{ Ui::money($l->lineTotalMinor) }}</td></tr>@endforeach
        <tr><td>Marfă</td><td class="n mono">{{ Ui::money($quote['pricing']->goodsTotalMinor) }}</td></tr>
        <tr><td>Transport @if(! $quote['shipping']->isPriced())<span class="tag yel">ofertă separată</span>@endif</td><td class="n mono">{{ $quote['shipping']->isPriced() ? Ui::money($quote['shipping']->feeMinor) : '—' }}</td></tr>
        <tr><td><strong>Total</strong></td><td class="n mono"><strong>{{ $quote['total_minor'] !== null ? Ui::money($quote['total_minor']) : 'după oferta de transport' }}</strong></td></tr>
      </tbody></table>
      @foreach($quote['pricing']->notes as $n)<p class="sm mut" style="margin:6px 0 0">{{ $n }}</p>@endforeach

      <form method="post" action="{{ u('/agent/comanda') }}" data-offline="Comandă {{ $company->name }}" style="margin-top:12px">@csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}"><input type="hidden" name="company_id" value="{{ $company->id }}"><input type="hidden" name="outlet_id" value="{{ $outlet?->id }}"><input type="hidden" name="delivery_method" value="{{ $method }}">
        @foreach($items as $vid => $qty)<input type="hidden" name="items[{{ $vid }}]" value="{{ $qty }}">@endforeach
        <p class="lbl">Plată</p>
        @foreach($payments as $code => $pm)<label class="opt"><input type="radio" name="payment_method" value="{{ $code }}" @disabled(! $pm['enabled']) @checked(old('payment_method', isset($payments['term']) ? 'term' : 'cod') === $code)><span>{{ $pm['label'] }}@if(! $pm['enabled']) <span class="mut sm">(indisponibil)</span>@endif</span></label>@endforeach
        <div class="f"><label for="customer_note">Observații pentru contabilitate</label><textarea id="customer_note" name="customer_note" maxlength="1000">{{ old('customer_note') }}</textarea></div>
        <button class="btn" @disabled($quote['errors'] !== [] || $company->status !== 'approved' || ! $outlet)>Trimite spre aprobare</button>
        <p class="sm mut" style="margin-top:8px">La trimitere, prețul, condițiile și stocul se verifică din nou pe server. Dacă trimiteți fără semnal, comanda rămâne pe telefon și se reconfirmă când revine conexiunea.</p>
      </form>
    @endif
  </section>
@endif
@endsection
