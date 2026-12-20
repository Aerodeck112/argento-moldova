{{-- Câmpurile cererii de ofertă; $p = prefix pentru id-uri, ca formularul să poată apărea de două ori pe pagină --}}
<input type="hidden" name="page_url" value="{{ '/'.ltrim(request()->path(), '/') }}">
@if(!empty($product))<input type="hidden" name="product_id" value="{{ $product->id }}">@endif
<div class="of-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<fieldset class="of-t"><legend>Ce doriți?</legend>
  <label><input type="radio" name="type" value="oferta" @checked(old('type', 'oferta') === 'oferta')> Ofertă de preț</label>
  <label><input type="radio" name="type" value="mostre" @checked(old('type') === 'mostre')> Mostre pentru firmă</label>
</fieldset>
<label for="{{ $p }}-m">Ce produse și ce cantități vă interesează?</label>
<textarea id="{{ $p }}-m" name="message" rows="3" maxlength="2000" required placeholder="Ex.: colțare 90×90, 500 buc; șuruburi lemn 5×80, 20 cutii">{{ old('message', !empty($product) ? 'Doresc ofertă pentru: '.$product->name.', cantitate: ' : '') }}</textarea>
@error('message')<p class="of-e">{{ $message }}</p>@enderror
<div class="of-2">
  <div><label for="{{ $p }}-n">Nume</label><input id="{{ $p }}-n" name="name" maxlength="120" required autocomplete="name" value="{{ old('name') }}">@error('name')<p class="of-e">{{ $message }}</p>@enderror</div>
  <div><label for="{{ $p }}-p">Telefon</label><input id="{{ $p }}-p" name="phone" type="tel" maxlength="20" required autocomplete="tel" placeholder="+373" value="{{ old('phone') }}">@error('phone')<p class="of-e">{{ $message }}</p>@enderror</div>
</div>
<div class="of-2">
  <div><label for="{{ $p }}-c">Firmă <span class="mut">(opțional)</span></label><input id="{{ $p }}-c" name="company_name" maxlength="190" autocomplete="organization" value="{{ old('company_name') }}">@error('company_name')<p class="of-e">{{ $message }}</p>@enderror</div>
  <div><label for="{{ $p }}-e">Email <span class="mut">(opțional)</span></label><input id="{{ $p }}-e" name="email" type="email" maxlength="190" autocomplete="email" value="{{ old('email') }}">@error('email')<p class="of-e">{{ $message }}</p>@enderror</div>
</div>
<label class="of-k"><input type="checkbox" name="consent" value="1" required> <span>Sunt de acord ca {{ $co['name'] ?? 'Argento Metal SRL' }} să mă contacteze pentru această cerere. <a href="{{ u('/politica-de-confidentialitate/') }}" target="_blank" rel="noopener">Confidențialitate</a></span></label>
@error('consent')<p class="of-e">{{ $message }}</p>@enderror
