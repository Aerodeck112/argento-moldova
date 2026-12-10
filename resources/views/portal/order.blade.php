@extends('layouts.shop', ['title' => 'Comanda '.$o->number, 'noindex' => true])
@php use App\Support\Ui; @endphp
@section('content')
<div class="wrap" style="padding-top:20px">
  <h1>Comanda {{ $o->number }}</h1>@include('portal._nav')
  @if($fresh)<p class="note ok">Comanda a fost înregistrată. {{ $o->status === 'awaiting_approval' ? 'Plata la termen se confirmă de Argento; primiți un e-mail după aprobare.' : '' }}</p>@endif
  <p><strong>{{ $o->statusLabel() }}</strong> · {{ $o->outlet?->name }} · {{ $o->delivery_method === 'pickup' ? 'ridicare din depozit' : 'livrare: '.$o->street.', '.$o->locality_name }}
    · {{ ['cod' => 'numerar la livrare', 'bank_transfer' => 'transfer bancar', 'term' => 'plată la '.$o->payment_term_days.' zile'][$o->payment_method] ?? '' }}</p>
  @if($o->shipping_status === 'quote_sent')
    <form method="post" action="{{ u('/portal/comenzi/'.$o->id.'/accept-transport') }}" class="note">@csrf Ofertă de transport: <strong>{{ Ui::money($o->shipping_minor) }}</strong>. Comanda devine fermă după accept. <button class="btn btn-s">Accept costul transportului</button></form>
  @endif
  <div style="overflow-x:auto"><table class="plain"><thead><tr><th>Cod</th><th>Produs</th><th>Cant.</th><th>Preț listă</th><th>Prețul dvs.</th><th>Valoare</th><th>Facturat</th></tr></thead><tbody>
    @foreach($o->items as $i)<tr><td class="mono">{{ $i->sku }}</td><td>{{ $i->name }} <span class="mut">{{ $i->variant_label }}</span>
      @foreach((array) $i->explanation as $e)<br><small class="mut">{{ is_array($e) ? implode(' ', \Illuminate\Support\Arr::flatten($e)) : $e }}</small>@endforeach</td>
      <td>{{ $i->qty }} {{ $i->unit }}</td><td>{{ Ui::money($i->list_unit_minor) }}</td><td>{{ Ui::money($i->unit_minor) }}</td><td>{{ Ui::money($i->line_total_minor) }}</td><td>{{ $i->qty_invoiced }} / {{ $i->qty }}</td></tr>@endforeach
    <tr><td colspan="5" style="text-align:right">Marfă</td><td colspan="2">{{ Ui::money($o->goods_total_minor) }}</td></tr>
    <tr><td colspan="5" style="text-align:right">Transport</td><td colspan="2">{{ $o->shipping_minor === null ? 'ofertă separată' : Ui::money($o->shipping_minor) }}</td></tr>
    <tr><td colspan="5" style="text-align:right"><strong>Total</strong></td><td colspan="2"><strong>{{ $o->total_minor === null ? '—' : Ui::money($o->total_minor) }}</strong></td></tr>
  </tbody></table></div>
  <p class="mut">Prețurile sunt cele acceptate la plasarea comenzii (condiții versiunea {{ $o->terms_version ?? '—' }}).</p>
  @if($o->invoices->count())<h2>Facturi</h2>
    <table class="plain"><thead><tr><th>Număr</th><th>Data</th><th>Scadență</th><th>Valoare</th><th>De plată</th></tr></thead><tbody>
    @foreach($o->invoices as $inv)<tr><td class="mono">{{ $inv->number }}</td><td>{{ $inv->issued_on->format('d.m.Y') }}</td><td>{{ $inv->due_on?->format('d.m.Y') ?? '—' }}</td><td>{{ Ui::money($inv->total_minor) }}</td><td>{{ Ui::money($inv->balance_minor) }}</td></tr>@endforeach
    </tbody></table>@endif
  <h2>Istoric</h2>
  @foreach($o->events as $e)<div>{{ \Illuminate\Support\Carbon::parse($e->created_at)->timezone('Europe/Chisinau')->format('d.m.Y H:i') }} · {{ $e->message }}</div>@endforeach
  <form method="post" action="{{ u('/portal/comenzi/'.$o->id.'/repeta') }}" style="margin-top:14px">@csrf<button class="btn">Repetă comanda</button></form>
</div>
@endsection
