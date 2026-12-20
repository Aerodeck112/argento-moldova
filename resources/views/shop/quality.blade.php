@php use App\Support\Ui; $specs = array_values(array_filter($d['specs'] ?? [], fn ($s) => filled($s['value'] ?? null) && filled($s['label'] ?? null))); @endphp
@extends('layouts.shop', ['title' => $d['title'], 'canonical' => u('/calitate/'), 'noindex' => $draft, 'description' => \Illuminate\Support\Str::limit($d['intro'], 155), 'breadcrumbs' => [['Calitate', u('/calitate/')]]])
@section('content')
@if($draft)<div class="wrap"><p class="note err" style="margin-top:14px"><strong>Ciornă:</strong> pagina este vizibilă doar administratorilor. Completați și publicați din Panou → Conținut → Pagina „Calitate”.</p></div>@endif
<section class="ql-h"><div class="wrap">
  <span class="b2b-k">De ce Argento</span>
  <h1>{{ $d['title'] }}</h1>
  <p>{{ $d['intro'] }}</p>
  <p class="ql-cta"><a class="btn btn-y" href="{{ u('/solicita-oferta/') }}" data-offer-open>Solicită o ofertă</a> <a class="ql-l" href="{{ u('/magazin/') }}">Vezi catalogul</a></p>
</div></section>
<div class="wrap ql">
  <div class="ql-g">@foreach($d['points'] ?? [] as $i => $p)<article><span class="ql-n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><h2>{{ $p['title'] }}</h2><p>{{ $p['text'] }}</p></article>@endforeach</div>
  @if($specs)
  <h2>Date despre produse</h2>
  <table class="ql-t"><tbody>@foreach($specs as $s)<tr><th>{{ $s['label'] }}</th><td>{{ $s['value'] }}</td></tr>@endforeach</tbody></table>
  @endif
  <h2>Cum verificați singuri un conector metalic</h2>
  <p class="ql-lead">Două piese pot arăta la fel în fotografie și se pot comporta diferit sub sarcină. Înainte să cumpărați, de la oricine, verificați patru lucruri.</p>
  <ol class="ql-c">
    <li><b>Grosimea tablei.</b> Măsurați cu șublerul și comparați piese de aceeași dimensiune. Grosimea este trecută în fișa produsului; dacă lipsește, cereți-o.</li>
    <li><b>Stratul de zinc.</b> Zincul protejează oțelul de rugină. Cereți valoarea stratului: un marcaj de tip Z275, de exemplu, înseamnă 275 g de zinc pe metru pătrat, pe ambele fețe la un loc.</li>
    <li><b>Documentele produsului.</b> Pentru piesele care preiau sarcini, cereți declarația de performanță sau certificatul de conformitate și valorile de încărcare.</li>
    <li><b>Execuția.</b> Găuri curate și la aceeași distanță, îndoituri fără fisuri, margini fără bavuri.</li>
  </ol>
  <div class="ql-b"><div><h2>Vreți să comparați singuri?</h2><p>Firmele de construcții, montatorii de acoperișuri și magazinele pot cere mostre. Persoanele fizice pot vedea produsele la depozitul din Chișinău.</p></div>
    <p><a class="btn btn-y" href="{{ u('/solicita-oferta/') }}" data-offer-open>Cere mostre sau ofertă</a> <a class="btn" href="{{ u('/parteneriat/') }}">Parteneriat pentru firme</a></p></div>
</div>
<section class="wrap"><h2>Catalog</h2>
  <div class="tiles">@foreach($categories as $c)<a class="tile tile-img" href="{{ $c->url() }}"><span class="tile-ph">{{ Ui::img($c->image, '', 'thumb') }}</span><b>{{ $c->name }}</b></a>@endforeach</div>
</section>
@endsection
