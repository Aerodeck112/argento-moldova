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
@if($v = ($seo['google'] ?? null))<meta name="google-site-verification" content="{{ $v }}">@endif
@if($v = ($seo['bing'] ?? null))<meta name="msvalidate.01" content="{{ $v }}">@endif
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
  <a class="allbtn" href="{{ u('/magazin/') }}" data-mega-open aria-expanded="false" aria-controls="mega"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18" stroke="currentColor" stroke-width="2.5" fill="none"/></svg><span>Toate produsele</span></a>
  <form class="search" action="{{ u('/cautare/') }}" method="get" role="search" data-suggest="{{ url('/cautare/sugestii.json') }}">
    <label class="sr" for="q">Caută în catalog</label>
    <input id="q" type="search" name="q" value="{{ $search ?? '' }}" placeholder="Cod, denumire sau dimensiune (ex. 40x40)" autocomplete="off" enterkeyhint="search" role="combobox" aria-expanded="false" aria-controls="sugestii" aria-autocomplete="list">
    <button type="submit" aria-label="Caută"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M15.5 15.5L21 21" stroke="currentColor" stroke-width="2.5"/></svg><span>Caută</span></button>
    <div class="sug" id="sugestii" role="listbox" hidden></div>
  </form>
  <div class="acts">
    <a class="b2b" href="{{ u('/portal/') }}"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M3 21V7l9-4 9 4v14M9 21v-6h6v6M8 10h.01M12 10h.01M16 10h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/></svg><span>Portal B2B</span></a>
    <a href="{{ u('/contul-meu/') }}"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" fill="none" stroke="currentColor" stroke-width="2"/></svg><span>{{ auth()->check() ? 'Contul meu' : 'Intră în cont' }}</span></a>
    <a href="{{ u('/cos/') }}" aria-label="Coș, {{ $cartCount }} articole"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M2 3h3l3 12h10l3-8H7" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="9" cy="19.5" r="1.6"/><circle cx="17" cy="19.5" r="1.6"/></svg><span>Coș</span><span class="cnt">{{ $cartCount }}</span></a>
  </div>
</div></header>
<nav class="nav" aria-label="Categorii"><div class="wrap"><ul>
  @foreach($navCategories as $c)<li><a href="{{ $c->url() }}">{{ Str::ucfirst(mb_strtolower($c->name)) }}</a></li>@endforeach
  <li><a href="{{ u('/portal/') }}">Portal B2B</a></li>
  <li><a href="{{ u('/parteneriat/') }}">Parteneriat B2B</a></li>
</ul></div></nav>
<div class="mega" id="mega" hidden>
  <div class="wrap">
    <div class="mega-top"><strong>Toate produsele</strong><button type="button" class="mega-x" data-mega-close aria-label="Închide meniul">×</button></div>
    <div class="mega-in">
      <ul class="mega-l">
        @foreach($navCategories as $i => $c)<li><a href="{{ $c->url() }}" data-mega-tab="{{ $i }}" class="{{ $i === 0 ? 'is-on' : '' }}"><span class="mi">{{ Ui::img($c->image, '', 'thumb') }}</span><span>{{ Str::ucfirst(mb_strtolower($c->name)) }}</span><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.5"/></svg></a></li>@endforeach
        <li class="mega-all"><a href="{{ u('/magazin/') }}">Tot catalogul</a></li>
      </ul>
      <div class="mega-r">
        @foreach($navCategories as $i => $c)
        <div class="mega-p{{ $i === 0 ? ' is-on' : '' }}" data-mega-panel="{{ $i }}">
          <a class="mega-h" href="{{ $c->url() }}">{{ Str::ucfirst(mb_strtolower($c->name)) }}: vezi toate</a>
          <div class="mega-g">@foreach($c->children as $ch)<a href="{{ $ch->url() }}"><span class="mi">{{ Ui::img($ch->image, '', 'thumb') }}</span><span>{{ $ch->name }}</span></a>@endforeach</div>
        </div>
        @endforeach
      </div>
    </div>
  </div>
