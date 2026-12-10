@extends('layouts.agent', ['title' => 'Mașina de firmă'])
@php $thumbs = function ($r) { return $r->files; }; @endphp
@section('content')
<h1>Mașina de firmă</h1>
@if(! $user->car_plate)<p class="note warn">Nu aveți o mașină de firmă înregistrată. Administratorul o poate adăuga în fișa dvs.</p>@else
<section class="card"><h2>Săptămâna {{ $week }} · <span class="mono">{{ $current->car_plate }}</span></h2>
  <p><span class="tag {{ ['approved' => 'grn', 'rejected' => 'red', 'missing' => 'yel'][$current->status] ?? '' }}">{{ \App\Models\CarReport::STATUSES[$current->status] }}</span>@if($current->is_late) <span class="tag red">întârziat</span>@endif</p>
  @if($current->status === 'rejected')<p class="note err">Refuzat: {{ $current->reject_reason }}. Trimiteți poze noi.</p>@endif
  <div class="thumbs">@foreach($current->files as $f)<a href="{{ u('/fisier-teren/'.$f->id.'/') }}" target="_blank" rel="noopener"><img src="{{ u('/fisier-teren/'.$f->id.'/') }}" alt="Poză mașină {{ $f->page }}" loading="lazy"></a>@endforeach</div>
  @if($current->status !== 'approved')
  <form method="post" action="{{ u('/agent/masina') }}" enctype="multipart/form-data" style="margin-top:10px">@csrf<input type="hidden" name="week" value="{{ $week }}">
    <div class="f"><label for="photos">Poze (exterior, interior, bord cu kilometraj)</label><input type="file" id="photos" name="photos[]" accept="image/*" capture="environment" multiple required><small>Termen: luni, ora 09:00. Vineri la 17:00 primiți o notificare dacă lipsesc.</small></div>
    <button class="btn">Trimite pozele</button></form>@endif
</section>
@if($history->isNotEmpty())<section class="card"><h2>Săptămâni anterioare</h2><ul class="list">@foreach($history as $r)<li style="padding:8px 0"><strong>{{ $r->week }}</strong> <span class="tag {{ ['approved' => 'grn', 'rejected' => 'red', 'missing' => 'yel'][$r->status] ?? '' }}">{{ \App\Models\CarReport::STATUSES[$r->status] }}</span>@if($r->is_late) <span class="tag red">întârziat</span>@endif
  @if($r->status === 'rejected')<br><span class="sm">Refuzat: {{ $r->reject_reason }}</span>@endif
  @if(in_array($r->status, ['missing', 'rejected'], true))<form method="post" action="{{ u('/agent/masina') }}" enctype="multipart/form-data" style="margin-top:6px">@csrf<input type="hidden" name="week" value="{{ $r->week }}"><input type="file" name="photos[]" accept="image/*" multiple required aria-label="Poze pentru {{ $r->week }}"><button class="btn s">Trimite pentru {{ $r->week }}</button></form>@endif</li>@endforeach</ul></section>@endif
@endif
@endsection
