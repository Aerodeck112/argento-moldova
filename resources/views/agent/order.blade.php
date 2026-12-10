@extends('layouts.agent', ['title' => 'Comanda '.$o->number])
@php use App\Support\Ui; @endphp
@section('content')
<h1><span class="mono">{{ $o->number }}</span></h1>
<section class="card"><dl class="kv">
  <dt>Client</dt><dd>{{ $o->company?->name }}</dd><dt>Punct</dt><dd>{{ $o->outlet?->name }}</dd>
  <dt>Stare</dt><dd>{{ $o->statusLabel() }}</dd>
  <dt>Contabilitate</dt><dd>{{ $o->accounting_status ? (\App\Models\Order::ACCOUNTING_LABELS[$o->accounting_status] ?? $o->accounting_status) : '—' }}</dd>
  <dt>Total</dt><dd class="mono">{{ Ui::money($o->total_minor) }}</dd>
</dl></section>
<section class="card"><h2>Articole</h2><table class="t"><tbody>@foreach($o->items as $i)<tr><td><span class="mono">{{ $i->sku }}</span><br><span class="sm">{{ $i->name }}</span><br><span class="sm mut">{{ $i->qty }} × {{ Ui::money($i->unit_minor) }}</span></td><td class="n mono">{{ Ui::money($i->line_total_minor) }}</td></tr>@endforeach</tbody></table></section>
<section class="card"><h2>Istoric</h2><ul class="list">@foreach($o->events as $e)<li style="padding:6px 0" class="sm"><strong>{{ $e->created_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</strong> · {{ $e->message }}</li>@endforeach</ul></section>
<a class="btn s" href="{{ u('/agent/clienti/'.$o->company_id.'/') }}">Fișa clientului</a>
@endsection
