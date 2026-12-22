@extends('layouts.agent', ['title' => 'Client nou'])
@php $v = fn ($k, $d = '') => old($k, $in[$k] ?? $d); @endphp
@section('content')
<h1>Client nou</h1>
@if($dupes)
<div class="note warn" role="alert"><strong>Verificați: pare să existe deja.</strong>
  <ul style="margin:6px 0 0;padding-left:18px">@foreach($dupes as $d)<li>{{ $d['label'] }} — {{ $d['why'] }}</li>@endforeach</ul>
  <p style="margin:8px 0 0" class="sm">Dacă este alt magazin (de exemplu o sucursală la altă adresă), bifați confirmarea de mai jos și salvați din nou.</p></div>
@endif
<form method="post" action="{{ u('/agent/client-nou') }}" data-offline="Client nou">@csrf
  <input type="hidden" name="client_uuid" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
  <div class="f"><label for="name">Denumirea magazinului / firmei</label><input type="text" id="name" name="name" value="{{ $v('name') }}" required maxlength="255" autocomplete="off"></div>
  <div class="g2"><div class="f"><label for="sector">Tip</label><select id="sector" name="sector">@foreach(\App\Models\Prospect::SECTORS as $k => $l)<option value="{{ $k }}" @selected($v('sector', 'magazin_materiale') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="f"><label for="idno">IDNO (dacă îl știți)</label><input type="text" id="idno" name="idno" value="{{ $v('idno') }}" inputmode="numeric" pattern="\d{13}" maxlength="13"></div></div>
  <div class="g2"><div class="f"><label for="district">Raion / municipiu</label><input type="text" id="district" name="district" value="{{ $v('district') }}" required maxlength="120"></div>
    <div class="f"><label for="locality_name">Sat / oraș</label><input type="text" id="locality_name" name="locality_name" value="{{ $v('locality_name') }}" required maxlength="160"></div></div>
  <div class="f"><label for="address">Adresă</label><input type="text" id="address" name="address" value="{{ $v('address') }}" maxlength="255"></div>
  <div class="g2"><div class="f"><label for="contact_name">Persoană de contact</label><input type="text" id="contact_name" name="contact_name" value="{{ $v('contact_name') }}" maxlength="255"></div>
    <div class="f"><label for="phone">Telefon profesional</label><input type="tel" id="phone" name="phone" value="{{ $v('phone') }}" maxlength="32"></div></div>
  <div class="f"><label for="email">Adresă de email <span class="mut sm">(opțional)</span></label><input type="email" id="email" name="email" value="{{ $v('email') }}" maxlength="190" autocomplete="off" inputmode="email" autocapitalize="none" placeholder="magazin@exemplu.md">@error('email')<p class="err sm">{{ $message }}</p>@enderror</div>
  <div class="g2"><div class="f"><label for="source">Sursă</label><select id="source" name="source">@foreach(['observat în teren', 'recomandare', 'a sunat clientul', 'altă sursă'] as $s)<option @selected($v('source') === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="f"><label for="potential">Potențial (estimare)</label><select id="potential" name="potential"><option value="">—</option>@foreach(['mic', 'mediu', 'mare'] as $s)<option @selected($v('potential') === $s)>{{ $s }}</option>@endforeach</select></div></div>
  <div class="f"><label for="space_available">Spațiu pentru stand</label><select id="space_available" name="space_available"><option value="">nu știu</option><option value="1" @selected($v('space_available') === '1')>da</option><option value="0" @selected($v('space_available') === '0')>nu</option></select></div>
  <div class="f"><label for="discussed_terms">Condiții discutate</label><textarea id="discussed_terms" name="discussed_terms" maxlength="2000">{{ $v('discussed_terms') }}</textarea></div>
  <div class="g2"><div class="f"><label for="next_action">Următoarea acțiune</label><input type="text" id="next_action" name="next_action" value="{{ $v('next_action') }}" maxlength="255"></div>
    <div class="f"><label for="next_on">La data</label><input type="date" id="next_on" name="next_on" value="{{ $v('next_on') }}"></div></div>
  @if($dupes)<label class="opt"><input type="checkbox" name="confirm_duplicate" value="1" required><span>Am verificat: este un magazin diferit de cele de mai sus.</span></label>@endif
  <button class="btn">Salvează prospectul</button>
</form>
@endsection
