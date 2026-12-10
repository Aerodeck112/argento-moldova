@extends('layouts.shop', ['title' => 'Contul meu', 'noindex' => true])
@section('content')
<div class="wrap" style="padding-top:20px">
  <h1>Contul meu</h1>
  <div class="cols" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
    <form method="post" action="{{ u('/contul-meu/autentificare') }}"><fieldset><legend>Am deja cont</legend>@csrf
      <div class="f"><label for="le">Email</label><input id="le" name="email" type="email" value="{{ old('email') }}" required autocomplete="username">@error('email')<span class="e">{{ $message }}</span>@enderror</div>
      <div class="f"><label for="lp">Parolă</label><input id="lp" name="password" type="password" required autocomplete="current-password"></div>
      <label style="display:flex;gap:8px;margin-bottom:12px"><input type="checkbox" name="remember" value="1"> Ține-mă minte</label>
      <button class="btn btn-y">Intră în cont</button>
      <p class="mut" style="font-size:.85rem;margin-top:10px">Clienții B2B și agenții folosesc aceeași autentificare. Administratorii și contabilitatea intră prin <a href="{{ u('/admin/login') }}">panou</a>.</p>
    </fieldset></form>
    <form method="post" action="{{ u('/contul-meu/inregistrare') }}"><fieldset><legend>Cont nou (persoană fizică)</legend>@csrf
      <div class="f"><label for="rn">Nume și prenume</label><input id="rn" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<span class="e">{{ $message }}</span>@enderror</div>
      <div class="f"><label for="re">Email</label><input id="re" name="email" type="email" required autocomplete="email"></div>
      <div class="f"><label for="rt">Telefon</label><input id="rt" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel">@error('phone')<span class="e">{{ $message }}</span>@enderror</div>
      <div class="f"><label for="rp">Parolă (minimum 10 caractere)</label><input id="rp" name="password" type="password" required autocomplete="new-password">@error('password')<span class="e">{{ $message }}</span>@enderror</div>
      <div class="f"><label for="rp2">Repetă parola</label><input id="rp2" name="password_confirmation" type="password" required autocomplete="new-password"></div>
      <label style="display:flex;gap:8px;margin-bottom:12px;font-size:.9rem"><input type="checkbox" name="accept_privacy" value="1" required> <span>Accept <a href="{{ u('/politica-de-confidentialitate/') }}">politica de confidențialitate</a>.</span></label>
      <button class="btn btn-k">Creează cont</button>
      <p class="mut" style="font-size:.85rem;margin-top:10px">Sunteți firmă? <a href="{{ u('/parteneriat/') }}">Solicitați parteneriat B2B</a>.</p>
    </fieldset></form>
  </div>
</div>
@endsection