</div>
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
    <div><h2>Informații</h2><ul>@foreach(($menu['header'] ?? collect())->concat($menu['footer'] ?? collect()) as $m)<li><a href="{{ u($m->url) }}">{{ $m->label }}</a></li>@endforeach<li><a href="{{ u('/solicita-oferta/') }}">Solicită o ofertă</a></li>@if($qualityOn ?? false)<li><a href="{{ u('/calitate/') }}">Calitatea produselor</a></li>@endif<li><a href="{{ \App\Models\LocalPage::hubUrl() }}">Livrare în toată Moldova</a></li><li><a href="{{ \App\Models\LocalPage::hubUrl('ru') }}" lang="ru" hreflang="ru">Доставка по Молдове</a></li></ul></div>
  </div>
  <div class="wrap news">
    <form method="post" action="{{ u('/abonare') }}" id="abonare">@csrf
      <h2>Noutăți și oferte pe email</h2>
      <p>Alegeți ce vi se potrivește și primiți doar ofertele pentru domeniul dumneavoastră.</p>
      <div class="news-r">
        <label class="sr" for="nl-email">Email</label><input id="nl-email" type="email" name="email" required maxlength="255" placeholder="adresa@exemplu.md" autocomplete="email" value="{{ old('email') }}">
        <label class="sr" for="nl-seg">Domeniu</label><select id="nl-seg" name="segment">@foreach(\App\Models\MailContact::SEGMENTS as $k => $v)<option value="{{ $k }}" @selected(old('segment') === $k)>{{ $v }}</option>@endforeach</select>
        <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
        <button class="btn btn-y" type="submit">Abonează-mă</button>
      </div>
      <label class="news-c"><input type="checkbox" name="acord" value="1" required> Sunt de acord să primesc emailuri comerciale de la {{ $co['name'] ?? 'Argento Metal SRL' }}. Mă pot dezabona oricând.</label>
      @error('email')<p class="news-e" role="alert">{{ $message }}</p>@enderror @error('acord')<p class="news-e" role="alert">{{ $message }}</p>@enderror
    </form>
  </div>
  <div class="legal">© {{ date('Y') }} {{ $co['name'] ?? 'Argento Metal SRL' }} · Site realizat de <a href="https://vitim.ro/servicii/site-uri-web" rel="noopener" target="_blank">VITIM</a></div>
</footer>
@if(($qc['on'] ?? false) && !request()->is('solicita-oferta*', 'finalizare*', 'cos*'))
<div class="qc" data-qc>
  <button type="button" class="qc-b" data-qc-open aria-label="Contact rapid" aria-expanded="false" aria-controls="qc-p"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M8 9h8M8 12h5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span>Contact rapid</span></button>
  <section class="qc-p" id="qc-p" hidden aria-label="Contact rapid">
    <header><strong data-qc-title>Contact rapid</strong><button type="button" data-qc-back hidden aria-label="Înapoi la canale">‹</button><button type="button" data-qc-close aria-label="Închide">×</button></header>
    <div class="qc-l" data-qc-list>
      <button type="button" class="qc-i qc-of" data-qc-offer><span class="qc-ic"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 3h9l4 4v14H6z M14 3v5h5 M9 12h7 M9 16h7" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span><span><b>Solicită o ofertă</b><small>Scrieți produsele și cantitățile, vă sunăm înapoi</small></span></button>
      @if($qc['whatsapp'])<a class="qc-i qc-wa" href="{{ $qc['whatsapp'] }}" target="_blank" rel="noopener"><span class="qc-ic"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 2a8 8 0 1 1-4.2 14.8l-.4-.2-2.6.7.7-2.5-.3-.4A8 8 0 0 1 12 4zm-3 4c-.3 0-.6.1-.8.4-.3.3-1 1-1 2.300s1 2.700 1.200 2.900c.1.200 2 3.200 5 4.400 2.500 1 3 .800 3.500.700.600-.1 1.700-.7 2-1.400.200-.7.200-1.200.100-1.400l-.5-.3-1.800-.9c-.2-.1-.5-.1-.7.1l-.7.9c-.1.2-.3.2-.5.1-1.200-.5-2.300-1.400-3.100-2.800-.1-.2 0-.4.1-.5l.5-.6.2-.5-.8-2c-.2-.4-.4-.4-.6-.4z"/></svg></span><span><b>WhatsApp</b><small>{{ $qc['phoneLabel'] ? 'Scrieți-ne direct' : 'Scrieți-ne' }}</small></span></a>@endif
      @if($chatOn ?? false)<button type="button" class="qc-i" data-qc-chat><span class="qc-ic"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 3l1.800 4.700L18.500 9.500l-4.700 1.800L12 16l-1.800-4.700L5.500 9.500l4.700-1.800z M18 15l.8 2.200L21 18l-2.200.8L18 21l-.8-2.200L15 18l2.200-.8z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span><span><b>Întreabă asistentul</b><small>Răspuns imediat, generat de AI</small></span></button>@endif
      @if($qc['phone'])<a class="qc-i" href="tel:{{ $qc['phone'] }}"><span class="qc-ic"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M5 4h4l2 5-2.500 1.500a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span><span><b>Sună-ne</b><small>{{ $qc['phoneLabel'] }}</small></span></a>@endif
      @if($qc['facebook'])<a class="qc-i" href="{{ $qc['facebook'] }}" target="_blank" rel="noopener"><span class="qc-ic"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M13.500 21v-7.500H16l.5-3h-3V8.600c0-.9.3-1.600 1.600-1.600h1.500V4.300C16.300 4.200 15.400 4 14.300 4 12 4 10.500 5.400 10.500 8v2.500H8v3h2.500V21z"/></svg></span><span><b>Facebook</b><small>Argento Moldova</small></span></a>@endif
      @if($qc['instagram'])<a class="qc-i" href="{{ $qc['instagram'] }}" target="_blank" rel="noopener"><span class="qc-ic"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4.500" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3.600" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="16.800" cy="7.200" r="1.200" fill="currentColor"/></svg></span><span><b>Instagram</b><small>Argento Moldova</small></span></a>@endif
    </div>
    <form class="qc-f of" data-qc-form hidden method="post" action="{{ u('/solicita-oferta') }}" novalidate>@csrf
      @include('shop.partials.offer-fields', ['p' => 'qcf', 'product' => (isset($product) && $product instanceof \App\Models\Product) ? $product : null])
      <p class="of-e" data-qc-err hidden role="alert"></p>
      <button class="btn btn-y" type="submit">Trimite cererea</button>
    </form>
    <div class="qc-ok" data-qc-ok hidden role="status"><strong>Am primit cererea <span data-qc-ref></span>.</strong><p>Un coleg vă sună la numărul lăsat, în programul de lucru.</p></div>
  </section>
