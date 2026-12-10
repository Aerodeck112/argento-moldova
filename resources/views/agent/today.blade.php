@extends('layouts.agent', ['title' => 'Astăzi'])
@php use App\Support\Ui; @endphp
@section('content')
<h1>Astăzi <span class="mut sm">{{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('d.m.Y') }}</span></h1>

<section class="card"><h2>Următoarea vizită</h2>
  @if($nextVisit)
    <p><strong>{{ $nextVisit->company?->name ?? $nextVisit->prospect?->name ?? $nextVisit->title }}</strong>
      @if($nextVisit->prospect)<br><span class="mut sm">{{ $nextVisit->prospect->locality_name }}{{ $nextVisit->prospect->address ? ', '.$nextVisit->prospect->address : '' }}</span>@endif
      @if($nextVisit->due_on)<br><span class="tag {{ $nextVisit->due_on->toDateString() < $today ? 'red' : '' }}">{{ $nextVisit->due_on->format('d.m.Y') }}</span>@endif
      @if($nextVisit->details && ! $nextVisit->prospect)<br><span class="sm">{{ $nextVisit->details }}</span>@endif</p>
    <a class="btn" href="{{ u('/agent/vizita/') }}?{{ $nextVisit->company_id ? 'firma='.$nextVisit->company_id : 'prospect='.$nextVisit->prospect_id }}">Înregistrează vizita</a>
  @else
    <p class="mut">Nicio vizită planificată. Vizite înregistrate azi: {{ $visitsToday }}.</p>
    <a class="btn" href="{{ u('/agent/vizita/') }}">Vizită nouă</a>
  @endif
</section>

<section class="card"><h2>Apeluri de scadență ({{ $calls->count() }})</h2>
  @if($calls->isEmpty())<p class="mut">Niciun apel de făcut.</p>@else
  <ul class="list">@foreach($calls as $t)
    <li><a class="row" href="{{ u('/agent/sarcini/'.$t->id.'/') }}"><span><span class="t">{{ $t->company?->name }}</span><br><span class="mut sm">Factura {{ $t->invoice?->number }} · scadentă {{ $t->invoice?->due_on?->format('d.m.Y') }}</span></span>
      <span class="r"><span class="mono">{{ Ui::money($t->invoice?->balance_minor) }}</span>@if($t->result)<br><span class="tag yel">{{ \App\Models\AgentTask::RESULTS[$t->result] ?? $t->result }}</span>@endif</span></a></li>
  @endforeach</ul>@endif
</section>

@if($route->isNotEmpty())
<section class="card"><h2>Traseu propus</h2><p class="mut sm">Vizitele scadente, grupate pe raion și localitate. Ordinea în teren o alegeți dvs.</p>
  @foreach($route as $place => $items)<p class="lbl">{{ $place }} ({{ $items->count() }})</p>
  <ul class="list">@foreach($items as $t)<li><a class="row" href="{{ u('/agent/vizita/') }}?{{ $t->company_id ? 'firma='.$t->company_id : 'prospect='.$t->prospect_id }}"><span class="t">{{ $t->company?->name ?? $t->prospect?->name ?? $t->title }}</span><span class="r mut sm">{{ $t->due_on?->format('d.m') }}</span></a></li>@endforeach</ul>@endforeach
</section>
@endif

@if($visits->count() > 1)
<section class="card"><h2>Vizite planificate ({{ $visits->count() }})</h2>
  <ul class="list">@foreach($visits as $t)<li><a class="row" href="{{ u('/agent/vizita/') }}?{{ $t->company_id ? 'firma='.$t->company_id : 'prospect='.$t->prospect_id }}"><span><span class="t">{{ $t->title }}</span>@if($t->details)<br><span class="mut sm">{{ $t->details }}</span>@endif</span><span class="r"><span class="tag {{ $t->due_on && $t->due_on->toDateString() < $today ? 'red' : '' }}">{{ $t->due_on?->format('d.m.Y') ?? 'fără dată' }}</span></span></a></li>@endforeach</ul>
</section>
@endif

<section class="card"><h2>Sarcini ({{ $other->count() }})</h2>
  @if($other->isEmpty())<p class="mut">Nicio sarcină deschisă.</p>@else
  <ul class="list">@foreach($other as $t)<li><a class="row" href="{{ $t->type === 'car_photo' ? u('/agent/masina/') : u('/agent/sarcini/'.$t->id.'/') }}"><span><span class="t">{{ $t->title }}</span>@if($t->details)<br><span class="mut sm">{{ $t->details }}</span>@endif</span><span class="r">@if($t->due_on)<span class="tag {{ $t->due_on->toDateString() < $today ? 'red' : '' }}">{{ $t->due_on->format('d.m.Y') }}</span>@endif</span></a></li>@endforeach</ul>@endif
</section>

<div class="btn-row"><a class="btn s" href="{{ u('/agent/zona/') }}">Scanare de zonă</a><a class="btn s" href="{{ u('/agent/standuri/') }}">Standuri</a></div>
<div class="btn-row"><a class="btn s" href="{{ u('/agent/masina/') }}">Poze mașină</a><a class="btn s" href="{{ u('/agent/vizite/') }}">Vizitele mele</a></div>
@endsection
