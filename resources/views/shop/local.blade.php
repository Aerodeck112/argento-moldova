@php
  use App\Support\Ui; use App\Domain\Support\Money; use App\Models\LocalPage;
  $ru = $lang === 'ru';
  $T = fn (string $ro, string $ruText) => $ru ? $ruText : $ro;
  $name = $ru ? $r['ru'] : $r['district'];
  $city = in_array($slug, ['chisinau', 'balti'], true);
  $area = $ru ? ($r['labelRu'] ?? ($r['ru'].'ский район')) : ($r['label'] ?? 'raionul '.$r['district']);
  if ($ru && ! $r['labelRu']) { $area = 'район '.$r['ru']; }
  $towns = $ru ? $r['townsRu'] : $r['towns'];
  $coName = $company['name'] ?? 'Argento Metal SRL';
  $free = Money::format($rules->freeThresholdMinor);
  $pickup = $rules->pickupFeeMinor === 0 ? $T('gratuit', 'бесплатно') : Money::format($rules->pickupFeeMinor);
  $fixed = $zones->isNotEmpty();
  $title = $T("Feronerie, șuruburi și scule cu livrare în {$name}", "Крепёж, фурнитура и инструменты с доставкой: {$name}");
  $desc = $fixed
    ? $T("Livrare Argento în {$area}: de la ".Money::format($zones->first()->fee_minor).", gratuit peste {$free}. Șuruburi, feronerie, conectori pentru lemn, scule. Prețuri în MDL, pentru persoane fizice și firme.",
         "Доставка Argento, {$area}: от ".Money::format($zones->first()->fee_minor).", бесплатно от {$free}. Шурупы, крепёж, соединители для дерева, инструменты. Цены в MDL, для частных лиц и компаний.")
    : $T("Argento livrează în {$area}: costul transportului se comunică la comandă. Șuruburi, feronerie, conectori pentru lemn, scule. Prețuri în MDL, pentru persoane fizice și firme.",
         "Argento доставляет в {$area}: стоимость доставки сообщается при заказе. Шурупы, крепёж, соединители для дерева, инструменты. Цены в MDL, для частных лиц и компаний.");
  $faq = [
    [$T("Cât costă livrarea în {$name}?", "Сколько стоит доставка: {$name}?"),
      $fixed ? $zones->map(fn ($z) => $z->name.': '.Money::format($z->fee_minor))->join('; ').'. '.$T("Pentru comenzi cu marfă peste {$free} livrarea în aceste zone este gratuită.", "Для заказов с товаром на сумму свыше {$free} доставка в эти зоны бесплатна.")
             : $T("Pentru {$area} transportul se ofertează separat: după plasarea comenzii vă comunicăm costul, iar comanda devine fermă numai după ce îl acceptați.", "Для {$area} доставка рассчитывается отдельно: после оформления заказа мы сообщаем стоимость, и заказ подтверждается только после вашего согласия.")],
    [$T('Pot ridica comanda personal?', 'Можно ли забрать заказ самостоятельно?'), $T('Da, din depozitul din Chișinău', 'Да, со склада в Кишинёве').': '.($company['address'] ?? '').'. '.$T('Ridicarea este', 'Самовывоз').' '.$pickup.'.'],
    [$T('Cum plătesc?', 'Как оплатить?'), $T('Numerar la livrare sau la ridicare, ori prin transfer bancar. Plata la termen este disponibilă doar firmelor partenere cu condiții aprobate.', 'Наличными при доставке или самовывозе либо банковским переводом. Отсрочка платежа доступна только компаниям-партнёрам с утверждёнными условиями.')],
    [$T("Vindeți și firmelor din {$name}?", "Работаете ли вы с компаниями: {$name}?"), $T('Da. Magazinele, firmele de construcții, montatorii de acoperișuri și atelierele pot cere parteneriat B2B: prețuri pentru firme, comandă rapidă după cod și plată la termen după aprobare.', 'Да. Магазины, строительные компании, кровельщики и мастерские могут подать заявку на партнёрство B2B: цены для компаний, быстрый заказ по артикулу и отсрочка платежа после одобрения.')],
  ];
  $self = LocalPage::url($slug, $lang);
