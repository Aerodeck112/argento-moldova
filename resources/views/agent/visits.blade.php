@extends('layouts.agent', ['title' => 'Vizitele mele'])
@section('content')
<h1>Vizitele mele</h1>
<div class="card">@if($list->isEmpty())<p class="mut">Nicio vizită înregistrată.</p>@else
<ul class="list">@foreach($list as $v)<li><a class="row" href="{{ u('/agent/vizite/'.$v->id.'/') }}"><span><span class="t">{{ $v->place() }}</span><br><span class="mut sm">{{ $v->visited_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }} · {{ $v->files_count }} poze</span></span><span class="r">@if($v->geo_status !== 'ok')<span class="tag yel">loc declarat</span>@endif</span></a></li>@endforeach</ul>@endif</div>
{{ $list->links('pagination::simple-default') }}
@endsection
