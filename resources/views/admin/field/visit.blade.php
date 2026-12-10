<div style="font-size:14px;display:grid;gap:8px">
  <div><strong>{{ $v->visited_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</strong> · {{ $v->agent?->name }} · primit pe server {{ $v->received_at?->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</div>
  <div>@if($v->geo_status === 'ok')Coordonate: {{ number_format($v->lat, 6, '.', '') }}, {{ number_format($v->lng, 6, '.', '') }} (precizie ±{{ $v->accuracy_m ?? '?' }} m)@else Locație declarată: {{ $v->declared_location }} — motiv: {{ ['denied' => 'acces la locație refuzat', 'weak' => 'semnal GPS slab', 'unsupported' => 'telefon fără locație', 'other' => 'alt motiv'][$v->geo_reason] ?? '—' }}@endif</div>
  @foreach(['notes' => 'Discuția', 'interests' => 'Produse de interes', 'objections' => 'Obiecții', 'contact' => 'Contact'] as $k => $l)@if($v->$k)<div><strong>{{ $l }}:</strong> {!! nl2br(e($v->$k)) !!}</div>@endif @endforeach
  @if($v->payment_promise_on)<div><strong>Promisiune de plată:</strong> {{ $v->payment_promise_on->format('d.m.Y') }}@if($v->payment_promise_minor) · {{ \App\Support\Ui::money($v->payment_promise_minor) }}@endif</div>@endif
  @if($v->return_on)<div><strong>Revenire:</strong> {{ $v->return_on->format('d.m.Y') }}</div>@endif
  @include('admin.field.files', ['files' => $v->files])
</div>
