@php use App\Support\Ui; $p = $quote['pricing']; $s = $quote['shipping']; @endphp
<dl>
  <dt>Marfă{{ $p->discountTotalMinor() > 0 ? ' (după reduceri)' : '' }}</dt><dd>{{ Ui::money($p->goodsTotalMinor) }}</dd>
  @if($p->discountTotalMinor() > 0)<dt class="mut">Reduceri aplicate</dt><dd class="mut">−{{ Ui::money($p->discountTotalMinor()) }}</dd>@endif
  <dt>{{ ($method ?? 'delivery') === 'pickup' ? 'Ridicare din depozit' : 'Transport' }}</dt>
  <dd>@if(! $s->isPriced())ofertă separată@elseif($s->feeMinor === 0)gratuit@else{{ Ui::money($s->feeMinor) }}@endif</dd>
  <dt class="tot">Total</dt><dd class="tot">{{ $quote['total_minor'] !== null ? Ui::money($quote['total_minor']) : Ui::money($p->goodsTotalMinor).' + transport' }}</dd>
</dl>
@foreach($s->explanation as $line)<p class="why">{{ $line }}</p>@endforeach
@foreach($p->notes as $line)<p class="why">{{ $line }}</p>@endforeach
@if(! $s->isPriced() && ($method ?? 'delivery') === 'delivery')<p class="note" style="margin-top:8px">Pentru această localitate vă trimitem o ofertă de transport. Comanda devine fermă numai după ce acceptați costul.</p>@endif
