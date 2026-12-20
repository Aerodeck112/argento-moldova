@php
  use App\Support\Ui; use App\Domain\Support\Money;
  $single = $variants->count() === 1 ? $variants->first() : null;
  $main = $product->media->first();
  $priced = $variants->whereNotNull('price_minor');
  $desc = $product->seo_description ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $product->description))), 150);
  $unitName = fn ($u) => ['buc' => 'bucată', 'set' => 'set', 'm' => 'metru', 'kg' => 'kilogram', 'rola' => 'rolă', 'cutie' => 'cutie'][$u] ?? $u;
  $price = fn ($v) => $contractPrices[$v->id] ?? $v->price_minor;
@endphp
@extends('layouts.shop', [
  'title' => $product->seo_title ?: $product->name.($single && $single->sku ? ' – '.$single->sku : ''),
  'description' => $desc, 'canonical' => $product->url(), 'ogType' => 'product', 'ogImage' => $main?->url(),
])
@section('content')
<div class="wrap">
  <div class="pdp">
    <div class="gal">
      <div class="main">{{ Ui::img($main, $product->name, 'full', false) }}</div>
      @if($product->media->count() > 1)
      <div class="thumbs">@foreach($product->media as $m)<a href="{{ $m->url() }}" aria-label="Imaginea {{ $loop->iteration }}">{{ Ui::img($m, $product->name.' – imaginea '.$loop->iteration) }}</a>@endforeach</div>
      @endif
    </div>
    <div>
      @if($product->brand)<a class="tag {{ $product->brand->is_own_range ? 'tag-own' : '' }}" href="{{ u('/brand/'.$product->brand->slug) }}/">{{ $product->brand->name }}{{ $product->brand->is_own_range ? ' · gamă proprie' : '' }}</a>@endif
      <h1>{{ $product->name }}</h1>
      @if($product->origin_confirmed && $product->origin_country)<p class="mut">Țara de origine: {{ ['RO' => 'România', 'MD' => 'Republica Moldova'][$product->origin_country] ?? $product->origin_country }}</p>@endif

      @if($single)
        @php $v = $single; @endphp
        <form class="buy" method="post" action="{{ u('/cos/adauga') }}" id="sku-{{ $v->sku }}">
          @csrf
          <p class="mono" style="margin:0 0 6px">Cod articol: <strong>{{ $v->sku ?: 'necompletat' }}</strong>@if($v->label) · {{ $v->label }}@endif</p>
          @if($v->isSellable())
            <p class="price">{{ Ui::money($price($v)) }} <small>/ {{ $unitName($v->unit) }}</small>
              @if($isB2b && $price($v) !== $v->price_minor) <s>{{ Ui::money($v->price_minor) }}</s> <small>preț contractual</small>@endif</p>
            <div class="unitbox"><dl>
              <dt>Se comandă la</dt><dd>{{ $unitName($v->unit) }}</dd>
              @if($v->pack_qty)<dt>Conținut ambalaj</dt><dd>{{ $v->pack_qty }} {{ $v->unit }}</dd>@endif
              @if($v->packaging)<dt>Mod de ambalare</dt><dd>{{ $v->packaging }}</dd>@endif
              <dt>Comandă minimă</dt><dd>{{ $v->min_qty }} {{ $v->unit }}{{ $v->qty_step > 1 ? ', în multipli de '.$v->qty_step : '' }}</dd>
            </dl></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
              <div class="qty"><button type="button" data-step="-1" aria-label="Scade cantitatea">−</button><label class="sr" for="q{{ $v->id }}">Cantitate</label><input id="q{{ $v->id }}" type="number" name="items[{{ $v->id }}]" value="{{ $v->min_qty }}" min="{{ $v->min_qty }}" step="{{ $v->qty_step }}" inputmode="numeric"><button type="button" data-step="1" aria-label="Crește cantitatea">+</button></div>
              <button class="btn btn-y" type="submit" style="flex:1">Adaugă în coș</button>
            </div>
          @else
            <p class="note">Acest articol nu poate fi comandat online momentan{{ $v->price_minor ? '' : ' (preț necompletat)' }}. Sunați-ne pentru disponibilitate.</p>
          @endif
        </form>
      @else
        <form method="post" action="{{ u('/cos/adauga') }}" data-variants>
          @csrf
          <p class="mut" style="margin:8px 0">{{ $variants->count() }} variante. Introduceți cantitatea la fiecare variantă dorită.</p>
          <table class="vars">
            <thead><tr><th>Variantă</th><th>Cod articol</th><th>Ambalare / minim</th><th>Preț / {{ $unitName($variants->first()->unit) }}</th><th>Cantitate</th></tr></thead>
            <tbody>
            @foreach($variants as $v)
              <tr id="sku-{{ $v->sku }}">
                <td class="c-dim dim mono">{{ $v->label ?: $v->sku }}</td>
                <td class="c-sku mono">{{ $v->sku }}</td>
                <td class="c-pack">@if($v->pack_qty)ambalaj {{ $v->pack_qty }} {{ $v->unit }} · @endif minim {{ $v->min_qty }} {{ $v->unit }}{{ $v->qty_step > 1 ? ', multiplu de '.$v->qty_step : '' }}</td>
                <td class="c-price p">@if($v->isSellable()){{ Ui::money($price($v)) }}@else<span class="mut">la cerere</span>@endif</td>
                <td class="c-qty">@if($v->isSellable())<label class="sr" for="q{{ $v->id }}">Cantitate {{ $v->sku }}</label><input id="q{{ $v->id }}" type="number" name="items[{{ $v->id }}]" min="0" step="{{ $v->qty_step }}" data-min="{{ $v->min_qty }}" data-price="{{ $price($v) }}" placeholder="0" inputmode="numeric">@endif</td>
              </tr>
            @endforeach
            </tbody>
          </table>
          <div class="sticky-buy"><span class="mut" data-selected>Introduceți cantitatea la variantele dorite</span><button class="btn btn-y" type="submit">Adaugă în coș</button></div>
        </form>
      @endif

      <p><a class="of-link" href="{{ u('/solicita-oferta/') }}?produs={{ $product->slug }}" data-offer-open>Cantitate mare sau comandă pentru firmă? Solicită o ofertă</a></p>
      <p class="mut" style="font-size:.9rem">Livrare {{ Money::format(collect($ship->zones)->min('fee_minor') ?? 0) }} în Chișinău, gratuit peste {{ Money::format($ship->freeThresholdMinor) }} în zonele deservite, sau ridicare din depozit. <a href="{{ u('/plata-si-livrare/') }}">Detalii livrare și plată</a></p>
    </div>
  </div>

  @if($product->description)
  <section><h2>Descriere</h2><div class="desc prose">{!! Ui::localMedia($product->description) !!}</div></section>
  @endif

  @foreach(($product->spec_table ?? []) as $table)
  <section><h2>Date tehnice</h2>
    <table class="spec"><thead><tr>@foreach($table['header'] as $i => $h)@if(\App\Domain\Import\SpecTableParser::role($h) !== 'ignore')<th>{{ $h }}</th>@endif @endforeach</tr></thead>
    <tbody>@foreach($table['rows'] as $row)<tr>@foreach($table['header'] as $i => $h)@if(\App\Domain\Import\SpecTableParser::role($h) !== 'ignore')<td class="mono">{{ $row[$i] ?? '' }}</td>@endif @endforeach</tr>@endforeach</tbody></table>
  </section>
  @endforeach

  @if($related->isNotEmpty())
  <section><h2>Din aceeași categorie</h2><div class="grid">@foreach($related as $p)@include('shop.partials.card', ['p' => $p, 'contractPrices' => []])@endforeach</div></section>
  @endif