</div>
<script src="{{ asset('js/contact.js') }}?v={{ config('argento.version') }}" defer></script>
@endif
@if($chatOn ?? false)
<div class="chat{{ (($qc['on'] ?? false) && !request()->is('solicita-oferta*', 'finalizare*', 'cos*')) ? ' has-dock' : '' }}" data-chat data-url="{{ u('/asistent/mesaj') }}" data-reset="{{ u('/asistent/reset') }}" data-csrf="{{ csrf_token() }}">
  <button type="button" class="chat-b" data-chat-open aria-expanded="false" aria-controls="chat-p"><svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg><span>Întreabă asistentul</span></button>
  <section class="chat-p" id="chat-p" hidden aria-label="Asistent Argento">
    <header><strong>Asistent Argento</strong><span>răspunsuri generate de AI</span><button type="button" data-chat-new title="Conversație nouă" aria-label="Conversație nouă"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 12a8 8 0 1 0 3-6.2M4 4v4h4" fill="none" stroke="currentColor" stroke-width="2"/></svg></button><button type="button" data-chat-close aria-label="Închide">×</button></header>
    <div class="chat-m" data-chat-log aria-live="polite"><div class="chat-a">Bună ziua! Vă pot ajuta să găsiți un produs, un preț sau informații despre livrare, plată și colaborarea pentru firme. Ce căutați?</div></div>
    <div class="chat-q" data-chat-hints><button type="button">Cât costă livrarea?</button><button type="button">Caut șuruburi pentru lemn</button><button type="button">Cum devin partener B2B?</button></div>
    <form data-chat-form><label class="sr" for="chat-i">Mesajul dumneavoastră</label><textarea id="chat-i" name="mesaj" rows="1" maxlength="1000" placeholder="Scrieți întrebarea…" required></textarea><button type="submit" aria-label="Trimite"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M3 20l18-8L3 4v6l11 2-11 2z"/></svg></button></form>
    <p class="chat-n">Asistentul poate greși. Prețul și disponibilitatea finale sunt cele din confirmarea comenzii.</p>
  </section>
</div>
<script src="{{ asset('js/chat.js') }}?v={{ config('argento.version') }}" defer></script>
@endif
<script src="{{ asset('js/shop.js') }}?v={{ config('argento.version') }}" defer></script>
</body>
</html>
