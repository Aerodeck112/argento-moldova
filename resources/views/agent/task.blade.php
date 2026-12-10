@extends('layouts.agent', ['title' => $t->title])
@php use App\Support\Ui; $inv = $t->invoice; @endphp
@section('content')
<h1>{{ $t->title }}</h1>
@if($t->status !== 'open')<p class="note ok">Sarcină închisă: {{ \App\Models\AgentTask::RESULTS[$t->result] ?? $t->result }}. {{ $t->result_note }}</p>@endif
@if($t->type === 'due_call')
  @if($stale)<p class="note warn" role="alert"><strong>Atenție: date contabile vechi.</strong> Ultima actualizare din 1C: {{ $sync ? $sync->timezone('Europe/Chisinau')->format('d.m.Y H:i') : 'necunoscută' }}. Verificați soldul înainte de apel.</p>@endif
  <section class="card"><dl class="kv">
    <dt>Factură</dt><dd class="mono">{{ $inv?->number }}</dd>
    <dt>Scadență</dt><dd>{{ $inv?->due_on?->format('d.m.Y') }}</dd>
    <dt>Sold</dt><dd class="mono">{{ Ui::money($inv?->balance_minor) }}</dd>
    @if($inv && $inv->paid_minor > 0)<dt>Achitat parțial</dt><dd class="mono">{{ Ui::money($inv->paid_minor) }}</dd>@endif
    <dt>Actualizat din 1C</dt><dd>{{ $sync ? $sync->timezone('Europe/Chisinau')->format('d.m.Y H:i') : '—' }}</dd>
    <dt>Ultima discuție</dt><dd>@if($lastTalk){{ $lastTalk->initiated_at->timezone('Europe/Chisinau')->format('d.m.Y') }} · {{ \App\Models\AgentTask::RESULTS[$lastTalk->result] ?? '' }}@elseif($lastVisit)vizită {{ $lastVisit->visited_at->timezone('Europe/Chisinau')->format('d.m.Y') }}@else—@endif</dd>
  </dl>@if($lastTalk?->note)<p class="sm" style="margin:8px 0 0">{{ $lastTalk->note }}</p>@endif</section>
  @if($t->status === 'open')
    @if($phone)
    <form method="post" action="{{ u('/agent/sarcini/'.$t->id.'/apel') }}" style="margin-bottom:12px">@csrf<input type="hidden" name="phone" value="{{ $phone }}"><button class="btn">Sună {{ $phone }}</button></form>
    <p class="mut sm">Se înregistrează ora apăsării. Durata și conectarea apelului nu sunt confirmate (fără integrare telefonică).</p>
    @else<p class="note warn">Firma nu are număr de telefon în fișă.</p>@endif
    <form method="post" action="{{ u('/agent/sarcini/'.$t->id.'/rezultat') }}" class="card">@csrf<h2>Rezultatul apelului</h2>
      @if($pendingCall)<p class="sm mut">Apel inițiat la {{ $pendingCall->initiated_at->timezone('Europe/Chisinau')->format('H:i') }}.</p>@endif
      @foreach(['answered' => 'A răspuns', 'no_answer' => 'Fără răspuns', 'promise' => 'Promisiune de plată', 'callback' => 'Revenire'] as $k => $l)<label class="opt"><input type="radio" name="result" value="{{ $k }}" required @checked(old('result') === $k)><span>{{ $l }}</span></label>@endforeach
      <div class="g2"><div class="f"><label for="promise_on">Plătește la</label><input type="date" id="promise_on" name="promise_on" value="{{ old('promise_on') }}"></div><div class="f"><label for="callback_on">Revin la</label><input type="date" id="callback_on" name="callback_on" value="{{ old('callback_on') }}"></div></div>
      <div class="f"><label for="note">Notă</label><textarea id="note" name="note" maxlength="1000">{{ old('note') }}</textarea></div>
      <button class="btn k">Salvează rezultatul</button>
    </form>
  @endif
  @if($t->calls->isNotEmpty())<section class="card"><h2>Apeluri</h2><ul class="list">@foreach($t->calls->sortByDesc('id') as $c)<li style="padding:6px 0" class="sm"><strong>{{ $c->initiated_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</strong> · {{ $c->result ? (\App\Models\AgentTask::RESULTS[$c->result] ?? $c->result) : 'inițiat, fără rezultat' }}@if($c->promise_on) · plată la {{ $c->promise_on->format('d.m.Y') }}@endif @if($c->note)<br>{{ $c->note }}@endif</li>@endforeach</ul></section>@endif
  @if($company)<a class="btn s" href="{{ u('/agent/clienti/'.$company->id.'/') }}">Fișa clientului</a>@endif
@else
  <section class="card">@if($t->details)<p>{{ $t->details }}</p>@endif<dl class="kv">@if($t->due_on)<dt>Termen</dt><dd>{{ $t->due_on->format('d.m.Y') }}</dd>@endif @if($t->company)<dt>Client</dt><dd>{{ $t->company->name }}</dd>@endif @if($t->prospect)<dt>Prospect</dt><dd>{{ $t->prospect->name }}</dd>@endif</dl></section>
  @if($t->type === 'visit')<a class="btn" href="{{ u('/agent/vizita/') }}?{{ $t->company_id ? 'firma='.$t->company_id : 'prospect='.$t->prospect_id }}" style="margin-bottom:12px">Înregistrează vizita</a>@endif
  @if($t->status === 'open')<form method="post" action="{{ u('/agent/sarcini/'.$t->id.'/rezultat') }}" class="card">@csrf<input type="hidden" name="result" value="done"><div class="f"><label for="note">Notă</label><textarea id="note" name="note" maxlength="1000"></textarea></div><button class="btn k">Marchează ca făcută</button></form>@endif
@endif
@endsection
