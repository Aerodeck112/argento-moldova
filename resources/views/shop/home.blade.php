@extends('layouts.shop', ['title' => null, 'canonical' => u('/'), 'description' => 'Argento Metal Moldova: elemente de fixare, îmbinare a lemnului, feronerie, accesorii pentru porți, scule și echipamente de protecție. Căutare după cod și dimensiuni, prețuri în MDL.'])
@php use App\Support\Ui; @endphp
@section('content')
@foreach($blocks as $b)
  @if($b->type === 'hero')
  <div class="hero"><div class="wrap">
    <h1>{{ $b->title }}</h1>
    <p class="mut" style="max-width:60ch">{{ $b->data['text'] ?? '' }}</p>
    <div class="cta"><a class="btn btn-y" href="{{ u('/magazin/') }}">Vezi catalogul</a><a class="btn" href="{{ u('/parteneriat/') }}">Devino partener B2B</a></div>
  </div></div>
  @elseif($b->type === 'categories')
  <section class="wrap"><h2>{{ $b->title }}</h2>
    <div class="tiles">@foreach($categories as $c)<a class="tile" href="{{ $c->url() }}"><b>{{ $c->name }}</b><small>{{ $c->children->pluck('name')->take(4)->join(' · ') }}</small></a>@endforeach</div>
  </section>
  @elseif($b->type === 'own_brand' && $ownProducts->isNotEmpty())
  <section class="wrap"><h2>{{ $b->title }}: {{ $ownBrands->pluck('name')->join(', ') }}</h2>
    <div class="grid">@foreach($ownProducts as $p)@include('shop.partials.card', ['p' => $p])@endforeach</div>
  </section>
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
{{ Ui::jsonLd(array_filter(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $co['name'] ?? 'Argento Metal SRL', 'url' => u('/'), 'logo' => asset('img/argento-logo.svg'), 'telephone' => $co['phone'] ?? null, 'email' => $co['email'] ?? null, 'address' => !empty($co['address']) ? ['@type' => 'PostalAddress', 'streetAddress' => $co['address'], 'addressCountry' => 'MD'] : null])) }}
@endsection