@endphp
@extends('layouts.shop', ['title' => $title, 'lang' => $lang, 'canonical' => $self, 'description' => $desc,
  'breadcrumbs' => [[$T('Livrare în Moldova', 'Доставка по Молдове'), LocalPage::hubUrl($lang)], [$name, $self]]])
@push('hreflang')
<link rel="alternate" hreflang="ro" href="{{ LocalPage::url($slug) }}"><link rel="alternate" hreflang="ru" href="{{ LocalPage::url($slug, 'ru') }}"><link rel="alternate" hreflang="x-default" href="{{ LocalPage::url($slug) }}">
@endpush
@section('content')
<div class="wrap loc">
  <p class="loc-lang"><a href="{{ LocalPage::url($slug, $ru ? 'ro' : 'ru') }}" hreflang="{{ $ru ? 'ro' : 'ru' }}" lang="{{ $ru ? 'ro' : 'ru' }}">{{ $ru ? 'Română' : 'Русский' }}</a></p>
  <h1>{{ $title }}</h1>
  <p class="loc-lead">{{ $T("{$coName} livrează elemente de fixare, feronerie pentru construcții, accesorii pentru acoperișuri, porți și garduri, scule și echipamente de protecție în {$area}", "{$coName} доставляет крепёж, строительную фурнитуру, комплектующие для кровли, ворот и заборов, инструменты и средства защиты в {$area}") }}@if(count($towns) > 1 || $towns[0] !== $name) ({{ implode(', ', $towns) }})@endif. {{ $T('Comandați online, cu prețuri în lei moldovenești.', 'Заказывайте онлайн, цены в молдавских леях.') }}</p>

  <div class="loc-box">
    <h2>{{ $T("Livrare în {$name}", "Доставка: {$name}") }}</h2>
    <table><tbody>
      @foreach($zones as $z)<tr><th>{{ $z->name }}</th><td><strong>{{ Money::format($z->fee_minor) }}</strong>@if($z->localities->isNotEmpty())<br><span class="mut">{{ $z->localities->pluck('name')->join(', ') }}</span>@endif</td></tr>@endforeach
      @if($fixed)<tr><th>{{ $T('Transport gratuit', 'Бесплатная доставка') }}</th><td>{{ $T("pentru comenzi cu marfă peste {$free}, în zonele de mai sus", "для заказов с товаром на сумму свыше {$free}, в указанных зонах") }}</td></tr>
      <tr><th>{{ $T('Alte localități', 'Другие населённые пункты') }}</th><td>{{ $T('ofertă de transport, comunicată după plasarea comenzii', 'стоимость доставки сообщается после оформления заказа') }}</td></tr>
      @else<tr><th>{{ $T('Transport', 'Доставка') }}</th><td><strong>{{ $T('ofertă de transport', 'индивидуальный расчёт') }}</strong><br>{{ $T('După plasarea comenzii vă comunicăm costul. Comanda devine fermă numai după ce îl acceptați.', 'После оформления заказа мы сообщаем стоимость. Заказ подтверждается только после вашего согласия.') }}</td></tr>@endif
      <tr><th>{{ $T('Ridicare din depozit', 'Самовывоз со склада') }}</th><td>{{ $pickup }} · {{ $company['address'] ?? '' }}</td></tr>
      <tr><th>{{ $T('Plată', 'Оплата') }}</th><td>{{ $T('numerar la livrare sau la ridicare, transfer bancar', 'наличными при доставке или самовывозе, банковский перевод') }}</td></tr>
    </tbody></table>
    @if($note)<p class="loc-note">{{ $note }}</p>@endif
    <p class="mut">{{ $T('Costul exact apare în pagina de finalizare, înainte de trimiterea comenzii.', 'Точная стоимость показывается на странице оформления, до отправки заказа.') }} <a href="{{ u('/plata-si-livrare/') }}">{{ $T('Toate condițiile de livrare și plată', 'Все условия доставки и оплаты') }}</a></p>
  </div>

  <div class="loc-two">
    <div><span class="b2b-k">{{ $T('Pentru casă și gospodărie', 'Для дома и хозяйства') }}</span><h2>{{ $T('Persoane fizice', 'Частным лицам') }}</h2>
      <p>{{ $T('Cumpărați fără cont, de la o singură bucată. Găsiți produsul după denumire, cod sau dimensiune, iar un operator confirmă fiecare comandă.', 'Покупайте без регистрации, от одной штуки. Ищите товар по названию, артикулу или размеру; каждый заказ подтверждает оператор.') }}</p>
      <a class="btn btn-y" href="{{ u('/magazin/') }}">{{ $T('Vezi catalogul', 'Открыть каталог') }}</a></div>
    <div class="loc-k"><span class="b2b-k">{{ $T('Pentru firme', 'Для компаний') }}</span><h2>{{ $T("Magazine, constructori și montatori din {$name}", "Магазины, строители и монтажники: {$name}") }}</h2>
      <p>{{ $T('Prețuri pentru firme, comandă rapidă după cod, facturi și istoric în Portalul B2B, plată la termen după aprobare.', 'Цены для компаний, быстрый заказ по артикулу, счета и история в B2B-портале, отсрочка платежа после одобрения.') }}</p>
      <a class="btn btn-y" href="{{ u($ru ? '/parteneriat/ru/' : '/parteneriat/') }}">{{ $T('Solicită parteneriat', 'Стать партнёром') }}</a> <a class="b2b-l" href="{{ u('/portal/') }}">{{ $T('Am deja cont: Portal B2B', 'Уже есть доступ: B2B-портал') }}</a></div>
  </div>
