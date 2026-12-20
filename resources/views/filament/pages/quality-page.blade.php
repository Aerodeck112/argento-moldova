<x-filament-panels::page>
    <div style="padding:12px 16px;border-radius:8px;border:1px solid #d4d4d4;background:#fafafa;font-size:14px;line-height:1.6">
        <a href="{{ u('/calitate/') }}" target="_blank" style="text-decoration:underline;font-weight:600">Deschide pagina</a> (ca administrator vedeți și ciorna).
        Pagina prezintă calitatea produselor Argento și învață clientul ce să verifice la un conector. Nu numiți concurenți și nu scrieți nimic ce nu puteți dovedi:
        reclama comparativă neverificabilă poate fi sancționată.
    </div>
    <form wire:submit="save" style="display:grid;gap:24px">
        {{ $this->form }}
        <div><x-filament::button type="submit">Salvează</x-filament::button></div>
    </form>
</x-filament-panels::page>
