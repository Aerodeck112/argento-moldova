@extends('layouts.shop', ['title' => 'Livrare și plată', 'canonical' => u('/plata-si-livrare/'), 'breadcrumbs' => [['Livrare și plată', u('/plata-si-livrare/')]],
  'description' => 'Tarife de livrare Argento în Republica Moldova, ridicare din depozitul din Chișinău și metode de plată: numerar la livrare și transfer bancar.'])
@php use App\Domain\Support\Money; $cmp = $rules->thresholdInclusive ? 'de cel puțin' : 'care depășesc'; @endphp
@section('content')
<div class="wrap prose">
  <h1>Livrare și plată</h1>
  <h2>Tarife de livrare</h2>
  <table><thead><tr><th>Zonă</th><th>Tarif</th><th>Localități</th></tr></thead><tbody>
    @foreach($zones as $z)<tr><td><strong>{{ $z->name }}</strong></td><td>{{ Money::format($z->fee_minor) }}</td><td>{{ $z->localities->pluck('name')->join(', ') ?: 'lista se publică după confirmare' }}</td></tr>@endforeach
    <tr><td><strong>Ridicare din depozit</strong></td><td>{{ $rules->pickupFeeMinor === 0 ? 'gratuit' : Money::format($rules->pickupFeeMinor) }}</td><td>{{ $company['address'] ?? '' }}</td></tr>
    <tr><td><strong>Alte localități</strong></td><td>ofertă de transport</td><td>Vă comunicăm costul, iar comanda devine fermă după ce îl acceptați.</td></tr>
  </tbody></table>
  <p>Pentru comenzile {{ $cmp }} <strong>{{ Money::format($rules->freeThresholdMinor) }}</strong> (valoarea mărfii după reduceri, fără transport), livrarea este gratuită în zonele deservite de mai sus.</p>
  <p><a href="{{ \App\Models\LocalPage::hubUrl() }}">Condițiile de livrare pentru fiecare raion al Republicii Moldova</a></p>
  <p class="mut">Costul exact apare în pagina de finalizare, înainte de trimiterea comenzii, și este salvat pe comandă.</p>
  <h2>Metode de plată</h2>
  <ul>
    <li><strong>Numerar la livrare</strong> sau la ridicarea din depozit.</li>
    @if(($bank['enabled'] ?? false) && \App\Services\OrderService::bankReady($bank))<li><strong>Transfer bancar</strong>: beneficiar {{ $bank['beneficiary'] }}, IDNO {{ $bank['idno'] }}, {{ $bank['bank'] }}, IBAN {{ $bank['iban'] }}. La plată menționați numărul comenzii.</li>@endif
    <li><strong>Plată la termen</strong>: numai pentru partenerii B2B cu condiții aprobate. <a href="{{ u('/parteneriat/') }}">Solicită parteneriat</a></li>
  </ul>
  <p>Factura fiscală este emisă de {{ $company['name'] ?? 'Argento Metal SRL' }}.</p>
  <h2>Contact</h2>
  <p>@if(!empty($company['phone']))Telefon: <a href="tel:{{ preg_replace('/[^+0-9]/', '', $company['phone']) }}">{{ $company['phone'] }}</a><br>@endif @if(!empty($company['email']))Email: <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a>@endif</p>
</div>
@endsection
