<div style="font-size:14px;display:grid;gap:10px">
  @if($s->assortment)<div><strong>Sortiment convenit:</strong><br>{!! nl2br(e($s->assortment)) !!}</div>@endif
  @foreach($s->events->sortByDesc('id') as $e)
  <div style="border-top:1px solid rgba(120,120,120,.3);padding-top:8px"><strong>{{ \App\Models\Stand::EVENTS[$e->type] ?? $e->type }}</strong> · {{ $e->created_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }} · {{ $e->user?->name }}@if($e->outlet) · {{ $e->outlet->name }}@endif
    @if($e->note)<br>{{ $e->note }}@endif
    @if($e->files->isNotEmpty())<div style="margin-top:6px">@include('admin.field.files', ['files' => $e->files])</div>@endif</div>
  @endforeach
</div>
