@php
  use App\Support\Ui;
  $vs = $p->variants->where('is_active', true);
  $one = $vs->count() === 1 ? $vs->first() : null;
  $cp = $contractPrices ?? [];
  $min = $cp ? $vs->map(fn ($v) => $cp[$v->id] ?? null)->filter()->min() : $p->min_price_minor;
@endphp
<a class="card" href="{{ $p->url() }}">
  <div class="ph">{{ Ui::img($p->media->first(), $p->name) }}</div>
  <div class="bd">
    @if($p->brand)<span class="tag {{ $p->brand->is_own_range ? 'tag-own' : '' }}">{{ $p->brand->name }}</span>@endif
    <span class="nm">{{ $p->name }}</span>
    <span class="sk mono">{{ $one ? ($one->sku ?: '') : $vs->count().' variante' }}</span>
    <span class="pr">@if($min)@if(!$one && $p->min_price_minor !== $p->max_price_minor)<small>de la</small> @endif{{ Ui::money($min) }} <small>/ {{ $one->unit ?? $vs->first()->unit ?? 'buc' }}{{ $cp ? ' · preț contractual' : '' }}</small>@else<small>Preț la cerere</small>@endif</span>
  </div>
</a>
