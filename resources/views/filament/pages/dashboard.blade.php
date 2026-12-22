@php
  use App\Domain\Support\Money;
  use App\Models\Order;
  $m = fn (int $v) => Money::format($v);
  $card = 'border:1px solid #e5e5e5;border-radius:10px;padding:14px 16px;background:#fff';
  $th = 'text-align:left;font-size:12px;color:#666;font-weight:600;padding:6px 8px;border-bottom:1px solid #e5e5e5';
  $td = 'padding:8px;border-bottom:1px solid #f0f0f0;font-size:14px;vertical-align:top';
  $open = array_filter($todo, fn ($t) => $t['n'] > 0);
@endphp
<x-filament-panels::page>
  <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));align-items:start">
    <x-filament::section :heading="$todoTotal ? 'De rezolvat acum: '.$todoTotal : 'De rezolvat acum'">
      @forelse($open as $t)
        <a href="{{ $t['url'] }}" style="display:flex;justify-content:space-between;gap:12px;align-items:center;padding:9px 0;border-bottom:1px solid #f0f0f0;font-size:15px">
          <span>{{ $t['label'] }}</span>
          <span style="min-width:34px;text-align:center;font-weight:700;background:#f5b800;color:#111;border-radius:999px;padding:2px 10px;font-variant-numeric:tabular-nums">{{ $t['n'] }}</span>
        </a>
      @empty
        <p style="font-size:15px;color:#555;margin:0">Nimic în așteptare. Comenzile, cererile de ofertă și cele de parteneriat sunt la zi.</p>
      @endforelse
    </x-filament::section>

    <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
      @foreach(['Vânzări azi' => $today, 'Ultimele 7 zile' => $week, 'Ultimele 30 de zile' => $month] as $label => $s)
        <div style="{{ $card }}"><div style="font-size:12px;color:#666">{{ $label }}</div>
          <div style="font-size:22px;font-weight:700;font-variant-numeric:tabular-nums">{{ $m($s['v']) }}</div>
          <div style="font-size:13px;color:#555">{{ $s['n'] }} {{ $s['n'] === 1 ? 'comandă' : 'comenzi' }}</div></div>
      @endforeach
      <a href="{{ url('/admin/products') }}" style="{{ $card }}"><div style="font-size:12px;color:#666">Produse pe site</div><div style="font-size:22px;font-weight:700">{{ $products }}</div><div style="font-size:13px;color:#555">publicate</div></a>
      <a href="{{ url('/admin/companies') }}" style="{{ $card }}"><div style="font-size:12px;color:#666">Firme partenere</div><div style="font-size:22px;font-weight:700">{{ $companies }}</div><div style="font-size:13px;color:#555">aprobate</div></a>
      <a href="{{ url('/admin/sales-board') }}" style="{{ $card }};display:flex;align-items:center;font-weight:600;text-decoration:underline">Tabloul de vânzări complet →</a>
    </div>
  </div>

  <x-filament::section heading="Ultimele comenzi" description="Valoarea mărfii, fără transport.">
    @if($recent->isEmpty())
      <p style="font-size:15px;color:#555;margin:0">Încă nu există comenzi. Prima comandă plasată pe site apare aici.</p>
    @else
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr><th style="{{ $th }}">Comandă</th><th style="{{ $th }}">Data</th><th style="{{ $th }}">Client</th><th style="{{ $th }}">Stare</th><th style="{{ $th }};text-align:right">Valoare</th></tr></thead>
      <tbody>
      @foreach($recent as $o)
        <tr>
          <td style="{{ $td }}"><a href="{{ url('/admin/orders/'.$o->id.'/edit') }}" style="text-decoration:underline;font-weight:600">{{ $o->number }}</a></td>
          <td style="{{ $td }};white-space:nowrap">{{ ($o->placed_at ?? $o->created_at)->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</td>
          <td style="{{ $td }}">{{ $o->company?->name ?? $o->customer_name }}@if($o->locality_name)<span style="color:#666"> · {{ $o->locality_name }}</span>@endif</td>
          <td style="{{ $td }}">{{ Order::STATUS_LABELS[$o->status] ?? $o->status }}</td>
          <td style="{{ $td }};text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums">{{ $m((int) $o->goods_total_minor) }}</td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    <p style="margin:10px 0 0"><a href="{{ url('/admin/orders') }}" style="text-decoration:underline;font-size:14px">Toate comenzile</a></p>
    @endif
  </x-filament::section>

  @if($admin)
  <x-filament::section heading="Starea sistemului">
    <div style="display:grid;gap:10px 24px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));font-size:14px">
      <div><span style="color:#666">Versiune</span><br><strong>{{ $version }}</strong></div>
      <div><span style="color:#666">Mod</span><br><strong>{{ $staging ? 'De probă: site neindexat, emailurile nu pleacă' : 'Live' }}</strong></div>
      <div><span style="color:#666">Sarcini programate (cron)</span><br>
        @if(! $cronAt)<strong style="color:#b42318">Nu au rulat niciodată</strong>
        @else<strong @if($cronLate) style="color:#b42318" @endif>Ultima rulare {{ $cronAt->format('d.m.Y H:i') }}</strong>@if($cronLate) · întârziate @endif @if($cronErrors) · {{ $cronErrors }} erori @endif
        @endif</div>
    </div>
    <p style="margin:12px 0 0"><a href="{{ url('/admin/system') }}" style="text-decoration:underline;font-size:14px">Actualizări, copii de siguranță și cron</a></p>
  </x-filament::section>
  @endif
</x-filament-panels::page>
