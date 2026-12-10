@php use App\Support\Ui; @endphp
@if($orders->isEmpty())<p class="mut">Nu există comenzi.</p>@else
<div style="overflow-x:auto"><table class="plain"><thead><tr><th>Număr</th><th>Dată</th><th>Punct</th><th>Stare</th><th>Total</th><th></th></tr></thead><tbody>
@foreach($orders as $o)<tr><td class="mono"><a href="{{ u('/portal/comenzi/'.$o->id.'/') }}">{{ $o->number }}</a></td><td>{{ $o->placed_at?->timezone('Europe/Chisinau')->format('d.m.Y') }}</td><td>{{ $o->outlet?->name }}</td>
  <td>{{ $o->statusLabel() }}</td><td>{{ $o->total_minor === null ? 'după oferta de transport' : Ui::money($o->total_minor) }}</td>
  <td><form method="post" action="{{ u('/portal/comenzi/'.$o->id.'/repeta') }}">@csrf<button class="btn btn-s">Repetă</button></form></td></tr>@endforeach
</tbody></table></div>@endif
