@php
  $card = 'border:1px solid #e5e5e5;border-radius:10px;padding:14px 16px;background:#fff';
  $td = 'padding:6px 8px;border-bottom:1px solid #f0f0f0;font-size:14px';
@endphp
<x-filament-panels::page>
  <div style="padding:12px 16px;border-radius:8px;border:1px solid #d4d4d4;background:#fafafa;font-size:14px;line-height:1.6">
    <strong>Comparație cu {{ $label }}</strong>: {{ $plan['list'] }} coduri în listă. Pe site sunt acum {{ $published }} produse publicate, cu {{ $active }} variante active.
    Codurile care încep cu 373 sunt potrivite cu articolul de pe site care are același cod după primele trei cifre.
    @if($last)<br>Ultima aplicare: {{ \Illuminate\Support\Carbon::parse($last['at'])->timezone('Europe/Chisinau')->format('d.m.Y H:i') }} ({{ $last['source'] }}){{ !empty($last['undone_at']) ? ', anulată ulterior' : '' }}.@endif
  </div>
  <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
    <div style="{{ $card }}"><div style="font-size:12px;color:#666">Găsite pe site</div><div style="font-size:26px;font-weight:700">{{ $plan['exact'] + $plan['md'] }}</div><div style="font-size:13px;color:#555">{{ $plan['exact'] }} cu același cod · {{ $plan['md'] }} prin codul 373</div></div>
    <div style="{{ $card }}"><div style="font-size:12px;color:#666">Variante de scos acum</div><div style="font-size:26px;font-weight:700;color:{{ $toRemove ? '#b91c1c' : '#15803d' }}">{{ $toRemove }}</div><div style="font-size:13px;color:#555">nu sunt în listă</div></div>
    <div style="{{ $card }}"><div style="font-size:12px;color:#666">Produse de arhivat acum</div><div style="font-size:26px;font-weight:700;color:{{ $toArchive ? '#b91c1c' : '#15803d' }}">{{ $toArchive }}</div><div style="font-size:13px;color:#555">nicio variantă în listă · {{ $plan['products_partial'] }} produse rămân cu mai puține variante</div></div>
    <div style="{{ $card }}"><div style="font-size:12px;color:#666">În listă, dar nu pe site</div><div style="font-size:26px;font-weight:700">{{ count($plan['missing']) }}</div><div style="font-size:13px;color:#555">nu pot fi adăugate automat: nu au preț, descriere și fotografii</div></div>
  </div>
  @if($toRemove === 0 && $toArchive === 0)<p style="font-size:14px;color:#15803d;font-weight:600">Site-ul corespunde listei: nu este nimic de scos.</p>@endif

  @if($gone->isNotEmpty())
  <x-filament::section heading="Produse care vor fi arhivate (primele {{ $gone->count() }})" collapsible collapsed>
    <div style="columns:2;font-size:14px;line-height:1.7">@foreach($gone as $n)<div>{{ $n }}</div>@endforeach</div>
  </x-filament::section>
  @endif

  <x-filament::section heading="În stoc, dar fără pagină pe site ({{ count($plan['missing']) }})" description="Aceste coduri din listă nu există pe site. Pentru a le vinde online trebuie adăugate ca produse, cu preț și fotografie." collapsible collapsed>
    <div style="max-height:420px;overflow:auto"><table style="width:100%;border-collapse:collapse">
      @foreach($plan['missing'] as $m)<tr><td style="{{ $td }};font-family:monospace;white-space:nowrap">{{ $m['code'] }}</td><td style="{{ $td }}">{{ $m['name'] }}</td></tr>@endforeach
    </table></div>
  </x-filament::section>
</x-filament-panels::page>