</div>
@php
  // Datele structurate folosesc exact prețurile publice afișate în pagină (nu cele contractuale).
  $ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'url' => $product->url(), 'description' => $desc];
  if ($main?->url()) { $ld['image'] = $product->media->map->url()->filter()->values()->all(); }
  if ($product->brand) { $ld['brand'] = ['@type' => 'Brand', 'name' => $product->brand->name]; }
  if ($single && $single->sku) { $ld['sku'] = $single->sku; }
  $avail = fn ($v) => 'https://schema.org/'.($v->stock_status === 'out_of_stock' ? 'OutOfStock' : 'InStock');
  if ($single && $single->price_minor) {
      $ld['offers'] = ['@type' => 'Offer', 'price' => Money::decimal($single->price_minor), 'priceCurrency' => 'MDL', 'availability' => $avail($single), 'url' => $product->url()];
  } elseif (! $single && $priced->isNotEmpty()) {
      $ld['offers'] = ['@type' => 'AggregateOffer', 'lowPrice' => Money::decimal($priced->min('price_minor')), 'highPrice' => Money::decimal($priced->max('price_minor')), 'offerCount' => $priced->count(), 'priceCurrency' => 'MDL', 'availability' => 'https://schema.org/InStock'];
  }
@endphp
@if(isset($ld['offers']))@push('head'){{ Ui::jsonLd($ld) }}@endpush @endif
@endsection
