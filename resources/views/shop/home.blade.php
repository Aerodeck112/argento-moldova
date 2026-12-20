@extends('layouts.shop', ['title' => null, 'canonical' => u('/'), 'description' => 'Argento Metal Moldova: elemente de fixare, îmbinare a lemnului, feronerie, accesorii pentru porți, scule și echipamente de protecție. Căutare după cod și dimensiuni, prețuri în MDL.'])
@php use App\Support\Ui; @endphp
@push('head')
<link rel="preload" href="{{ asset('fonts/barlow-condensed-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ config('argento.version') }}">
<script src="{{ asset('js/home.js') }}?v={{ config('argento.version') }}" defer></script>
@endpush
@section('content')
@foreach($blocks as $b)
  @if($b->type === 'slider' && ($slides = $b->slides()))
  <section class="sl" data-slider aria-roledescription="carusel" aria-label="Prezentare Argento">
    <div class="sl-stage">
      @foreach($slides as $i => $s)
      @php $href = empty($s['url']) ? null : (Str::startsWith($s['url'], '/#') ? substr($s['url'], 1) : (Str::startsWith($s['url'], 'http') ? $s['url'] : u($s['url']))); @endphp
      <article class="sl-s{{ $i === 0 ? ' is-on' : '' }}" id="sl-{{ $i }}" role="group" aria-roledescription="diapozitiv" aria-label="{{ $i + 1 }} din {{ count($slides) }}" @if($i > 0) aria-hidden="true" @endif>
        <img src="{{ asset('media/'.$s['image']) }}" alt="" width="1920" height="900" style="object-position:{{ ['left' => '15%', 'right' => '85%'][$s['focus'] ?? ''] ?? '50%' }} 50%" @if($i === 0) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
        <div class="sl-tx"><div class="wrap">
          <{{ $i === 0 ? 'h1' : 'h2' }} class="sl-h">{{ $s['title'] ?? '' }}</{{ $i === 0 ? 'h1' : 'h2' }}>
          @if(!empty($s['text']))<p>{{ $s['text'] }}</p>@endif
          @if($href && !empty($s['button']))<a class="btn btn-y" href="{{ $href }}" @if($i > 0) tabindex="-1" @endif>{{ $s['button'] }}</a>@endif
        </div></div>
      </article>
      @endforeach
      @if(count($slides) > 1)
      <button class="sl-ar sl-prev" type="button" data-dir="-1" aria-label="Imaginea anterioară"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 4l-8 8 8 8" fill="none" stroke="currentColor" stroke-width="2.5"/></svg></button>
      <button class="sl-ar sl-next" type="button" data-dir="1" aria-label="Imaginea următoare"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M9 4l8 8-8 8" fill="none" stroke="currentColor" stroke-width="2.5"/></svg></button>
      @endif
    </div>
    @if(count($slides) > 1)
    <div class="sl-tabs"><div class="wrap">
      @foreach($slides as $i => $s)<button type="button" class="sl-tab{{ $i === 0 ? ' is-on' : '' }}" data-go="{{ $i }}" aria-controls="sl-{{ $i }}" @if($i === 0) aria-current="true" @endif><span>{{ $s['tab'] ?? ($i + 1) }}</span><i></i></button>@endforeach
      <button type="button" class="sl-pause" data-pause aria-label="Oprește derularea automată" aria-pressed="false"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path class="i-pause" d="M7 5h4v14H7zM13 5h4v14h-4z"/><path class="i-play" d="M8 5l11 7-11 7z"/></svg></button>
    </div></div>
    @endif
  </section>
  <section class="svc" aria-label="Livrare și servicii"><div class="wrap">
    @php $cheap = collect($ship->zones)->sortBy('fee_minor')->first(); @endphp
    @if($cheap)<a href="{{ u('/plata-si-livrare/') }}"><svg viewBox="0 0 32 32" width="34" height="34" aria-hidden="true"><path d="M2 8h17v14H2zM19 13h6l5 5v4H19z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="8" cy="23.5" r="2.6" fill="#fff" stroke="currentColor" stroke-width="2"/><circle cx="24" cy="23.5" r="2.6" fill="#fff" stroke="currentColor" stroke-width="2"/></svg><span><b>Livrare {{ $cheap['name'] }}</b>{{ \App\Domain\Support\Money::format($cheap['fee_minor']) }}</span></a>@endif
    <a href="{{ u('/plata-si-livrare/') }}"><svg viewBox="0 0 32 32" width="34" height="34" aria-hidden="true"><path d="M4 10l12-6 12 6v12l-12 6-12-6zM4 10l12 6 12-6M16 16v12" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg><span><b>Transport gratuit</b>la comenzi peste {{ \App\Domain\Support\Money::format($ship->freeThresholdMinor) }}, în zonele deservite</span></a>
    <a href="{{ u('/plata-si-livrare/') }}"><svg viewBox="0 0 32 32" width="34" height="34" aria-hidden="true"><path d="M4 13l3-8h18l3 8M5 13v14h22V13M13 27v-8h6v8M4 13h24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg><span><b>Ridicare din depozit</b>{{ $co['address'] ?? 'Chișinău' }}</span></a>
    <a href="{{ u('/parteneriat/') }}"><svg viewBox="0 0 32 32" width="34" height="34" aria-hidden="true"><path d="M3 9h26v16H3zM3 14h26M8 20h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg><span><b>Prețuri pentru firme</b>cont B2B cu plată la termen, după aprobare</span></a>
  </div></section>
  <section class="wrap b2b-in" aria-label="Portal B2B">
    <div class="b2b-box">
      <div><span class="b2b-k">Pentru firme partenere</span><h2>Portal B2B</h2><p>Prețurile și condițiile firmei dumneavoastră, comandă rapidă după cod, istoricul comenzilor și facturile, într-un singur loc.</p></div>
      <div class="b2b-a"><a class="btn btn-y" href="{{ u('/portal/') }}">Acces Portal B2B</a><a class="b2b-l" href="{{ u('/parteneriat/') }}">Nu aveți cont? Solicitați parteneriat</a></div>
    </div>
  </section>
  @elseif($b->type === 'configurator')
  <section class="cf" id="configurator" data-finder data-src="{{ url('/configurator/dimensiuni.json') }}" data-cart="{{ u('/cos/adauga') }}" data-csrf="{{ csrf_token() }}">
    <div class="wrap">
      <div class="cf-head"><h2>{{ $b->title }}</h2>@if(!empty($b->data['text']))<p>{{ $b->data['text'] }}</p>@endif</div>
      <div class="cf-grid">
        <div class="cf-ctl">
          <fieldset><legend>Tip</legend><div class="chips" data-groups></div></fieldset>
          <fieldset><legend>Diametru, mm</legend><div class="chips" data-diams></div></fieldset>
          <fieldset><legend><label for="cf-len">Lungime, mm</label></legend>
            <div class="cf-len"><button type="button" class="cf-st" data-len="-1" aria-label="Lungimea mai mică">−</button><output data-len-out for="cf-len">–</output><button type="button" class="cf-st" data-len="1" aria-label="Lungimea mai mare">+</button></div>
            <input id="cf-len" type="range" min="0" max="0" step="1" value="0" data-range>
            <div class="cf-ends"><span data-len-min></span><span data-len-max></span></div>
          </fieldset>
        </div>
        <div class="cf-out">
          <div class="cf-draw"><svg viewBox="0 0 800 270" role="img" aria-label="Desenul piesei alese" data-svg></svg></div>
          <div class="cf-res" data-results aria-live="polite"><p class="mut">Se încarcă dimensiunile din catalog…</p></div>
        </div>
      </div>
      @if(auth()->user()?->company_id)<p class="mut cf-note">Aici apar prețurile de listă. Prețul tău contractual se vede pe pagina produsului și în coș.</p>@endif
      <noscript><p>Configuratorul are nevoie de JavaScript. Toate produsele se găsesc și în <a href="{{ u('/magazin/') }}">catalog</a>.</p></noscript>
    </div>
  </section>
  @elseif($b->type === 'hero')
  <div class="hero"><div class="wrap">
    <h1>{{ $b->title }}</h1>
    <p class="mut" style="max-width:60ch">{{ $b->data['text'] ?? '' }}</p>
    <div class="cta"><a class="btn btn-y" href="{{ u('/magazin/') }}">Vezi catalogul</a><a class="btn" href="{{ u('/parteneriat/') }}">Devino partener B2B</a></div>
  </div></div>
  @elseif($b->type === 'categories')
  <section class="wrap"><h2>{{ $b->title }}</h2>
    <div class="tiles">@foreach($categories as $c)<a class="tile tile-img" href="{{ $c->url() }}"><span class="tile-ph">{{ Ui::img($c->image, '', 'thumb') }}</span><b>{{ $c->name }}</b><small>{{ $c->children->pluck('name')->take(4)->join(' · ') }}</small></a>@endforeach</div>
  </section>
  @elseif($b->type === 'own_brand' && $ownProducts->isNotEmpty())
  @include('shop.partials.rail', ['title' => $b->title.': '.$ownBrands->pluck('name')->join(', '), 'items' => $ownProducts, 'more' => $ownBrands->count() === 1 ? u('/brand/'.$ownBrands->first()->slug).'/' : null])
  @elseif($b->type === 'new_products' && $newProducts->isNotEmpty())
  @include('shop.partials.rail', ['title' => $b->title, 'items' => $newProducts, 'more' => u('/magazin/').'?ordonare=noi'])
  @elseif($b->type === 'brands')
  <section class="wrap"><h2>{{ $b->title }}</h2>
    <div class="brands">@foreach($brands->where('products_count', '>', 0) as $br)<a href="{{ u('/brand/'.$br->slug) }}/">@if($br->logo && $br->logo->status === 'ok')<span class="blogo">{{ Ui::img($br->logo, 'Logo '.$br->name, 'full', true, '120px') }}</span>@endif<span>{{ $br->name }} <span class="mut">({{ $br->products_count }})</span></span></a>@endforeach</div>
  </section>
  @elseif($b->type === 'partner_cta')
  <section class="wrap"><div class="band"><div><h2>{{ $b->title }}</h2><p style="margin:0">{{ $b->data['text'] ?? '' }}</p></div><a class="btn btn-y" href="{{ u('/parteneriat/') }}">Solicită parteneriat</a></div></section>
  @elseif($b->type === 'text')
  <section class="wrap prose"><h2>{{ $b->title }}</h2>{!! $b->data['html'] ?? '' !!}</section>
  @endif
@endforeach
{{ Ui::jsonLd(array_filter(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $co['name'] ?? 'Argento Metal SRL', 'url' => u('/'), 'logo' => asset('img/argento-logo.svg'), 'telephone' => $co['phone'] ?? null, 'email' => $co['email'] ?? null, 'areaServed' => ['@type' => 'Country', 'name' => 'Moldova'], 'address' => !empty($co['address']) ? ['@type' => 'PostalAddress', 'streetAddress' => $co['address'], 'addressCountry' => 'MD'] : null])) }}
@endsection
