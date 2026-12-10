<nav style="display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 18px" aria-label="Portal B2B">
  @foreach([['/portal/', 'Sumar'], ['/magazin/', 'Catalog cu prețurile mele'], ['/portal/comenzi/', 'Comenzi'], ['/portal/facturi/', 'Facturi și scadențe']] as [$href, $label])
    <a class="btn btn-s" href="{{ u($href) }}" @if(request()->is(trim($href, '/'))) aria-current="page" style="background:var(--y)" @endif>{{ $label }}</a>
  @endforeach
</nav>
