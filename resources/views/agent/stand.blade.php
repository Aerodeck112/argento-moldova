@extends('layouts.agent', ['title' => 'Stand '.$s->code])
@section('content')
<h1>Stand <span class="mono">{{ $s->code }}</span></h1>
<section class="card"><dl class="kv">
  <dt>Stare</dt><dd>{{ \App\Models\Stand::STATUSES[$s->status] }}</dd>
  <dt>Model</dt><dd>{{ $s->model?->name ?? 'de stabilit' }}</dd>
  <dt>Proprietar</dt><dd>{{ $s->owner === 'client' ? 'clientul' : 'Argento' }}</dd>
  <dt>Client</dt><dd>{{ $s->company?->name }}</dd><dt>Punct</dt><dd>{{ $s->outlet?->name }}</dd>
  <dt>Instalat la</dt><dd>{{ $s->installed_on?->format('d.m.Y') ?? '—' }}</dd>
  <dt>Ultima verificare</dt><dd>{{ $s->last_checked_on?->format('d.m.Y') ?? '—' }}</dd>
  @if($s->goods_status)<dt>Marfa</dt><dd>{{ \App\Models\Stand::GOODS[$s->goods_status] }}</dd>@endif
</dl>@if($s->assortment)<p style="margin:10px 0 0"><span class="lbl">Sortiment convenit</span>{!! nl2br(e($s->assortment)) !!}</p>@endif</section>
@if($s->status === 'proposed')<p class="note warn">Propunerea așteaptă aprobarea administratorului.</p>@endif
@if($allowed)
<form method="post" action="{{ u('/agent/standuri/'.$s->id.'/eveniment') }}" enctype="multipart/form-data" class="card">@csrf<h2>Înregistrează</h2>
  <div class="f"><label for="type">Acțiune</label><select id="type" name="type" onchange="document.getElementById('reloc').hidden=this.value!=='relocated'">@foreach($allowed as $a)<option value="{{ $a }}" @selected(old('type') === $a)>{{ \App\Models\Stand::EVENTS[$a] }}</option>@endforeach</select></div>
  <div class="f" id="reloc" @if(old('type') !== 'relocated') hidden @endif><label for="outlet_id">Noul punct</label><select id="outlet_id" name="outlet_id"><option value="">—</option>@foreach($s->company->outlets->where('id', '!=', $s->outlet_id) as $o)<option value="{{ $o->id }}">{{ $o->name }} — {{ $o->locality_name }}</option>@endforeach</select></div>
  <div class="f"><label for="goods_status">Marfa de pe stand</label><select id="goods_status" name="goods_status"><option value="">neschimbat</option>@foreach(\App\Models\Stand::GOODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
  <div class="f"><label for="photos">Fotografii{{ in_array('installed', $allowed, true) ? ' (obligatoriu la instalare)' : '' }}</label><input type="file" id="photos" name="photos[]" accept="image/*" capture="environment" multiple></div>
  <div class="f"><label for="note">Observații (poziții lipsă, stare)</label><textarea id="note" name="note" maxlength="1000">{{ old('note') }}</textarea></div>
  <button class="btn k">Salvează</button>
</form>
@endif
<section class="card"><h2>Istoric</h2><ul class="list">@foreach($s->events->sortByDesc('id') as $e)<li style="padding:8px 0"><strong>{{ \App\Models\Stand::EVENTS[$e->type] ?? $e->type }}</strong> <span class="mut sm">· {{ $e->created_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }} · {{ $e->user?->name }}@if($e->outlet) · {{ $e->outlet->name }}@endif</span>@if($e->note)<br><span class="sm">{{ $e->note }}</span>@endif
  @if($e->files->isNotEmpty())<div class="thumbs" style="margin-top:6px">@foreach($e->files as $f)<a href="{{ u('/fisier-teren/'.$f->id.'/') }}" target="_blank" rel="noopener"><img src="{{ u('/fisier-teren/'.$f->id.'/') }}" alt="Fotografie stand" loading="lazy"></a>@endforeach</div>@endif</li>@endforeach</ul></section>
@if($s->status === 'installed')<a class="btn k" href="{{ u('/agent/comanda/') }}?firma={{ $s->company_id }}&punct={{ $s->outlet_id }}">Comandă de reaprovizionare</a>@endif
@endsection
