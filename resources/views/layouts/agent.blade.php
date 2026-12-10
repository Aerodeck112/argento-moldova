<!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#121212">
<title>{{ $title ?? 'Agent' }} | Argento agent</title>
<link rel="icon" href="{{ asset('img/argento-logo.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/agent.css') }}?v={{ config('argento.version') }}">
</head>
<body>
@if(config('argento.staging'))<div class="staging">Mediu de probă: notificările nu sunt expediate.</div>@endif
<header class="ahead"><a href="{{ u('/agent/') }}" class="brand">Argento · agent</a>
  <span class="who">{{ auth()->user()->name }}</span>
  <form method="post" action="{{ u('/contul-meu/iesire') }}">@csrf<button class="link">Ieșire</button></form>
</header>
<div id="offline" class="bar warn" hidden>Fără semnal. Ce salvați rămâne pe telefon și se trimite automat când revine conexiunea.</div>
<div id="queue" class="bar info" hidden><span id="queue-text"></span> <button type="button" id="queue-send" class="link">Trimite acum</button><ul id="queue-list"></ul></div>
<main id="continut">
  @if(session('status'))<p class="note ok" role="status">{{ session('status') }}</p>@endif
  @if($errors->any())<div class="note err" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
<nav class="tabs" aria-label="Acțiuni principale">
  @foreach([['/agent/', 'Astăzi', 'M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'], ['/agent/vizita/', 'Vizită', 'M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z'], ['/agent/client-nou/', 'Client nou', 'M12 5v14M5 12h14'], ['/agent/comanda/', 'Comandă', 'M4 5h2l2 11h10l2-8H7M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2z'], ['/agent/clienti/', 'Clienți', 'M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0zM4 21a8 8 0 0 1 16 0']] as [$href, $label, $d])
  <a href="{{ u($href) }}" @if(request()->is(trim($href, '/')) || ($href !== '/agent/' && request()->is(trim($href, '/').'/*'))) aria-current="page" @endif><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $d }}"/></svg><span>{{ $label }}</span></a>
  @endforeach
</nav>
<script src="{{ asset('js/agent.js') }}?v={{ config('argento.version') }}" defer></script>
</body>
</html>
