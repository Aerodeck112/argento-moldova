@php
  use App\Domain\Support\Money;
  $m = fn (int $v) => Money::format($v);
  $delta = $r['prev']['v'] > 0 ? round(($r['cur']['v'] - $r['prev']['v']) / $r['prev']['v'] * 100) : null;
  $maxD = max(1, (int) $r['districts']->max('v'));
  $ch = ['web' => 'Magazin online', 'agent' => 'Agent', 'portal' => 'Portal B2B', 'b2b' => 'Portal B2B', 'phone' => 'Telefon'];
  $card = 'border:1px solid #e5e5e5;border-radius:10px;padding:14px 16px;background:#fff';
  $th = 'text-align:left;font-size:12px;color:#666;font-weight:600;padding:6px 8px;border-bottom:1px solid #e5e5e5';
  $td = 'padding:7px 8px;border-bottom:1px solid #f0f0f0;font-size:14px;vertical-align:top';
  $num = $td.';text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap';
@endphp
<x-filament-panels::page>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    @foreach([7 => '7 zile', 30 => '30 de zile', 90 => '90 de zile', 365 => '12 luni'] as $d => $l)
      <x-filament::button wire:click="setDays({{ $d }})" :color="$days === $d ? 'primary' : 'gray'" size="sm">{{ $l }}</x-filament::button>
    @endforeach
    <span style="font-size:13px;color:#666">{{ $r['from']->format('d.m.Y') }} – {{ $r['to']->format('d.m.Y') }} · valoarea mărfii, fără transport, fără comenzile anulate</span>
  </div>

  <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(190px,1fr))">
    <div style="{{ $card }}"><div style="font-size:12px;color:#666">Vânzări</div><div style="font-size:26px;font-weight:700">{{ $m($r['cur']['v']) }}</div>
      <div style="font-size:13px;color:#555">@if($delta === null) fără perioadă anterioară de comparat @else {{ $delta >= 0 ? '▲ +' : '▼ ' }}{{ $delta }}% față de perioada anterioară ({{ $m($r['prev']['v']) }}) @endif</div></div>
    <div style="{{ $card }}"><div style="font-size:12px;color:#666">Comenzi</div><div style="font-size:26px;font-weight:700">{{ $r['cur']['n'] }}</div><div style="font-size:13px;color:#555">valoare medie {{ $m($r['avg']) }}</div></div>
    <div style="{{ $card }}"><div style="font-size:12px;color:#666">Firme (B2B)</div><div style="font-size:26px;font-weight:700">{{ $m($r['b2b']['v']) }}</div><div style="font-size:13px;color:#555">{{ $r['b2b']['n'] }} comenzi · persoane fizice: {{ $m($r['retail']['v']) }} ({{ $r['retail']['n'] }})</div></div>
    <div style="{{ $card }}"><div style="font-size:12px;color:#666">De rezolvat acum</div><div style="font-size:26px;font-weight:700">{{ $r['waiting'] + $r['offers']['new'] }}</div>
      <div style="font-size:13px;color:#555">{{ $r['waiting'] }} comenzi în așteptare · <a href="{{ url('/admin/offer-requests') }}" style="text-decoration:underline">{{ $r['offers']['new'] }} cereri de ofertă noi</a></div></div>
  </div>

  <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(340px,1fr))">
    <x-filament::section heading="Vânzări pe raioane">
      @forelse($r['districts'] as $d)
        <div style="display:grid;grid-template-columns:130px 1fr auto;gap:10px;align-items:center;font-size:14px;padding:4px 0">
          <span>{{ $d->d }}</span>
          <span style="background:#f0f0f0;border-radius:4px;height:14px;overflow:hidden"><span style="display:block;height:100%;width:{{ max(2, round($d->v / $maxD * 100)) }}%;background:#f5b800"></span></span>
          <span style="font-variant-numeric:tabular-nums;white-space:nowrap">{{ $m((int) $d->v) }} · {{ $d->n }}</span>
        </div>
      @empty <p style="font-size:14px;color:#666">Nicio comandă în perioadă.</p> @endforelse
    </x-filament::section>

    <x-filament::section heading="Agenți" description="Vânzări = comenzile firmelor din portofoliul agentului, pe orice canal.">
      <table style="width:100%;border-collapse:collapse"><thead><tr><th style="{{ $th }}">Agent</th><th style="{{ $th }};text-align:right">Firme</th><th style="{{ $th }};text-align:right">Vizite</th><th style="{{ $th }};text-align:right">Comenzi luate</th><th style="{{ $th }};text-align:right">Vânzări</th></tr></thead><tbody>
        @forelse($r['agents'] as $a)<tr><td style="{{ $td }}">{{ $a['name'] }}</td><td style="{{ $num }}">{{ $a['companies'] }}</td><td style="{{ $num }}">{{ $a['visits'] }}</td><td style="{{ $num }}">{{ $a['taken'] }}</td><td style="{{ $num }}">{{ $m($a['value']) }} · {{ $a['orders'] }}</td></tr>
        @empty <tr><td style="{{ $td }}" colspan="5">Niciun agent activ.</td></tr> @endforelse
      </tbody></table>
      <p style="font-size:13px;color:#666;margin-top:10px">Pe canale: @forelse($r['channels'] as $c){{ $ch[$c->channel] ?? $c->channel }} {{ $m((int) $c->v) }} ({{ $c->n }}){{ $loop->last ? '' : ' · ' }}@empty — @endforelse</p>
    </x-filament::section>
  </div>

  <x-filament::section heading="Firme care nu au mai comandat de peste {{ $r['lapsedAfter'] }} de zile" description="Firme aprobate, ordonate după cât au cumpărat în total. De sunat sau de vizitat.">
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:560px"><thead><tr><th style="{{ $th }}">Firmă</th><th style="{{ $th }}">Agent</th><th style="{{ $th }}">Telefon</th><th style="{{ $th }};text-align:right">Ultima comandă</th><th style="{{ $th }};text-align:right">Total cumpărat</th></tr></thead><tbody>
      @forelse($r['lapsed']->take(40) as $c)<tr><td style="{{ $td }}"><a href="{{ url('/admin/companies/'.$c['id'].'/edit') }}" style="text-decoration:underline">{{ $c['name'] }}</a></td><td style="{{ $td }}">{{ $c['agent'] ?? '—' }}</td>
        <td style="{{ $td }}">@if($c['phone'])<a href="tel:{{ preg_replace('/[^+0-9]/', '', $c['phone']) }}">{{ $c['phone'] }}</a>@else — @endif</td>
        <td style="{{ $num }}">{{ $c['last'] ? $c['last']->timezone('Europe/Chisinau')->format('d.m.Y').' · acum '.$c['days'].' zile' : 'nicio comandă' }}</td><td style="{{ $num }}">{{ $m($c['value']) }} · {{ $c['orders'] }}</td></tr>
      @empty <tr><td style="{{ $td }}" colspan="5">Toate firmele aprobate au comandat în ultimele {{ $r['lapsedAfter'] }} de zile.</td></tr> @endforelse
    </tbody></table></div>
    @if($r['lapsed']->count() > 40)<p style="font-size:13px;color:#666;margin-top:8px">Afișate primele 40 din {{ $r['lapsed']->count() }}.</p>@endif
  </x-filament::section>

  <x-filament::section heading="Cele mai vândute produse">
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;min-width:480px"><thead><tr><th style="{{ $th }}">Produs</th><th style="{{ $th }}">Cod</th><th style="{{ $th }};text-align:right">Cantitate</th><th style="{{ $th }};text-align:right">Comenzi</th><th style="{{ $th }};text-align:right">Valoare</th></tr></thead><tbody>
      @forelse($r['products'] as $p)<tr><td style="{{ $td }}">{{ $p->name }}</td><td style="{{ $td }};font-family:monospace;font-size:13px">{{ $p->sku }}</td><td style="{{ $num }}">{{ rtrim(rtrim(number_format((float) $p->q, 2, ',', '.'), '0'), ',') }}</td><td style="{{ $num }}">{{ $p->n }}</td><td style="{{ $num }}">{{ $m((int) $p->v) }}</td></tr>
      @empty <tr><td style="{{ $td }}" colspan="5">Nicio comandă în perioadă.</td></tr> @endforelse
    </tbody></table></div>
  </x-filament::section>

  <p style="font-size:13px;color:#666">Marja pe produs nu apare aici: aplicația nu are prețurile de achiziție. Ele pot veni din 1C, după conectarea reală.</p>
</x-filament-panels::page>
