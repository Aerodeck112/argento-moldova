@extends('layouts.shop', ['title' => 'Portal B2B', 'noindex' => true])
@php use App\Support\Ui; use App\Domain\Support\Money; @endphp
@section('content')
<div class="wrap" style="padding-top:20px">
  <h1>{{ $company->name }}</h1>
  <p class="mut">IDNO {{ $company->idno }} · {{ $user->name }} ({{ $user->role === 'b2b_admin' ? 'administrator firmă: toate punctele' : 'responsabil: '.$outlets->pluck('name')->implode(', ') }})</p>
  @include('portal._nav')
  @if($company->status !== 'approved')<p class="note err">Firma nu este încă aprobată pentru comenzi B2B. Vă contactăm după verificare.</p>@endif
  <div class="cols" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
    <fieldset><legend>Condițiile mele</legend>
      @if($terms)
        <p><strong>{{ $terms->payment_term_days ? 'Plată la '.$terms->payment_term_days.' zile' : 'Plată la comandă / livrare' }}</strong>
          @if($terms->valid_to)<br><span class="mut">valabil până la {{ $terms->valid_to->format('d.m.Y') }}</span>@endif</p>
        @forelse($terms->discounts as $d)<div>{{ $d->category?->name }}: <strong>−{{ Money::percentLabel($d->percent_bp) }}</strong></div>@empty<p class="mut">Fără discount pe categorii.</p>@endforelse
        @foreach($terms->itemExceptions as $i)<div class="mono">{{ $i->variant?->sku }}: {{ $i->type === 'price' ? Money::format($i->value) : '−'.Money::percentLabel($i->value) }}</div>@endforeach
        @if($terms->pickup_only)<p class="mut">Condițiile se aplică la ridicare din depozit.</p>@endif
      @else<p>Preț de listă, fără plată la termen.</p>@endif
      @if($pendingTerms)<p class="note">Există o propunere de condiții noi în curs de aprobare.</p>@endif
    </fieldset>
    <fieldset><legend>Sold și scadențe</legend>
      <p style="font-size:1.4rem;font-weight:800;margin:0">{{ Ui::money($balance) }}</p>
      <p class="mut" style="margin:.2rem 0">de plată{{ $user->role === 'b2b_admin' ? '' : ' pentru punctele dvs.' }}</p>
      @if($overdue > 0)<p class="note err">Restant: {{ Ui::money($overdue) }}</p>@endif
      @if($nextDue)<p>Următoarea scadență: <strong>{{ $nextDue->due_on->format('d.m.Y') }}</strong> · factura {{ $nextDue->number }} · {{ Ui::money($nextDue->balance_minor) }}</p>@endif
      <p class="mut">{{ $syncedAt ? 'Date din contabilitate la '.\Illuminate\Support\Carbon::parse($syncedAt)->timezone('Europe/Chisinau')->format('d.m.Y H:i') : 'Facturile apar aici după sincronizarea cu contabilitatea.' }}</p>
      <a class="btn btn-s" href="{{ u('/portal/facturi/') }}">Toate facturile</a>
    </fieldset>
  </div>
  @if($rhythm && $rhythm['due'])<p class="note">De obicei comandați cam la {{ $rhythm['avg'] }} zile. De la ultima comandă au trecut {{ $rhythm['since'] }} zile. <a href="{{ u('/portal/comenzi/') }}">Repetați o comandă anterioară</a></p>@endif
  @if($usual->isNotEmpty())
  <section><h2>Comandați de obicei</h2>
    <div class="usual">@foreach($usual as $x)<a href="{{ $x['variant']->product->url() }}#sku-{{ $x['variant']->sku }}"><b>{{ $x['variant']->product->name }}</b><span class="mono">{{ $x['variant']->sku }}{{ $x['variant']->label ? ' · '.$x['variant']->label : '' }}</span><small>în {{ $x['n'] }} {{ $x['n'] === 1 ? 'comandă' : 'comenzi' }} · ultima dată {{ $x['last']->timezone('Europe/Chisinau')->format('d.m.Y') }}</small></a>@endforeach</div>
  </section>
  @endif
  <section><h2>Comenzi recente</h2>
    @include('portal._orders', ['orders' => $orders])
    <p style="margin-top:12px"><a class="btn" href="{{ u('/magazin/') }}">Comandă din catalog</a></p>
  </section>
</div>
@endsection
