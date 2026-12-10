@extends('layouts.shop', ['title' => 'Urmărire comandă', 'noindex' => true, 'breadcrumbs' => [['Urmărire comandă', u('/urmarire-comanda/')]]])
@section('content')
<div class="wrap" style="max-width:520px">
  <h1>Urmărire comandă</h1>
  <form method="post" action="{{ u('/urmarire-comanda') }}">@csrf
    <div class="f"><label for="number">Numărul comenzii</label><input id="number" name="number" value="{{ old('number') }}" placeholder="ARG-2612-00001" required>@error('number')<span class="e">{{ $message }}</span>@enderror</div>
    <div class="f"><label for="phone">Telefonul folosit la comandă</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required></div>
    <button class="btn btn-y">Vezi starea comenzii</button>
  </form>
</div>
@endsection
