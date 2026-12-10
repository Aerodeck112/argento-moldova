@php use App\Support\Ui; use App\Domain\Support\Money; @endphp
<!DOCTYPE html>
<html lang="{{ $lang ?? 'ro' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ?? 'Argento Metal Moldova' }}{{ isset($title) ? ' | Argento Moldova' : '' }}</title>
<meta name="description" content="{{ Str::limit(strip_tags($description ?? 'Argento Metal Moldova: elemente de fixare, feronerie, accesorii pentru porți, scule și echipamente de protecție. Prețuri în MDL, livrare în Chișinău, ridicare din depozit.'), 158) }}">
@if(($noindex ?? false) || config('argento.staging'))<meta name="robots" content="noindex, {{ config('argento.staging') ? 'nofollow' : 'follow' }}">@endif
@isset($canonical)<link rel="canonical" href="{{ $canonical }}">@endisset
@stack('hreflang')
<meta property="og:site_name" content="Argento Metal Moldova">
<meta property="og:title" content="{{ $title ?? 'Argento Metal Moldova' }}">
<meta property="og:type" content="{{ $ogType ?? 'website' }}">
@isset($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endisset
<meta name="theme-color" content="#121212">
<link rel="icon" href="{{ asset('img/argento-logo.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/shop.css') }}?v={{ config('argento.version') }}">
@stack('head')
</head>
<body>
<a class="skip" href="#continut">Sari la conținut</a>
@if(config('argento.staging'))<div class="staging">Mediu de probă (staging): neindexat, emailurile nu sunt expediate.</div>@endif
<div class="top"><div class="wrap">
  @php $cheap = collect($ship->zones)->sortBy('fee_minor')->first(); @endphp
  <span>@if($cheap)Livrare {{ $cheap['name'] }}: {{ Money::format($cheap['fee_minor']) }} · @endif<span class="hide-m">gratuit la comenzi peste {{ Money::format($ship->freeThresholdMinor) }} în zonele deservite · </span>ridicare din depozit</span>
  @if(!empty($co['phone']))<a href="tel:{{ preg_replace('/[^+0-9]/', '', $co['phone']) }}">{{ $co['phone'] }}</a>@endif
</div></div>
<header class="head"><div class="wrap">
  <a class="logo" href="{{ u('/') }}" aria-label="Argento — pagina principală"><img src="{{ asset('img/argento-logo.svg') }}" alt="Argento" width="229" height="120"></a>
  <form class="search" action="{{ u('/cautare/') }}" method="get" role="search">
    <label class="sr" for="q">Caută în catalog</label>
    <input id="q" type="search" name="q" value="{{ $search ?? '' }}" placeholder="Cod, denumire sau dimensiune (ex. 40x40)" autocomplete="off" enterkeyhint="search">
    <button type="submit">Caută</button>
  </form>
  <div class="acts">
    <a href="{{ u('/contul-meu/') }}">{{ auth()->check() ? 'Cont' : 'Intră' }}</a>
    <a href="{{ u('/cos/') }}" aria-label="Coș, {{ $cartCount }} articole">Coș <span class="cnt">{{ $cartCount }}</span></a>
  </div>
</div></header>
<nav class="nav" aria-label="Categorii"><div class="wrap"><ul>
  <li><a href="{{ u('/magazin/') }}">Catalog</a></li>
  @foreach($navCategories as $c)<li><a href="{{ $c->url() }}">{{ Str::title(mb_strtolower($c->name)) }}</a></li>@endforeach
  <li><a href="{{ u('/parteneriat/') }}">Parteneriat B2B</a></li>
</ul></div></nav>
<main id="continut">
  @isset($breadcrumbs)
  <div class="wrap"><nav class="crumbs" aria-label="Fir de navigare"><ol><li><a href="{{ u('/') }}">Acasă</a></li>@foreach($breadcrumbs as [$n, $u])<li>@if($loop->last)<span aria-current="page">{{ $n }}</span>@else<a href="{{ $u }}">{{ $n }}</a>@endif</li>@endforeach</ol></nav></div>
  {{ Ui::breadcrumbLd($breadcrumbs) }}
  @endisset
  <div class="wrap">
    @if(session('ok'))<p class="note ok" role="status">{{ session('ok') }}</p>@endif
    @if(session('error'))<p class="note err" role="alert">{{ session('error') }}</p>@endif
    @foreach((array) session('notes', []) as $n)<p class="note">{{ $n }}</p>@endforeach
  </div>
  @yield('content')
</main>
<footer class="foot">
  <div class="wrap">
    <div>
      <h2>{{ $co['name'] ?? 'Argento Metal SRL' }}</h2>
      <p>{{ $co['address'] ?? '' }}<br>@if(!empty($co['phone']))Tel: <a href="tel:{{ preg_replace('/[^+0-9]/', '', $co['phone']) }}">{{ $co['phone'] }}</a><br>@endif @if(!empty($co['email']))<a href="mailto:{{ $co['email'] }}">{{ $co['email'] }}</a>@endif</p>
      <p>Parte din Argento Group. Prețuri în lei moldovenești (MDL).</p>
    </div>
    <div><h2>Catalog</h2><ul>@foreach($navCategories as $c)<li><a href="{{ $c->url() }}">{{ Str::title(mb_strtolower($c->name)) }}</a></li>@endforeach</ul></div>
    <div><h2>Informații</h2><ul>@foreach(($menu['header'] ?? collect())->concat($menu['footer'] ?? collect()) as $m)<li><a href="{{ u($m->url) }}">{{ $m->label }}</a></li>@endforeach</ul></div>
  </div>
  <div class="legal">© {{ date('Y') }} {{ $co['name'] ?? 'Argento Metal SRL' }}</div>
</footer>
<script src="{{ asset('js/shop.js') }}?v={{ config('argento.version') }}" defer></script>
</body>
</html>
