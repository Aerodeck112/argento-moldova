@extends('layouts.shop', ['title' => 'Contul meu', 'noindex' => true])
@php use App\Support\Ui; @endphp
@section('content')
<div class="wrap" style="padding-top:20px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center"><h1>Bună, {{ $user->name }}</h1>
    <form method="post" action="{{ u('/contul-meu/iesire') }}">@csrf<button class="btn btn-s">Ieși din cont</button></form></div>
  @if($user->isB2b())<p class="note">Contul dvs. aparține unei firme. <a href="{{ u('/portal/') }}">Deschide portalul B2B</a></p>@endif
  @if($user->isAgent())<p class="note"><a href="{{ u('/agent/') }}">Deschide aplicația de agent</a></p>@endif
  @if($errors->any())<div class="note err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <section><h2>Comenzile mele</h2>
    @if($orders->isEmpty())<p class="mut">Nu aveți comenzi încă.</p>@else
    <table class="plain"><thead><tr><th>Număr</th><th>Dată</th><th>Stare</th><th>Total</th><th></th></tr></thead><tbody>
    @foreach($orders as $o)<tr><td class="mono"><a href="{{ $o->trackUrl() }}/">{{ $o->number }}</a></td><td>{{ $o->placed_at?->format('d.m.Y') }}</td><td>{{ $o->statusLabel() }}</td><td>{{ Ui::money($o->total_minor) }}</td>
      <td><form method="post" action="{{ u('/contul-meu/comenzi/'.$o->id.'/repeta') }}">@csrf<button class="btn btn-s">Repetă comanda</button></form></td></tr>@endforeach
    </tbody></table>@endif
  </section>
  <div class="cols" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
    <form method="post" action="{{ u('/contul-meu/profil') }}"><fieldset><legend>Datele mele</legend>@csrf
      <div class="f"><label for="pn">Nume</label><input id="pn" name="name" value="{{ old('name', $user->name) }}" required></div>
      <div class="f"><label for="pt">Telefon</label><input id="pt" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" required></div>
      <p class="mut">Email: {{ $user->email }}</p><button class="btn btn-s">Salvează</button></fieldset></form>
    <div><fieldset><legend>Adrese de livrare</legend>
      @foreach($addresses as $a)<div style="display:flex;justify-content:space-between;gap:8px;border-bottom:1px solid var(--line);padding:6px 0"><span>{{ $a->contact_name }}, {{ $a->street }}, {{ $a->locality_name }}, {{ $a->district }} · {{ $a->phone }}{{ $a->is_default ? ' (implicită)' : '' }}</span>
        <form method="post" action="{{ u('/contul-meu/adrese/'.$a->id.'/sterge') }}">@csrf<button class="btn btn-s" aria-label="Șterge adresa">×</button></form></div>@endforeach
      <form method="post" action="{{ u('/contul-meu/adrese') }}" style="margin-top:10px">@csrf
        <div class="f2"><div class="f"><label for="an">Persoană de contact</label><input id="an" name="contact_name" value="{{ $user->name }}" required></div><div class="f"><label for="ap">Telefon</label><input id="ap" name="phone" type="tel" value="{{ $user->phone }}" required></div></div>
        <div class="f2"><div class="f"><label for="ad">Raion / municipiu</label><select id="ad" name="district" required><option value="">Selectează</option>@foreach($districts as $d)<option>{{ $d }}</option>@endforeach</select></div><div class="f"><label for="al">Localitate</label><input id="al" name="locality_name" required></div></div>
        <div class="f"><label for="as">Stradă, număr</label><input id="as" name="street" required></div>
        <button class="btn btn-s">Adaugă adresa</button></form>
    </fieldset></div>
  </div>
</div>
@endsection
