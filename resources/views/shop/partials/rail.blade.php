<section class="wrap rail" data-rail>
  <div class="rail-h"><h2>{{ $title }}</h2>
    <div class="rail-c">@if(!empty($more))<a href="{{ $more }}">Vezi toate</a>@endif
      <button type="button" data-rail-dir="-1" aria-label="Produsele anterioare"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M15 4l-8 8 8 8" fill="none" stroke="currentColor" stroke-width="2.5"/></svg></button>
      <button type="button" data-rail-dir="1" aria-label="Produsele următoare"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M9 4l8 8-8 8" fill="none" stroke="currentColor" stroke-width="2.5"/></svg></button>
    </div>
  </div>
  <div class="rail-t" tabindex="0" aria-label="{{ $title }}">@foreach($items as $p)@include('shop.partials.card', ['p' => $p])@endforeach</div>
</section>
