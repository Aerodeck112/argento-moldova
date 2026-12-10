@extends('layouts.shop', ['title' => 'Facturi și scadențe', 'noindex' => true])
@php use App\Support\Ui; @endphp
@section('content')
<div class="wrap" style="padding-top:20px"><h1>Facturi și scadențe</h1>@include('portal._nav')
  <p>Sold de plată: <strong>{{ Ui::money($balance) }}</strong> <span class="mut">· {{ $syncedAt ? 'date din contabilitate la '.\Illuminate\Support\Carbon::parse($syncedAt)->timezone('Europe/Chisinau')->format('d.m.Y H:i') : 'încă nesincronizat cu contabilitatea' }}</span></p>
  @if($invoices->isEmpty())<p class="mut">Nu există facturi.</p>@else
  <div style="overflow-x:auto"><table class="plain"><thead><tr><th>Factură</th><th>Data</th><th>Scadență</th><th>Comandă</th><th>Punct</th><th>Valoare</th><th>Plătit</th><th>De plată</th><th>Stare</th></tr></thead><tbody>
  @foreach($invoices as $inv)@php $late = in_array($inv->status, ['open', 'partial']) && $inv->due_on && $inv->due_on->toDateString() < $today; @endphp
    <tr @if($late) style="background:#fff1f0" @endif><td class="mono">{{ $inv->number }}</td><td>{{ $inv->issued_on->format('d.m.Y') }}</td><td>{{ $inv->due_on?->format('d.m.Y') ?? '—' }}</td>
      <td class="mono">@if($inv->order)<a href="{{ u('/portal/comenzi/'.$inv->order->id.'/') }}">{{ $inv->order->number }}</a>@endif</td><td>{{ $inv->order?->outlet?->name }}</td>
      <td>{{ Ui::money($inv->total_minor) }}</td><td>{{ Ui::money($inv->paid_minor) }}</td><td><strong>{{ Ui::money($inv->balance_minor) }}</strong></td>
      <td>{{ $late ? 'restantă' : (['open' => 'neplătită', 'partial' => 'plătită parțial', 'paid' => 'plătită', 'storno' => 'stornată'][$inv->status] ?? $inv->status) }}</td></tr>@endforeach
  </tbody></table></div>{{ $invoices->links() }}@endif
  <p class="mut">Facturile și scadențele sunt cele din contabilitatea Argento (1C). Pentru neconcordanțe, contactați agentul dvs.</p>
</div>
@endsection
