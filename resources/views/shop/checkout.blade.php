@extends('layouts.shop', ['title' => 'Finalizare comandă', 'noindex' => true, 'breadcrumbs' => [['Coș', u('/cos/')], ['Finalizare', u('/finalizare/')]]])
@php use App\Support\Ui; $def = $addresses->firstWhere('is_default', true); $u = auth()->user(); @endphp
@section('content')
<div class="wrap">
  <h1>Finalizare comandă</h1>
  @if($errors->any())<div class="note err" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @guest<p class="note">Comandați fără cont sau <a href="{{ u('/contul-meu/') }}">intrați în cont</a> pentru adrese salvate și istoric.</p>@endguest
  <form method="post" action="{{ u('/finalizare') }}" data-checkout data-quote="{{ u('/finalizare/calcul') }}">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
    <div class="cols">
      <div>
        <fieldset><legend>1. Livrare sau ridicare</legend>
          <label class="opt"><input type="radio" name="delivery_method" value="delivery" @checked($method === 'delivery')><span><strong>Livrare la adresă</strong><small>Tarif fix în zonele deservite; pentru alte localități primiți ofertă de transport.</small></span></label>
          <label class="opt"><input type="radio" name="delivery_method" value="pickup" @checked($method === 'pickup')><span><strong>Ridicare din depozit</strong><small>{{ $company['address'] ?? '' }}</small></span></label>
          <div data-delivery-only>
            <div class="f2">
              <div class="f"><label for="district">Raion / municipiu</label>
                <select id="district" name="district"><option value="">Selectează</option>@foreach($districts as $d)<option @selected($district === $d)>{{ $d }}</option>@endforeach</select></div>
              <div class="f"><label for="locality_name">Localitate</label>
                <input id="locality_name" name="locality_name" value="{{ $locality }}" list="localitati" autocomplete="address-level2">
                <datalist id="localitati">@foreach($localities as $l)<option value="{{ $l->name }}" data-d="{{ $l->district }}">@endforeach</datalist></div>
            </div>
            <div class="f"><label for="street">Stradă, număr, bloc, apartament</label><input id="street" name="street" value="{{ old('street', $def?->street) }}" autocomplete="street-address"></div>
          </div>
        </fieldset>
        <fieldset><legend>2. Date de contact</legend>
          <div class="f2">
            <div class="f"><label for="customer_name">Nume și prenume</label><input id="customer_name" name="customer_name" value="{{ old('customer_name', $u?->name) }}" required autocomplete="name"></div>
            <div class="f"><label for="customer_phone">Telefon</label><input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone', $u?->phone) }}" required autocomplete="tel" placeholder="+373"></div>
          </div>
          <div class="f"><label for="customer_email">Email (pentru confirmare)</label><input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $u?->email) }}" autocomplete="email"></div>
          <div class="f"><label for="customer_note">Observații (opțional)</label><textarea id="customer_note" name="customer_note" rows="2">{{ old('customer_note') }}</textarea></div>
        </fieldset>
        <fieldset><legend>3. Plată</legend>
          @foreach($payments as $key => $pm)
          <label class="opt {{ $pm['enabled'] ? '' : 'off' }}"><input type="radio" name="payment_method" value="{{ $key }}" @disabled(! $pm['enabled']) @checked(old('payment_method', 'cod') === $key && $pm['enabled'])>
            <span><strong>{{ $pm['label'] }}</strong>
            @if($key === 'bank_transfer' && $pm['enabled'])<small>Beneficiar: {{ $bank['beneficiary'] }} · IDNO {{ $bank['idno'] }} · {{ $bank['bank'] }} · IBAN {{ $bank['iban'] }}. Referința plății este numărul comenzii, primit la confirmare.</small>
            @elseif($key === 'bank_transfer')<small>Indisponibil momentan.</small>@endif</span></label>
          @endforeach
        </fieldset>
      </div>
      <aside class="sum">
        <h2>Comanda dvs.</h2>
        <table class="plain" style="margin-bottom:10px">@foreach($quote['pricing']->lines as $l)@php $v = $quote['variants'][$l->variantId]; @endphp<tr><td>{{ $v->product->name }}<br><span class="mono mut">{{ $l->sku }}{{ $v->label ? ' · '.$v->label : '' }}</span></td><td style="white-space:nowrap">{{ $l->qty }} {{ $v->unit }}</td><td style="text-align:right;white-space:nowrap">{{ Ui::money($l->lineTotalMinor) }}</td></tr>@endforeach</table>
        <div data-summary>@include('shop.partials.summary')</div>
        <label style="display:flex;gap:8px;font-size:.9rem;margin:10px 0"><input type="checkbox" name="accept_terms" value="1" required> <span>Am citit și accept <a href="{{ u('/termeni-si-conditii/') }}" target="_blank" rel="noopener">termenii și condițiile</a>.</span></label>
        <button class="btn btn-y" style="width:100%" type="submit" @disabled($quote['errors'])>Trimite comanda</button>
        @foreach($quote['errors'] as $e)<p class="note err" style="margin-top:8px">{{ $e }}</p>@endforeach
      </aside>
    </div>
  </form>
</div>
@endsection
