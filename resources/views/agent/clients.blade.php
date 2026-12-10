@extends('layouts.agent', ['title' => 'Clienți'])
@section('content')
<h1>Clienții mei</h1>
<form method="get" class="f"><label for="q">Caută după nume sau IDNO</label><input type="search" id="q" name="q" value="{{ $q }}" enterkeyhint="search"></form>
<div class="card">@if($list->isEmpty())<p class="mut">Nicio firmă alocată{{ $q !== '' ? ' pentru această căutare' : '' }}.</p>@else
<ul class="list">@foreach($list as $c)<li><a class="row" href="{{ u('/agent/clienti/'.$c->id.'/') }}"><span><span class="t">{{ $c->name }}</span><br><span class="mut sm mono">{{ $c->idno }}</span> <span class="mut sm">· {{ $c->outlets_count }} {{ $c->outlets_count === 1 ? 'punct' : 'puncte' }}</span></span>
  <span class="r">@if($c->status !== 'approved')<span class="tag yel">{{ ['pending' => 'în aprobare', 'rejected' => 'respinsă', 'suspended' => 'suspendată'][$c->status] ?? $c->status }}</span>@endif</span></a></li>@endforeach</ul>@endif</div>
{{ $list->links('pagination::simple-default') }}
@endsection
