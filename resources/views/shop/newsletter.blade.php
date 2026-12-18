@extends('layouts.shop', ['title' => 'Abonare la noutăți', 'noindex' => true])
@section('content')
<div class="wrap prose">
  @if($state === 'confirmed')
    <h1>Abonare confirmată</h1>
    <p>Adresa <strong>{{ $contact->email }}</strong> va primi noutățile și ofertele Argento. Vă puteți dezabona oricând din legătura aflată în fiecare email.</p>
    <p><a class="btn btn-y" href="{{ u('/magazin/') }}">Vezi catalogul</a></p>
  @elseif($state === 'ask')
    <h1>Dezabonare</h1>
    <p>Adresa <strong>{{ $contact->email }}</strong> nu va mai primi emailuri comerciale de la Argento.</p>
    <form method="post" action="{{ u('/dezabonare/'.$contact->token.'/') }}">@csrf<button class="btn btn-y" type="submit">Confirm dezabonarea</button></form>
  @else
    <h1>Ați fost dezabonat</h1>
    <p>Adresa <strong>{{ $contact->email }}</strong> nu va mai primi emailuri comerciale de la Argento. Emailurile despre comenzile dumneavoastră se trimit în continuare.</p>
    <p><a class="btn" href="{{ u('/') }}">Înapoi la magazin</a></p>
  @endif
</div>
@endsection
