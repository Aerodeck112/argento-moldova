@extends('layouts.shop', ['title' => 'Contact și depozit Chișinău', 'canonical' => u('/contact/'), 'breadcrumbs' => [['Contact', u('/contact/')]],
  'description' => 'Contact Argento Metal SRL: depozit și ridicare comenzi în Chișinău, str. Uzinelor 199/1. Telefon, email și zone de livrare.'])
@php use App\Support\Ui; use App\Domain\Support\Money; @endphp
@section('content')
<div class="wrap prose">
  <h1>Contact</h1>
  <h2>{{ $company['name'] ?? 'Argento Metal SRL' }}</h2>
  <p><strong>Depozit și ridicare comenzi:</strong> {{ $company['address'] ?? '' }}<br>
  @if(!empty($company['schedule']))<strong>Program:</strong> {{ $company['schedule'] }}<br>@endif
  @if(!empty($company['phone']))<strong>Telefon:</strong> <a href="tel:{{ preg_replace('/[^+0-9]/', '', $company['phone']) }}">{{ $company['phone'] }}</a><br>@endif
  @if(!empty($company['email']))<strong>Email:</strong> <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a>@endif</p>
  <h2>Zone deservite</h2>
  <ul>@foreach($zones as $z)<li>{{ $z->name }} — {{ Money::format($z->fee_minor) }}</li>@endforeach<li>Alte localități din Republica Moldova — cu ofertă de transport</li></ul>
  <p><a class="btn btn-y" href="{{ u('/parteneriat/') }}">Solicită parteneriat B2B</a></p>
</div>
{{ Ui::jsonLd(array_filter(['@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $company['name'] ?? 'Argento Metal SRL', 'url' => u('/'), 'image' => asset('img/argento-logo.svg'), 'telephone' => $company['phone'] ?? null, 'email' => $company['email'] ?? null, 'currenciesAccepted' => 'MDL',
  'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Str. Uzinelor nr. 199/1', 'addressLocality' => 'Chișinău', 'addressCountry' => 'MD'],
  'geo' => !empty($company['lat']) ? ['@type' => 'GeoCoordinates', 'latitude' => $company['lat'], 'longitude' => $company['lng']] : null])) }}
@endsection
