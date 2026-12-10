@extends('layouts.agent', ['title' => 'Scanare de zonă'])
@section('content')
<h1>Scanare de zonă</h1>
<form method="get" class="card">
  <div class="f"><label for="raion">Raion / municipiu</label><select id="raion" name="raion" onchange="this.form.localitate.value='';this.form.submit()"><option value="">alegeți…</option>@foreach($districts as $d)<option @selected($d === $district)>{{ $d }}</option>@endforeach</select></div>
  @if($district !== '')<div class="f"><label for="localitate">Sat / oraș</label><select id="localitate" name="localitate" onchange="this.form.submit()"><option value="">toate</option>@foreach($localities as $l)<option @selected($l === $locality)>{{ $l }}</option>@endforeach</select></div>@else<input type="hidden" name="localitate" value="">@endif
  <noscript><button class="btn s">Arată</button></noscript>
</form>
@if($district !== '')
<a class="btn" href="{{ u('/agent/client-nou/') }}?raion={{ urlencode($district) }}&localitate={{ urlencode($locality) }}" style="margin-bottom:12px">Adaugă magazin în {{ $locality ?: $district }}</a>
<section class="card"><h2>Prospecți ({{ $prospects->count() }})</h2>
  @if($prospects->isEmpty())<p class="mut">Niciun prospect alocat dvs. aici.</p>@else
  <ul class="list">@foreach($prospects as $p)<li><a class="row" href="{{ u('/agent/vizita/') }}?prospect={{ $p->id }}"><span><span class="t">{{ $p->name }}</span><br><span class="mut sm">{{ $p->locality_name }}{{ $p->address ? ', '.$p->address : '' }}@if($p->phone) · {{ $p->phone }}@endif</span>@if($p->next_action)<br><span class="sm">{{ $p->next_action }}@if($p->next_on) ({{ $p->next_on->format('d.m.Y') }})@endif</span>@endif</span>
    <span class="r"><span class="tag">{{ \App\Models\Prospect::STATUSES[$p->status] ?? $p->status }}</span></span></a></li>@endforeach</ul>@endif
</section>
<section class="card"><h2>Clienți existenți ({{ $outlets->count() }})</h2>
  @if($outlets->isEmpty())<p class="mut">Niciun punct al clienților dvs. aici.</p>@else
  <ul class="list">@foreach($outlets as $o)<li><a class="row" href="{{ u('/agent/clienti/'.$o->company_id.'/') }}"><span><span class="t">{{ $o->company?->name }}</span><br><span class="mut sm">{{ $o->name }} · {{ $o->locality_name }}, {{ $o->street }}</span></span><span class="r sm">›</span></a></li>@endforeach</ul>@endif
</section>
<p class="mut sm">Lista arată numai prospecții și clienții alocați dvs. Harta nu este activă: necesită un furnizor de hărți ales de beneficiar.</p>
@endif
@endsection
