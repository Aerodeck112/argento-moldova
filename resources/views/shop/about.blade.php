@extends('layouts.shop', ['title' => 'Despre Argento Metal Moldova', 'canonical' => u('/despre-noi/'), 'breadcrumbs' => [['Despre noi', u('/despre-noi/')]],
  'description' => 'Argento Metal SRL distribuie în Republica Moldova elemente de fixare, feronerie și scule, ca parte a Argento Group din România.'])
@section('content')
<div class="wrap prose">
  <h1>Despre Argento Metal Moldova</h1>
  @if($page){!! $page->body !!}@else
  <p><strong>{{ $company['name'] ?? 'Argento Metal SRL' }}</strong> distribuie în Republica Moldova elemente de fixare, elemente de îmbinare a lemnului, feronerie, accesorii pentru porți, scule și echipamente de protecție.</p>
  <p>Facem parte din <strong>Argento Group</strong> din România. O parte dintre produsele din catalog sunt fabricate în România și distribuite în Moldova; originea este afișată pe fișa produsului numai acolo unde este confirmată.</p>
  <h2>Cum lucrăm</h2>
  <ul><li><strong>Magazine și distribuitori</strong>: prețuri B2B, standuri de prezentare, reprezentant dedicat.</li><li><strong>Angro cu ridicare din depozit</strong>: condiții comerciale pe volum.</li><li><strong>Cumpărători individuali</strong>: comandă online, livrare în Chișinău sau ridicare din depozit.</li></ul>
  <p class="note">Secțiunile despre producție, depozit și echipă se completează cu fotografii și texte autentice furnizate de companie (administrabile din panou, pagina „despre-argento”).</p>
  @endif
  <p><a class="btn btn-y" href="{{ u('/parteneriat/') }}">Devino partener</a> <a class="btn" href="{{ u('/contact/') }}">Contact</a></p>
</div>
@endsection
