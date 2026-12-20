@php
  use App\Support\Ui; use App\Domain\Support\Money; use App\Models\LocalPage;
  $ru = $lang === 'ru';
  $T = fn (string $ro, string $ruText) => $ru ? $ruText : $ro;
  $free = Money::format($rules->freeThresholdMinor);
  $title = $T('Livrare în toată Republica Moldova', 'Доставка по всей Республике Молдова');
  $desc = $T('Argento livrează feronerie, șuruburi, conectori pentru lemn și scule în toate raioanele Republicii Moldova. Vedeți condițiile de livrare pentru localitatea dumneavoastră.', 'Argento доставляет крепёж, шурупы, соединители для дерева и инструменты во все районы Республики Молдова. Условия доставки для вашего населённого пункта.');
@endphp
@extends('layouts.shop', ['title' => $title, 'lang' => $lang, 'canonical' => LocalPage::hubUrl($lang), 'description' => $desc, 'breadcrumbs' => [[$T('Livrare în Moldova', 'Доставка по Молдове'), LocalPage::hubUrl($lang)]]])
@push('hreflang')
<link rel="alternate" hreflang="ro" href="{{ LocalPage::hubUrl() }}"><link rel="alternate" hreflang="ru" href="{{ LocalPage::hubUrl('ru') }}"><link rel="alternate" hreflang="x-default" href="{{ LocalPage::hubUrl() }}">
@endpush
@section('content')
<div class="wrap loc">
  <p class="loc-lang"><a href="{{ LocalPage::hubUrl($ru ? 'ro' : 'ru') }}" hreflang="{{ $ru ? 'ro' : 'ru' }}" lang="{{ $ru ? 'ro' : 'ru' }}">{{ $ru ? 'Română' : 'Русский' }}</a></p>
  <h1>{{ $title }}</h1>
  <p class="loc-lead">{{ $T('Livrăm din depozitul din Chișinău în toate raioanele și municipiile de mai jos, pentru persoane fizice și pentru firme. Alegeți raionul ca să vedeți condițiile.', 'Доставляем со склада в Кишинёве во все перечисленные районы и муниципии, частным лицам и компаниям. Выберите район, чтобы увидеть условия.') }}</p>
  <div class="loc-box"><table><tbody>
    @foreach($zones as $z)<tr><th>{{ $z->name }}</th><td><strong>{{ Money::format($z->fee_minor) }}</strong></td></tr>@endforeach
    <tr><th>{{ $T('Transport gratuit', 'Бесплатная доставка') }}</th><td>{{ $T("pentru comenzi cu marfă peste {$free}, în zonele de mai sus", "для заказов с товаром на сумму свыше {$free}, в указанных зонах") }}</td></tr>
    <tr><th>{{ $T('Restul țării', 'Остальная территория') }}</th><td>{{ $T('ofertă de transport, comunicată după plasarea comenzii', 'стоимость доставки сообщается после оформления заказа') }}</td></tr>
    <tr><th>{{ $T('Ridicare din depozit', 'Самовывоз со склада') }}</th><td>{{ $rules->pickupFeeMinor === 0 ? $T('gratuit', 'бесплатно') : Money::format($rules->pickupFeeMinor) }} · {{ $company['address'] ?? '' }}</td></tr>
  </tbody></table></div>
  <h2>{{ $T('Raioane și municipii', 'Районы и муниципии') }}</h2>
  <ul class="loc-grid">@foreach($regions as $slug => $r)<li><a href="{{ LocalPage::url($slug, $lang) }}"><b>{{ $ru ? $r['ru'] : $r['district'] }}</b>@if(count($r['towns']) > 1)<small>{{ implode(', ', $ru ? $r['townsRu'] : $r['towns']) }}</small>@endif</a></li>@endforeach</ul>
  <p><a class="btn btn-y" href="{{ u('/magazin/') }}">{{ $T('Vezi catalogul', 'Открыть каталог') }}</a> <a class="btn" href="{{ u($ru ? '/parteneriat/ru/' : '/parteneriat/') }}">{{ $T('Parteneriat pentru firme', 'Партнёрство для компаний') }}</a></p>
</div>
{{ Ui::jsonLd(array_filter(['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $title, 'url' => LocalPage::hubUrl($lang), 'inLanguage' => $lang,
  'provider' => array_filter(['@type' => 'Organization', 'name' => $company['name'] ?? 'Argento Metal SRL', 'url' => u('/'), 'telephone' => $company['phone'] ?? null]), 'areaServed' => ['@type' => 'Country', 'name' => 'Moldova']])) }}
@endsection
