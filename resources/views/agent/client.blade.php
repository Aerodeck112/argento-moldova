@extends('layouts.agent', ['title' => $c->name])
@php use App\Support\Ui; @endphp
@section('content')
<h1>{{ $c->name }}</h1>
<p class="mut sm">IDNO <span class="mono">{{ $c->idno }}</span>@if($c->contact_phone) · <a href="tel:{{ preg_replace('/[^+0-9]/', '', $c->contact_phone) }}">{{ $c->contact_phone }}</a>@endif
  @if($c->status !== 'approved') · <span class="tag yel">firma nu este aprobată pentru comenzi</span>@endif</p>
<form class="card" method="post" action="{{ u('/agent/clienti/'.$c->id.'/email') }}">@csrf
  <div class="f" style="margin:0"><label for="contact_email">Adresa de email a clientului</label>
    <div style="display:flex;gap:8px"><input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $c->contact_email) }}" maxlength="190" autocomplete="off" inputmode="email" autocapitalize="none" placeholder="magazin@exemplu.md" style="flex:1;min-width:0"><button class="btn k" style="width:auto;flex:none">Salvează</button></div>
    @error('contact_email')<p class="err sm">{{ $message }}</p>@enderror
    @if($c->contact_email)<p class="mut sm" style="margin:6px 0 0"><a href="mailto:{{ $c->contact_email }}">Scrie un email</a></p>@endif</div>
</form>
<div class="btn-row"><a class="btn" href="{{ u('/agent/vizita/') }}?firma={{ $c->id }}">Vizită</a><a class="btn k" href="{{ u('/agent/comanda/') }}?firma={{ $c->id }}">Comandă</a></div>

<section class="card"><h2>Condiții și expunere</h2>
  <dl class="kv">
    <dt>Termen de plată</dt><dd>{{ $terms ? ($terms->payment_term_days > 0 ? $terms->payment_term_days.' zile' : 'la livrare') : 'fără condiții aprobate' }}</dd>
    <dt>Facturi neachitate</dt><dd class="mono">{{ Ui::money($exposure['invoices_minor']) }}</dd>
    <dt>Comenzi aprobate nefacturate</dt><dd class="mono">{{ Ui::money($exposure['orders_minor']) }}</dd>
    @if($exposure['limit_minor'] !== null)<dt>Plafon</dt><dd class="mono">{{ Ui::money($exposure['limit_minor']) }}</dd>@endif
    <dt>Date contabile la</dt><dd>{{ $exposure['synced_at'] ? \Illuminate\Support\Carbon::parse($exposure['synced_at'])->timezone('Europe/Chisinau')->format('d.m.Y H:i') : 'nesincronizat' }}</dd>
  </dl>
  @if($pendingTerms)<p class="note warn" style="margin-top:10px">Cerere de condiții în așteptare: {{ $pendingTerms->payment_term_days }} zile.</p>@endif
</section>

@if($invoices->isNotEmpty())
<section class="card"><h2>Facturi deschise</h2>
  <table class="t"><thead><tr><th>Factură</th><th>Scadență</th><th class="n">Sold</th></tr></thead><tbody>
  @foreach($invoices as $i)<tr><td class="mono">{{ $i->number }}</td><td>{{ $i->due_on?->format('d.m.Y') ?? '—' }} @if($i->due_on && $i->due_on->toDateString() < $todayStr)<span class="tag red">depășită</span>@endif</td><td class="n mono">{{ Ui::money($i->balance_minor) }}</td></tr>@endforeach
  </tbody></table>
</section>
@endif

<section class="card"><h2>Puncte de vânzare</h2>
  <ul class="list">@foreach($c->outlets as $o)<li><a class="row" href="{{ u('/agent/vizita/') }}?firma={{ $c->id }}&punct={{ $o->id }}"><span><span class="t">{{ $o->name }}</span><br><span class="mut sm">{{ $o->street }}, {{ $o->locality_name }}, {{ $o->district }}</span></span><span class="r sm">Vizită ›</span></a></li>@endforeach</ul>
</section>

