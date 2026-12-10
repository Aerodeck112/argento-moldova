@extends('layouts.shop', ['title' => 'Pagina nu a fost găsită', 'noindex' => true])
@section('content')
<div class="wrap" style="padding-top:30px"><h1>Pagina nu a fost găsită</h1><p>Adresa nu mai există sau a fost mutată. Căutați produsul după cod ori denumire, sau mergeți la catalog.</p><a class="btn btn-y" href="{{ u('/magazin/') }}">Catalog</a></div>
@endsection
