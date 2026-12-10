@php
  $ru = $lang === 'ru';
  $opt = fn ($key, $ro, $ruText) => ['v' => $key, 'l' => $ru ? $ruText : $ro];
  $types = [['magazin_constructii', 'Magazin de construcții', 'Строительный магазин'], ['magazin_feronerie', 'Magazin de feronerie/scule', 'Магазин крепежа/инструментов'], ['distribuitor', 'Distribuitor / angro', 'Дистрибьютор / опт'], ['constructii', 'Companie de construcții', 'Строительная компания'], ['confectii_metalice', 'Confecții metalice / porți', 'Металлоконструкции / ворота'], ['altele', 'Alt tip de afacere', 'Другой вид бизнеса']];
  $interests = [['suruburi_dibluri', 'Șuruburi, dibluri și ancore', 'Шурупы, дюбели и анкеры'], ['conectori_lemn', 'Conectori pentru lemn', 'Соединители для дерева'], ['suporti_stalpi', 'Suporți de stâlp și grindă', 'Опоры для столбов и балок'], ['porti_feronerie', 'Balamale, zăvoare și porți', 'Петли, засовы и ворота'], ['console', 'Console și suporți metalici', 'Металлические консоли и опоры'], ['scule', 'Scule și accesorii', 'Инструменты и аксессуары'], ['protectie', 'Încălțăminte și protecție', 'Обувь и средства защиты'], ['gama_completa', 'Gama completă Argento', 'Полный ассортимент Argento']];
  $channels = ['magazin_fizic' => 'channel1', 'online' => 'channel2', 'angro' => 'channel3', 'proiecte' => 'channel4', 'marketplace' => 'channel5'];
@endphp
@extends('layouts.shop', ['title' => $t['formTitle'], 'lang' => $lang, 'canonical' => u($ru ? '/parteneriat/ru/' : '/parteneriat/'),
  'description' => $t['heroText'], 'breadcrumbs' => [[$ru ? 'Партнерство' : 'Parteneriat B2B', u($ru ? '/parteneriat/ru/' : '/parteneriat/')]]])