<section class="card"><h2>Ultimele vizite</h2>
  @if($visits->isEmpty())<p class="mut">Nicio vizită înregistrată.</p>@else
  <ul class="list">@foreach($visits as $v)<li style="padding:8px 0"><strong>{{ $v->visited_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</strong> <span class="mut sm">· {{ $v->outlet?->name ?? 'fără punct' }} · {{ $v->agent?->name }}</span>@if($v->notes)<br><span class="sm">{{ \Illuminate\Support\Str::limit($v->notes, 160) }}</span>@endif</li>@endforeach</ul>@endif
</section>

<section class="card"><h2>Ultimele comenzi</h2>
  @if($orders->isEmpty())<p class="mut">Nicio comandă.</p>@else
  <ul class="list">@foreach($orders as $o)<li><a class="row" href="{{ u('/agent/comenzi/'.$o->id.'/') }}"><span><span class="t mono">{{ $o->number }}</span><br><span class="mut sm">{{ $o->placed_at?->timezone('Europe/Chisinau')->format('d.m.Y') }} · {{ $o->statusLabel() }}</span></span><span class="r mono">{{ Ui::money($o->total_minor) }}</span></a></li>@endforeach</ul>@endif
</section>

<section class="card"><h2>Standuri</h2>
  @if($stands->isEmpty())<p class="mut">Niciun stand.</p>@else
  <ul class="list">@foreach($stands as $s)<li><a class="row" href="{{ u('/agent/standuri/'.$s->id.'/') }}"><span><span class="t mono">{{ $s->code }}</span> <span class="sm">{{ $s->model?->name }}</span><br><span class="mut sm">{{ $s->outlet?->name }}</span></span><span class="r"><span class="tag">{{ \App\Models\Stand::STATUSES[$s->status] }}</span></span></a></li>@endforeach</ul>@endif
  <p style="margin-top:8px"><a href="{{ u('/agent/standuri/') }}">Propune un stand</a></p>
</section>

<section class="card"><h2>Contracte</h2>
  @if($contracts->isEmpty())<p class="mut">Niciun contract încărcat.</p>@else
  <ul class="list">@foreach($contracts as $k)<li style="padding:8px 0"><strong>{{ $k->number ?: 'fără număr' }}</strong> · v{{ $k->version }} <span class="mut sm">· {{ $k->signed_on?->format('d.m.Y') ?? 'nedatat' }}@if($k->expires_on) → {{ $k->expires_on->format('d.m.Y') }}@endif · {{ $k->files_count }} pag.</span>
    <div class="thumbs" style="margin-top:6px">@foreach($k->files as $f)<a href="{{ u('/fisier-teren/'.$f->id.'/') }}" target="_blank" rel="noopener"><span class="doc">p.{{ $f->page }}</span></a>@endforeach</div></li>@endforeach</ul>@endif
  <details style="margin-top:10px"><summary class="lbl">Încarcă un contract</summary>
    <form method="post" action="{{ u('/agent/clienti/'.$c->id.'/contract') }}" enctype="multipart/form-data">@csrf
      <div class="f"><label for="pages">Pagini (poze sau PDF, în ordine)</label><input type="file" id="pages" name="pages[]" accept="image/*,application/pdf" multiple required><small>Puteți fotografia pe rând mai multe pagini. Fișierele sunt private.</small></div>
      <div class="g2"><div class="f"><label for="number">Număr</label><input type="text" id="number" name="number" maxlength="64"></div>
        <div class="f"><label for="k_outlet">Punct</label><select id="k_outlet" name="outlet_id"><option value="">toată firma</option>@foreach($c->outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div></div>
      <div class="g2"><div class="f"><label for="signed_on">Data semnării</label><input type="date" id="signed_on" name="signed_on"></div><div class="f"><label for="expires_on">Expiră la</label><input type="date" id="expires_on" name="expires_on"></div></div>
      <div class="f"><label for="k_note">Observații</label><input type="text" id="k_note" name="note" maxlength="1000"></div>
      <button class="btn s">Încarcă contractul</button>
    </form></details>
</section>

<details class="card"><summary>Propune condiții comerciale</summary>
  <p class="mut sm" style="margin-top:8px">Cererea ajunge la administrator, care vede condițiile actuale, expunerea și justificarea. Scadența finală vine din contabilitate (1C).</p>
  <form method="post" action="{{ u('/agent/clienti/'.$c->id.'/conditii') }}">@csrf
    <div class="f"><label for="ptd">Termen de plată</label><select id="ptd" name="payment_term_days">@foreach($termDays as $d)<option value="{{ $d }}" @selected((int) old('payment_term_days', 30) === $d)>{{ $d === 0 ? 'la livrare' : $d.' zile' }}{{ $d === 90 ? ' (excepție)' : '' }}</option>@endforeach</select></div>
    <label class="opt"><input type="checkbox" name="term_exception" value="1" @checked(old('term_exception'))><span>Cer explicit excepția de 90 de zile</span></label>
    <div class="f"><label for="just">Justificare</label><textarea id="just" name="justification" required minlength="10" maxlength="2000">{{ old('justification') }}</textarea></div>
    <div class="g2"><div class="f"><label for="tv">Vizita care o justifică</label><select id="tv" name="visit_id"><option value="">—</option>@foreach($visits as $v)<option value="{{ $v->id }}">{{ $v->visited_at->timezone('Europe/Chisinau')->format('d.m.Y') }}</option>@endforeach</select></div>
      <div class="f"><label for="tc">Contract</label><select id="tc" name="contract_id"><option value="">—</option>@foreach($contracts as $k)<option value="{{ $k->id }}">{{ $k->number ?: 'fără număr' }} v{{ $k->version }}</option>@endforeach</select></div></div>
    <button class="btn s" @disabled($pendingTerms)>Trimite cererea</button>
  </form>
</details>
@endsection
