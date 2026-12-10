<div style="font-size:14px">
  @isset($note)@if($note)<p style="margin:0 0 10px">{{ $note }}</p>@endif @endisset
  <div style="display:flex;flex-wrap:wrap;gap:10px">
  @forelse($files as $f)
    <a href="{{ u('/fisier-teren/'.$f->id.'/') }}" target="_blank" rel="noopener" style="display:block;border:1px solid rgba(120,120,120,.35);border-radius:8px;overflow:hidden;text-align:center;width:150px">
      @if(str_starts_with($f->mime, 'image/') && ! str_contains($f->mime, 'hei'))<img src="{{ u('/fisier-teren/'.$f->id.'/') }}" alt="Pagina {{ $f->page }}" loading="lazy" style="width:150px;height:150px;object-fit:cover">
      @else<span style="display:flex;width:150px;height:150px;align-items:center;justify-content:center;font-weight:700">{{ strtoupper(pathinfo($f->path, PATHINFO_EXTENSION)) }}</span>@endif
      <span style="display:block;padding:4px;font-size:12px">p. {{ $f->page }} · {{ $f->created_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</span></a>
  @empty<p>Niciun fișier.</p>@endforelse
  </div>
  <p style="margin:10px 0 0;font-size:12px;opacity:.7">Fișiere private: se deschid numai pentru utilizatorii autentificați cu drept de acces.</p>
</div>
