@extends('layouts.agent', ['title' => 'Vizită'])
@php use App\Support\Ui; @endphp
@section('content')
<h1>{{ $v->place() }}</h1>
<section class="card"><dl class="kv">
  <dt>Ora vizitei</dt><dd>{{ $v->visited_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</dd>
  <dt>Loc</dt><dd>@if($v->geo_status === 'ok')<span class="mono">{{ number_format($v->lat, 5, '.', '') }}, {{ number_format($v->lng, 5, '.', '') }}</span> (±{{ $v->accuracy_m ?? '?' }} m)@else declarat: {{ $v->declared_location }} <span class="tag yel">{{ ['denied' => 'GPS refuzat', 'weak' => 'semnal slab', 'unsupported' => 'fără GPS', 'other' => 'alt motiv'][$v->geo_reason] ?? '' }}</span>@endif</dd>
  @if($v->contact)<dt>Contact</dt><dd>{{ $v->contact }}</dd>@endif
  @if($v->payment_promise_on)<dt>Promisiune de plată</dt><dd>{{ $v->payment_promise_on->format('d.m.Y') }}@if($v->payment_promise_minor) · <span class="mono">{{ Ui::money($v->payment_promise_minor) }}</span>@endif</dd>@endif
  @if($v->return_on)<dt>Revenire</dt><dd>{{ $v->return_on->format('d.m.Y') }}</dd>@endif
</dl>
@foreach(['notes' => 'Discuția', 'interests' => 'Produse de interes', 'objections' => 'Obiecții'] as $k => $l)@if($v->$k)<p style="margin:10px 0 0"><span class="lbl">{{ $l }}</span>{!! nl2br(e($v->$k)) !!}</p>@endif @endforeach
</section>
<section class="card"><h2>Poze ({{ $v->files->count() }})</h2>
  <div class="thumbs">@foreach($v->files as $f)<a href="{{ u('/fisier-teren/'.$f->id.'/') }}" target="_blank" rel="noopener">@if(str_starts_with($f->mime, 'image/') && ! str_contains($f->mime, 'hei'))<img src="{{ u('/fisier-teren/'.$f->id.'/') }}" alt="Poză {{ $f->page }}" loading="lazy">@else<span class="doc">{{ strtoupper(pathinfo($f->path, PATHINFO_EXTENSION)) }}</span>@endif</a>@endforeach</div>
  <form method="post" action="{{ u('/agent/vizite/'.$v->id.'/poze') }}" enctype="multipart/form-data" style="margin-top:10px">@csrf
    <div class="f"><label for="photos">Adaugă poze</label><input type="file" id="photos" name="photos[]" accept="image/*" capture="environment" multiple required></div><button class="btn s">Trimite pozele</button></form>
</section>
<div class="btn-row">@if($v->company_id)<a class="btn k" href="{{ u('/agent/comanda/') }}?firma={{ $v->company_id }}&punct={{ $v->outlet_id }}">Comandă</a><a class="btn s" href="{{ u('/agent/clienti/'.$v->company_id.'/') }}">Fișa clientului</a>@else<a class="btn s" href="{{ u('/agent/') }}">Astăzi</a><a class="btn s" href="{{ u('/agent/vizite/') }}">Vizitele mele</a>@endif</div>
@endsection
