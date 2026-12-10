@extends('layouts.shop', ['title' => 'Coș de cumpărături', 'noindex' => true, 'breadcrumbs' => [['Coș', u('/cos/')]]])
@php use App\Support\Ui; @endphp
@section('content')
<div class="wrap">
  <h1>Coș</h1>
  @if(! $quote || $quote['variants']->isEmpty())
    <p class="note">Coșul este gol.</p><a class="btn btn-y" href="{{ u('/magazin/') }}">Mergi la catalog</a>
  @else
  @foreach($quote['errors'] as $e)<p class="note err">{{ $e }}</p>@endforeach
  <div class="cols">
    <form method="post" action="{{ u('/cos/actualizeaza') }}">
      @csrf
      <table class="lines">
        <thead><tr><th>Articol</th><th>Cantitate</th><th class="r">Preț</th><th class="r">Valoare</th><th><span class="sr">Șterge</span></th></tr></thead>
        <tbody>
        @php $byId = collect($quote['pricing']->lines)->keyBy('variantId'); @endphp
        @foreach($qty as $vid => $q)
          @php $v = $quote['variants'][$vid] ?? null; $l = $byId[$vid] ?? null; @endphp
          @continue(! $v)
          <tr>
            <td><a href="{{ $v->product->url() }}"><strong>{{ $v->product->name }}</strong></a><br><span class="mono mut">{{ $v->sku }}{{ $v->label ? ' · '.$v->label : '' }}</span>
              @if($l && $l->finalUnitMinor !== $l->listUnitMinor)<details style="font-size:.82rem"><summary>Cum s-a calculat prețul</summary>@foreach($l->explanation as $x)<div class="mut">{{ $x }}</div>@endforeach</details>@endif</td>
            <td><label class="sr" for="c{{ $vid }}">Cantitate {{ $v->sku }}</label><input id="c{{ $vid }}" type="number" name="items[{{ $vid }}]" value="{{ $q }}" min="0" step="{{ $v->qty_step }}" inputmode="numeric"> <span class="mut">{{ $v->unit }}</span></td>
            <td class="r">{{ $l ? Ui::money($l->finalUnitMinor) : '—' }}</td>
            <td class="r"><strong>{{ $l ? Ui::money($l->lineTotalMinor) : '—' }}</strong></td>
            <td><button class="btn btn-s" name="remove" value="{{ $vid }}" aria-label="Șterge {{ $v->sku }}">×</button></td>
          </tr>
        @endforeach
        </tbody>
      </table>
      <p style="margin-top:12px"><button class="btn btn-s" type="submit">Actualizează cantitățile</button></p>
    </form>
    <aside class="sum">
      <dl><dt>Marfă</dt><dd>{{ Ui::money($quote['pricing']->goodsTotalMinor) }}</dd></dl>
      <p class="why">Transportul se calculează la pasul următor, după localitate, sau alegeți ridicare din depozit.</p>
      <a class="btn btn-y" style="width:100%" href="{{ u('/finalizare/') }}">Continuă spre finalizare</a>
    </aside>
  </div>
  @endif
</div>
@endsection
