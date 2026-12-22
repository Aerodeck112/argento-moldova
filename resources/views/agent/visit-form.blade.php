@extends('layouts.agent', ['title' => 'Vizită'])
@section('content')
<h1>Vizită</h1>
<form method="post" action="{{ u('/agent/vizita') }}" enctype="multipart/form-data" data-offline="Vizită{{ $company ? ' '.$company->name : ($prospect ? ' '.$prospect->name : '') }}">@csrf
  <input type="hidden" name="client_uuid" value="{{ old('client_uuid', (string) \Illuminate\Support\Str::uuid()) }}">
  <input type="hidden" name="visited_at" value="{{ old('visited_at') }}"><input type="hidden" name="lat" value="{{ old('lat') }}"><input type="hidden" name="lng" value="{{ old('lng') }}"><input type="hidden" name="accuracy_m" value="{{ old('accuracy_m') }}">

  @if($company)
    <input type="hidden" name="company_id" value="{{ $company->id }}">
    <p class="card"><strong>{{ $company->name }}</strong><br><span class="mut sm">client</span></p>
    <div class="f"><label for="outlet_id">Punct vizitat</label><select id="outlet_id" name="outlet_id">@foreach($company->outlets as $o)<option value="{{ $o->id }}" @selected((int) old('outlet_id', $outletId) === $o->id)>{{ $o->name }} — {{ $o->locality_name }}</option>@endforeach</select></div>
  @elseif($prospect)
    <input type="hidden" name="prospect_id" value="{{ $prospect->id }}">
    <p class="card"><strong>{{ $prospect->name }}</strong><br><span class="mut sm">prospect · {{ $prospect->locality_name }}{{ $prospect->address ? ', '.$prospect->address : '' }}</span></p>
  @else
    <div class="f"><label for="company_id">Client</label><select id="company_id" name="company_id"><option value="">—</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected((int) old('company_id') === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="f"><label for="prospect_id">sau prospect</label><select id="prospect_id" name="prospect_id"><option value="">—</option>@foreach($prospects as $p)<option value="{{ $p->id }}" @selected((int) old('prospect_id') === $p->id)>{{ $p->name }} — {{ $p->locality_name }}</option>@endforeach</select>
      <small>Magazin care nu e în listă? <a href="{{ u('/agent/client-nou/') }}">Adăugați-l întâi</a>.</small></div>
  @endif

  <div class="geo {{ old('lat') ? 'ok' : '' }}" id="geo">
    <button type="button" class="btn k" data-geo>Înregistrează vizita (ora și locul)</button>
    <p id="geo-msg" class="sm" style="margin:8px 0 0" aria-live="polite">{{ old('lat') ? 'Coordonate salvate.' : 'Locația se citește o singură dată, la apăsarea butonului.' }}</p>
    <div id="geo-fallback" @if(! $errors->has('declared_location') && ! old('declared_location')) hidden @endif style="margin-top:10px">
      <div class="f"><label for="declared_location">Locația declarată</label><input type="text" id="declared_location" name="declared_location" value="{{ old('declared_location') }}" maxlength="255" placeholder="ex. magazinul din centrul satului"></div>
      <div class="f"><label for="geo_reason">Motiv fără GPS</label><select id="geo_reason" name="geo_reason"><option value="">—</option>@foreach(['denied' => 'acces la locație refuzat', 'weak' => 'semnal GPS slab', 'unsupported' => 'telefonul nu oferă locație', 'other' => 'alt motiv'] as $k => $l)<option value="{{ $k }}" @selected(old('geo_reason') === $k)>{{ $l }}</option>@endforeach</select></div>
    </div>
    <p class="sm" style="margin:6px 0 0"><button type="button" class="link" onclick="document.getElementById('geo-fallback').hidden=false">Nu pot folosi GPS</button></p>
  </div>

  <div class="f"><label for="notes">Discuția</label><textarea id="notes" name="notes" maxlength="5000">{{ old('notes') }}</textarea></div>
  <div class="f"><label for="interests">Produse de interes</label><input type="text" id="interests" name="interests" value="{{ old('interests') }}" maxlength="1000"></div>
  <div class="f"><label for="objections">Obiecții</label><input type="text" id="objections" name="objections" value="{{ old('objections') }}" maxlength="1000"></div>
  <div class="f"><label for="contact">Cu cine ați vorbit</label><input type="text" id="contact" name="contact" value="{{ old('contact') }}" maxlength="255"></div>
  <div class="f"><label for="client_email">Adresa de email a clientului</label><input type="email" id="client_email" name="client_email" value="{{ old('client_email', $company?->contact_email ?? $prospect?->email) }}" maxlength="190" autocomplete="off" inputmode="email" autocapitalize="none" placeholder="magazin@exemplu.md">
    <p class="mut sm" style="margin:4px 0 0">Dacă o completați sau o schimbați, se salvează la client. Lăsați gol dacă nu o știți.</p>@error('client_email')<p class="err sm">{{ $message }}</p>@enderror</div>
  <div class="g2"><div class="f"><label for="payment_promise_on">Promisiune de plată la</label><input type="date" id="payment_promise_on" name="payment_promise_on" value="{{ old('payment_promise_on') }}"></div>
    <div class="f"><label for="payment_promise_mdl">Sumă promisă (MDL)</label><input type="number" id="payment_promise_mdl" name="payment_promise_mdl" value="{{ old('payment_promise_mdl') }}" min="0" step="0.01" inputmode="decimal"></div></div>
  <div class="f"><label for="return_on">Data de revenire</label><input type="date" id="return_on" name="return_on" value="{{ old('return_on') }}"><small>Creează automat o sarcină de vizită la acea dată.</small></div>
  <div class="f"><label for="photos">Poze (raft, spațiu, fațadă)</label><input type="file" id="photos" name="photos[]" accept="image/*" capture="environment" multiple><small>Până la 8 poze. Fără semnal, pozele se adaugă după trimitere.</small></div>
  <button class="btn">Salvează vizita</button>
</form>
@endsection
