@extends('layouts.shop')
@section('content')
<div class="wrap">
  <h1>{{ $h1 }}</h1>
  @if(!empty($intro) && $products->currentPage() === 1)<div class="prose mut">{!! $intro !!}</div>@endif
  @if(!empty($children) && $children->isNotEmpty())<div class="subtiles">@foreach($children as $c)<a href="{{ $c->url() }}"><span class="mi">{{ \App\Support\Ui::img($c->image, '', 'thumb') }}</span><span>{{ $c->name }}</span></a>@endforeach</div>@endif
  <div class="listing">
    <aside class="filters" aria-label="Filtre">
      @if($filterBrands->count() > 1 || $filterAttrs->isNotEmpty())
      <form method="get">
        @isset($search)<input type="hidden" name="q" value="{{ $search }}">@endisset
        @if($filterBrands->count() > 1)
        <details {{ $active['brand'] ? 'open' : '' }}><summary>Marcă</summary><div class="opts">
          @foreach($filterBrands as $b)<label><input type="checkbox" name="marca[]" value="{{ $b->slug }}" @checked(in_array($b->slug, $active['brand']))> {{ $b->name }}</label>@endforeach
        </div></details>
        @endif
        @foreach($filterAttrs as $name => $values)
        <details {{ isset($active['attr'][$name]) ? 'open' : '' }}><summary>{{ $name }}</summary><div class="opts">
          @foreach($values as $v)<label><input type="checkbox" name="a[{{ $name }}][]" value="{{ $v->value_key }}" @checked(in_array($v->value_key, $active['attr'][$name] ?? []))> <span class="mono">{{ $v->value }}</span></label>@endforeach
        </div></details>
        @endforeach
        <button class="btn btn-k btn-s" type="submit">Aplică filtrele</button>
        @if($active['brand'] || $active['attr'])<a class="btn btn-s" href="{{ $baseUrl }}{{ isset($search) ? '?q='.urlencode($search) : '' }}">Șterge</a>@endif
      </form>
      @endif
    </aside>
    <div>
      <div class="bar">
        <span>{{ $products->total() }} {{ $products->total() === 1 ? 'produs' : 'produse' }}</span>
        <form method="get">
          @foreach(array_filter(explode('&', http_build_query(request()->except(['ordonare', 'page'])))) as $pair)
            @php [$hk, $hv] = array_map('urldecode', explode('=', $pair, 2) + [1 => '']); @endphp
            <input type="hidden" name="{{ $hk }}" value="{{ $hv }}">
          @endforeach
          <label class="sr" for="ord">Ordonare</label>
          <select id="ord" name="ordonare" onchange="this.form.submit()">
            <option value="">Denumire A–Z</option>
            <option value="pret-crescator" @selected(request('ordonare') === 'pret-crescator')>Preț crescător</option>
            <option value="pret-descrescator" @selected(request('ordonare') === 'pret-descrescator')>Preț descrescător</option>
            <option value="noi" @selected(request('ordonare') === 'noi')>Cele mai noi</option>
          </select>
          <noscript><button class="btn btn-s">OK</button></noscript>
        </form>
      </div>
      @if($active['brand'] || $active['attr'])
      <p class="fchips"><span class="sr">Filtre active:</span>
        @foreach($active['brand'] as $slug)<span>{{ $filterBrands->firstWhere('slug', $slug)->name ?? $slug }}</span>@endforeach
        @foreach($active['attr'] as $name => $vals)@foreach($vals as $val)<span>{{ $name }}: {{ $filterAttrs[$name]->firstWhere('value_key', $val)->value ?? $val }}</span>@endforeach @endforeach
        <a href="{{ $baseUrl }}{{ isset($search) ? '?q='.urlencode($search) : '' }}">Șterge filtrele</a>
      </p>
      @endif
      @if($products->isEmpty())
        <p class="note">Nu am găsit produse{{ isset($search) && $search !== '' ? ' pentru „'.$search.'”' : '' }}. Încercați codul articolului, o denumire mai scurtă sau o dimensiune (ex. 40x40).</p>
      @else
        <div class="grid">@foreach($products as $p)@include('shop.partials.card', ['p' => $p])@endforeach</div>
        {{ $products->links() }}
      @endif
    </div>
  </div>
</div>
@endsection
