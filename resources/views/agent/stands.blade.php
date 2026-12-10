@extends('layouts.agent', ['title' => 'Standuri'])
@section('content')
<h1>Standuri</h1>
<form method="get" class="f"><label for="cod">Caută după codul de pe stand</label><input type="search" id="cod" name="cod" value="{{ $code }}" autocapitalize="characters" placeholder="ST-00012"></form>
<div class="card">@php $shown = $code !== '' ? $stands->filter(fn ($s) => stripos($s->code, $code) !== false) : $stands; @endphp
  @if($shown->isEmpty())<p class="mut">Niciun stand{{ $code !== '' ? ' cu acest cod la clienții dvs.' : '' }}.</p>@else
  <ul class="list">@foreach($shown as $s)<li><a class="row" href="{{ u('/agent/standuri/'.$s->id.'/') }}"><span><span class="t mono">{{ $s->code }}</span> <span class="sm">{{ $s->model?->name }}</span><br><span class="mut sm">{{ $s->company?->name }} · {{ $s->outlet?->name }}</span></span><span class="r"><span class="tag {{ ['installed' => 'grn', 'proposed' => 'yel', 'rejected' => 'red'][$s->status] ?? '' }}">{{ \App\Models\Stand::STATUSES[$s->status] }}</span></span></a></li>@endforeach</ul>@endif</div>
<details class="card"><summary>Propune un stand</summary>
  <form method="post" action="{{ u('/agent/standuri') }}" style="margin-top:10px">@csrf
    <div class="f"><label for="outlet_pick">Client și punct</label><select id="outlet_pick" required onchange="var p=this.value.split(':');this.form.company_id.value=p[0];this.form.outlet_id.value=p[1]"><option value="">alegeți…</option>@foreach($companies as $c)@foreach($c->outlets as $o)<option value="{{ $c->id }}:{{ $o->id }}">{{ $c->name }} — {{ $o->name }}, {{ $o->locality_name }}</option>@endforeach @endforeach</select>
      <input type="hidden" name="company_id"><input type="hidden" name="outlet_id"></div>
    <div class="f"><label for="stand_model_id">Model</label><select id="stand_model_id" name="stand_model_id"><option value="">de stabilit</option>@foreach($models as $m)<option value="{{ $m->id }}">{{ $m->name }}{{ $m->dimensions ? ' · '.$m->dimensions : '' }}</option>@endforeach</select>@if($models->isEmpty())<small>Catalogul de modele nu este încă completat de administrator.</small>@endif</div>
    <div class="f"><label for="assortment">Sortiment propus</label><textarea id="assortment" name="assortment" maxlength="3000"></textarea></div>
    <div class="f"><label for="note">Observații</label><input type="text" id="note" name="note" maxlength="1000"></div>
    <button class="btn s">Trimite propunerea</button></form>
</details>
@endsection
