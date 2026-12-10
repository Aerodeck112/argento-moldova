@extends('layouts.shop', ['title' => 'Comandă B2B', 'noindex' => true])
@php use App\Support\Ui; @endphp
@section('content')
<div class="wrap" style="padding-top:20px"><h1>Comandă pentru {{ $company->name }}</h1>@include('portal._nav')
  @if($errors->any())<div class="note err" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @foreach($quote['errors'] as $e)<div class="note err">{{ $e }}</div>@endforeach
  @if($outlets->isEmpty())<p class="note err">Nu aveți niciun punct de vânzare autorizat. Contactați administratorul firmei.</p>@else
  <div class="cols">
    <div>
      <form method="get" action="{{ u('/portal/comanda/') }}"><fieldset><legend>1. Punct de vânzare și livrare</legend>
        <div class="f"><label for="punct">Punct de vânzare</label><select id="punct" name="punct" onchange="this.form.submit()">@foreach($outlets as $ot)<option value="{{ $ot->id }}" @selected($ot->id === $outlet->id)>{{ $ot->name }} — {{ $ot->locality_name }}</option>@endforeach</select></div>
        <label class="opt"><input type="radio" name="livrare" value="delivery" @checked($method === 'delivery') onchange="this.form.submit()"><span><strong>Livrare la punct</strong><small>{{ $outlet->street }}, {{ $outlet->locality_name }}, {{ $outlet->district }}</small></span></label>
        <label class="opt"><input type="radio" name="livrare" value="pickup" @checked($method === 'pickup') onchange="this.form.submit()"><span><strong>Ridicare din depozit</strong><small>Prețurile și pragurile se recalculează pentru ridicare.</small></span></label>
        <noscript><button class="btn btn-s">Recalculează</button></noscript>
      </fieldset></form>
      <form method="post" action="{{ u('/portal/comanda') }}">@csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}"><input type="hidden" name="outlet_id" value="{{ $outlet->id }}"><input type="hidden" name="delivery_method" value="{{ $method }}">
        <fieldset><legend>2. Plată</legend>
          @foreach($payments as $code => $pm)<label class="opt"><input type="radio" name="payment_method" value="{{ $code }}" @disabled(! $pm['enabled']) @checked(old('payment_method', isset($payments['term']) ? 'term' : 'cod') === $code)><span><strong>{{ $pm['label'] }}</strong>
            @if($code === 'term')<small>Comanda se confirmă după aprobarea Argento.</small>@endif @if(! $pm['enabled'])<small>Indisponibil momentan.</small>@endif</span></label>@endforeach
        </fieldset>
        <fieldset><legend>3. Observații</legend><div class="f"><label for="note">Mesaj pentru Argento (opțional)</label><textarea id="note" name="customer_note" rows="2">{{ old('customer_note') }}</textarea></div></fieldset>
        <button class="btn" @disabled($quote['errors'] !== [] || $company->status !== 'approved')>Trimite comanda</button>
      </form>
    </div>
    <aside class="sum"><h2>Rezumat</h2>
      <table class="plain"><tbody>@foreach($quote['pricing']->lines as $l)<tr><td><span class="mono">{{ $l->sku }}</span><br>{{ $l->qty }} × {{ Ui::money($l->finalUnitMinor) }}
        @if($l->finalUnitMinor < $l->listUnitMinor)<small class="mut"><s>{{ Ui::money($l->listUnitMinor) }}</s></small>@endif</td><td style="text-align:right">{{ Ui::money($l->lineTotalMinor) }}</td></tr>@endforeach</tbody></table>
      @include('shop.partials.summary', ['quote' => $quote, 'method' => $method])
    </aside>
  </div>@endif
</div>
@endsection
