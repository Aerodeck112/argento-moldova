@extends('layouts.shop', ['title' => 'Comanda '.$order->number, 'noindex' => true])
@php use App\Support\Ui; @endphp
@section('content')
<div class="wrap" style="padding-top:20px">
  @if($fresh)<p class="note ok" role="status"><strong>Mulțumim! Comanda {{ $order->number }} a fost înregistrată.</strong> {{ $order->customer_email ? 'Am trimis confirmarea pe email.' : '' }}</p>@endif
  <h1>Comanda <span class="mono">{{ $order->number }}</span></h1>
  <p>Stare: <span class="tag tag-own">{{ $order->statusLabel() }}</span> · plasată la {{ $order->placed_at?->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</p>

  @if($order->shipping_status === 'quote_required')
    <p class="note">Pregătim oferta de transport pentru {{ $order->locality_name }}. Vă contactăm, iar comanda devine fermă după ce acceptați costul.</p>
  @elseif($order->shipping_status === 'quote_sent')
    <div class="note"><p><strong>Ofertă de transport: {{ Ui::money($order->shipping_minor) }}.</strong> Total comandă: {{ Ui::money($order->total_minor) }}.</p>
      <form method="post" action="{{ u('/comanda/'.$order->public_token.'/accept-transport') }}">@csrf<button class="btn btn-y">Accept costul transportului</button></form></div>
  @endif

  <div class="cols">
    <div>
      <table class="lines"><thead><tr><th>Cod</th><th>Articol</th><th class="r">Cantitate</th><th class="r">Preț</th><th class="r">Valoare</th></tr></thead><tbody>
      @foreach($order->items as $i)<tr><td class="mono">{{ $i->sku }}</td><td>{{ $i->name }}{{ $i->variant_label ? ' — '.$i->variant_label : '' }}</td><td class="r">{{ $i->qty }} {{ $i->unit }}</td><td class="r">{{ Ui::money($i->unit_minor) }}</td><td class="r">{{ Ui::money($i->line_total_minor) }}</td></tr>@endforeach
      </tbody></table>
      <h2 style="margin-top:22px">Istoric</h2>
      <ol class="steps">@foreach($order->events as $e)<li>{{ $e->message ?: (\App\Models\Order::STATUS_LABELS[$e->to] ?? $e->to) }}<time>{{ $e->created_at?->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</time></li>@endforeach</ol>
    </div>
    <aside class="sum">
      <dl>
        <dt>Marfă</dt><dd>{{ Ui::money($order->goods_total_minor) }}</dd>
        <dt>{{ $order->delivery_method === 'pickup' ? 'Ridicare din depozit' : 'Transport' }}</dt><dd>{{ $order->shipping_minor === null ? 'ofertă separată' : ($order->shipping_minor === 0 ? 'gratuit' : Ui::money($order->shipping_minor)) }}</dd>
        <dt class="tot">Total</dt><dd class="tot">{{ $order->total_minor !== null ? Ui::money($order->total_minor) : '—' }}</dd>
      </dl>
      @foreach(($order->shipping_breakdown['explanation'] ?? []) as $line)<p class="why">{{ $line }}</p>@endforeach
      <p class="why">Regula de transport: versiunea {{ $order->shipping_rule_version }}.</p>
      <hr>
      @if($order->delivery_method === 'pickup')<p><strong>Ridicare:</strong> {{ $company['address'] ?? '' }}</p>
      @else<p><strong>Livrare:</strong> {{ $order->street }}, {{ $order->locality_name }}, {{ $order->district }}</p>@endif
      @if($order->payment_method === 'cod')<p><strong>Plată:</strong> numerar la {{ $order->delivery_method === 'pickup' ? 'ridicare' : 'livrare' }}.</p>
      @elseif($order->payment_method === 'term')<p><strong>Plată la termen:</strong> {{ $order->payment_term_days }} zile. Scadența finală este cea din factura emisă.</p>
      @else {!! $bankBlock !!} @endif
    </aside>
  </div>
</div>
@endsection
