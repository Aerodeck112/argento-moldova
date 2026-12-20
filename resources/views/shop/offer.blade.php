@extends('layouts.shop', ['title' => 'Solicită o ofertă', 'canonical' => u('/solicita-oferta/'), 'description' => 'Cereți rapid o ofertă de preț sau mostre de la Argento: scrieți produsele și cantitățile, iar un coleg vă sună înapoi.', 'breadcrumbs' => [['Solicită o ofertă', u('/solicita-oferta/')]]])
@section('content')
<div class="wrap of-pg">
  <h1>Solicită o ofertă</h1>
  @if($sent)
    <div class="of-ok" role="status"><strong>Am primit cererea {{ $sent }}.</strong><p>Un coleg vă sună la numărul lăsat, în programul de lucru. Dacă e urgent, ne găsiți și la telefon sau pe WhatsApp.</p><a class="btn" href="{{ u('/magazin/') }}">Înapoi la catalog</a></div>
  @else
    <p class="of-lead">Scrieți ce produse și ce cantități vă interesează. Vă sunăm înapoi cu prețul și cu termenul de livrare. Pentru cantități mari sau pentru firme, răspunsul vine cu condițiile care vi se aplică.</p>
    @if($product)<p class="note">Cerere pentru: <a href="{{ $product->url() }}"><strong>{{ $product->name }}</strong></a></p>@endif
    <form class="of" method="post" action="{{ u('/solicita-oferta') }}">@csrf
      @include('shop.partials.offer-fields', ['p' => 'ofp', 'product' => $product])
      <button class="btn btn-y" type="submit">Trimite cererea</button>
    </form>
  @endif
</div>
@endsection