@push('hreflang')
<link rel="alternate" hreflang="ro" href="{{ u('/parteneriat/') }}"><link rel="alternate" hreflang="ru" href="{{ u('/parteneriat/ru/') }}"><link rel="alternate" hreflang="x-default" href="{{ u('/parteneriat/') }}">
@endpush
@section('content')
<div class="wrap">
  <div class="band" style="margin:14px 0 20px"><div><p style="margin:0;color:var(--y);font-weight:700;font-size:.8rem;letter-spacing:.06em">{{ $t['eyebrow'] }}</p><h1 style="color:#fff">{{ $t['heroTitle'] }}</h1><p style="margin:0">{{ $t['heroText'] }}</p></div>
    <div style="display:flex;gap:6px"><a class="btn btn-s {{ $ru ? '' : 'btn-y' }}" href="{{ u('/parteneriat/') }}" hreflang="ro" lang="ro">RO</a><a class="btn btn-s {{ $ru ? 'btn-y' : '' }}" href="{{ u('/parteneriat/ru/') }}" hreflang="ru" lang="ru">RU</a></div></div>
  <div class="tiles" style="margin-bottom:22px">@foreach([1, 2, 3, 4] as $i)<div class="tile"><b>{{ $t["benefit{$i}Title"] }}</b><small>{{ $t["benefit{$i}Text"] }}</small></div>@endforeach</div>

  @if($reference)
    <div class="note ok" role="status"><strong>{{ $t['successKicker'] }}</strong><br>{{ $t['referenceLabel'] }}: <span class="mono">{{ $reference }}</span>
      <ol><li>{{ $t['next1'] }}</li><li>{{ $t['next2'] }}</li><li>{{ $t['next3'] }}</li></ol>
      @if(!empty($company['phone'])){{ $t['urgentText'] }} <a href="tel:{{ preg_replace('/[^+0-9]/', '', $company['phone']) }}">{{ $company['phone'] }}</a>@endif</div>
  @else
  <h2>{{ $t['formTitle'] }}</h2>
  @if($errors->any())<div class="note err" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <form method="post" action="{{ u('/parteneriat') }}" style="max-width:820px">
    @csrf <input type="hidden" name="language" value="{{ $lang }}">
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="company_website_check" tabindex="-1" autocomplete="off"></label></div>
    <fieldset><legend>01 · {{ $t['step1Title'] }}</legend><p class="mut">{{ $t['step1Text'] }}</p>
      <div class="f"><span style="font-weight:600;font-size:.9rem">{{ $t['businessTypeLabel'] }}</span>
        <div class="f2">@foreach($types as [$v, $ro, $r])<label class="opt"><input type="radio" name="business_type" value="{{ $v }}" required @checked(old('business_type') === $v)> {{ $ru ? $r : $ro }}</label>@endforeach</div></div>
      <div class="f"><label for="company_name">{{ $t['companyName'] }}</label><input id="company_name" name="company_name" value="{{ old('company_name') }}" required></div>
      <div class="f2">
        <div class="f"><label for="legal_form">{{ $t['legalForm'] }}</label><select id="legal_form" name="legal_form"><option value="">{{ $t['selectOption'] }}</option>@foreach(['SRL', 'SA', 'ÎI', 'GȚ', 'Persoană fizică'] as $x)<option @selected(old('legal_form') === $x)>{{ $x }}</option>@endforeach<option value="Altele">{{ $t['otherOption'] }}</option></select></div>
        <div class="f"><label for="fiscal_code">IDNO / {{ $t['fiscalCode'] }}</label><input id="fiscal_code" name="fiscal_code" value="{{ old('fiscal_code') }}" inputmode="numeric" maxlength="13" pattern="[0-9]{13}"></div>
      </div>
      <div class="f"><label for="years_active">{{ $t['yearsActive'] }}</label><select id="years_active" name="years_active"><option value="">{{ $t['selectOption'] }}</option>@foreach(['Sub 1 an' => 'years1', '1–3 ani' => 'years2', '4–7 ani' => 'years3', 'Peste 8 ani' => 'years4'] as $v => $k)<option value="{{ $v }}" @selected(old('years_active') === $v)>{{ $t[$k] }}</option>@endforeach</select></div>
    </fieldset>
    <fieldset><legend>02 · {{ $t['step2Title'] }}</legend><p class="mut">{{ $t['step2Text'] }}</p>
      <div class="f2">
        <div class="f"><label for="pdistrict">{{ $t['district'] }}</label><select id="pdistrict" name="district" required><option value="">{{ $t['selectOption'] }}</option>@foreach($districts as $d)<option @selected(old('district') === $d)>{{ $d }}</option>@endforeach</select></div>
        <div class="f"><label for="plocality">{{ $t['locality'] }}</label><input id="plocality" name="locality" value="{{ old('locality') }}" required></div>
      </div>
      <div class="f"><label for="paddress">{{ $t['address'] }}</label><input id="paddress" name="address" value="{{ old('address') }}"></div>
      <div class="f2">
        <div class="f"><label for="stores_count">{{ $t['storesCount'] }}</label><input id="stores_count" name="stores_count" type="number" min="0" value="{{ old('stores_count', 1) }}"></div>
        <div class="f"><label for="website">{{ $t['website'] }}</label><input id="website" name="website" value="{{ old('website') }}"></div>
      </div>
      <div class="f"><span style="font-weight:600;font-size:.9rem">{{ $t['salesChannels'] }}</span>@foreach($channels as $v => $k)<label><input type="checkbox" name="sales_channels[]" value="{{ $v }}" @checked(in_array($v, old('sales_channels', [])))> {{ $t[$k] }}</label>@endforeach</div>
    </fieldset>
    <fieldset><legend>03 · {{ $t['step3Title'] }}</legend><p class="mut">{{ $t['step3Text'] }}</p>
      <div class="f"><span style="font-weight:600;font-size:.9rem">{{ $t['productInterestLabel'] }}</span>
        <div class="f2">@foreach($interests as [$v, $ro, $r])<label class="opt"><input type="checkbox" name="product_interests[]" value="{{ $v }}" @checked(in_array($v, old('product_interests', [])))> {{ $ru ? $r : $ro }}</label>@endforeach</div></div>
      <div class="f2">
        <div class="f"><label for="partnership_type">{{ $t['partnershipType'] }}</label><select id="partnership_type" name="partnership_type" required><option value="">{{ $t['selectOption'] }}</option>@foreach(['Achiziție pentru magazin' => 'partner1', 'Distribuție regională' => 'partner2', 'Achiziție angro' => 'partner3', 'Achiziție pentru proiecte' => 'partner4'] as $v => $k)<option value="{{ $v }}" @selected(old('partnership_type') === $v)>{{ $t[$k] }}</option>@endforeach</select></div>
        <div class="f"><label for="monthly_volume">{{ $t['monthlyVolume'] }}</label><select id="monthly_volume" name="monthly_volume"><option value="">{{ $t['selectOption'] }}</option>@foreach(['Sub 10.000 MDL', '10.000–30.000 MDL', '30.000–75.000 MDL', '75.000–150.000 MDL', 'Peste 150.000 MDL'] as $x)<option @selected(old('monthly_volume') === $x)>{{ $x }}</option>@endforeach</select></div>
      </div>
      <label class="opt"><input type="checkbox" name="needs_display" value="1" @checked(old('needs_display'))> <span><strong>{{ $t['displayQuestion'] }}</strong><small>{{ $t['displayText'] }}</small></span></label>
      <div class="f"><label for="current_suppliers">{{ $t['suppliers'] }}</label><input id="current_suppliers" name="current_suppliers" value="{{ old('current_suppliers') }}"></div>
    </fieldset>
    <fieldset><legend>04 · {{ $t['step4Title'] }}</legend><p class="mut">{{ $t['step4Text'] }}</p>
      <div class="f2">
        <div class="f"><label for="contact_name">{{ $t['contactName'] }}</label><input id="contact_name" name="contact_name" value="{{ old('contact_name') }}" required autocomplete="name"></div>
        <div class="f"><label for="contact_role">{{ $t['contactRole'] }}</label><input id="contact_role" name="contact_role" value="{{ old('contact_role') }}"></div>
        <div class="f"><label for="pphone">{{ $t['phone'] }}</label><input id="pphone" name="phone" type="tel" value="{{ old('phone', '+373') }}" required autocomplete="tel"></div>
        <div class="f"><label for="pemail">E-mail *</label><input id="pemail" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></div>
      </div>
      <div class="f"><label for="pmessage">{{ $t['messageLabel'] }}</label><textarea id="pmessage" name="message" rows="3" maxlength="2000">{{ old('message') }}</textarea></div>
      <div class="f"><label for="psource">{{ $t['sourceLabel'] }}</label><select id="psource" name="source"><option value="">{{ $t['selectOption'] }}</option>@foreach(['Google' => 'Google', 'Facebook / Instagram' => 'Facebook / Instagram', 'Moldconstruct' => 'Moldconstruct', 'Recomandare' => $t['sourceRecommend'], 'Reprezentant Argento' => $t['sourceRep'], 'Altele' => $t['otherOption']] as $v => $l)<option value="{{ $v }}" @selected(old('source') === $v)>{{ $l }}</option>@endforeach</select></div>
      <label style="display:flex;gap:8px;font-size:.9rem;margin-bottom:12px"><input type="checkbox" name="consent" value="1" required> <span>{{ $t['consentText'] }} <a href="{{ u('/politica-de-confidentialitate/') }}">{{ $t['privacyText'] }}</a>.</span></label>
      <button class="btn btn-y" type="submit">{{ $t['submitButton'] }}</button>
    </fieldset>
  </form>
  @endif
</div>
@endsection