</div>
<section class="wrap"><h2>{{ $T('Ce puteți comanda', 'Что можно заказать') }}</h2>
  <div class="tiles">@foreach($categories as $c)<a class="tile tile-img" href="{{ $c->url() }}"><span class="tile-ph">{{ Ui::img($c->image, '', 'thumb') }}</span><b>{{ $c->name }}</b></a>@endforeach</div>
</section>
@if($products->isNotEmpty())@include('shop.partials.rail', ['title' => $T('Produse noi în catalog', 'Новинки каталога'), 'items' => $products, 'more' => u('/magazin/')])@endif
<div class="wrap loc">
  <h2>{{ $T('Întrebări frecvente', 'Частые вопросы') }}</h2>
  <div class="loc-faq">@foreach($faq as [$q, $a])<details @if($loop->first) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>@endforeach</div>
  <h2>{{ $T('Livrăm și în', 'Доставляем также') }}</h2>
  <p class="loc-near">@foreach($near as $n)<a href="{{ LocalPage::url($n, $lang) }}">{{ $ru ? $regions[$n]['ru'] : $regions[$n]['district'] }}</a>@endforeach<a href="{{ LocalPage::hubUrl($lang) }}">{{ $T('Toate raioanele', 'Все районы') }}</a></p>
  <p>@if(!empty($company['phone'])){{ $T('Telefon', 'Телефон') }}: <a href="tel:{{ preg_replace('/[^+0-9]/', '', $company['phone']) }}">{{ $company['phone'] }}</a>@endif @if(!empty($company['email'])) · <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a>@endif</p>
</div>
{{ Ui::jsonLd(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'inLanguage' => $lang, 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)]) }}
{{ Ui::jsonLd(array_filter(['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $title, 'serviceType' => $T('Livrare de feronerie și elemente de fixare', 'Доставка крепежа и фурнитуры'), 'url' => $self, 'inLanguage' => $lang,
  'provider' => array_filter(['@type' => 'Organization', 'name' => $coName, 'url' => u('/'), 'telephone' => $company['phone'] ?? null]),
  'areaServed' => ['@type' => 'AdministrativeArea', 'name' => $r['district'], 'containedInPlace' => ['@type' => 'Country', 'name' => 'Moldova']]])) }}
@endsection
