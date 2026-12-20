@php use App\Models\LocalPage; @endphp
<x-filament-panels::page>
    <div style="padding:12px 16px;border-radius:8px;border:1px solid #d4d4d4;background:#fafafa;font-size:14px;line-height:1.55">
        <strong>{{ count($regions) - $rows->where('is_published', false)->count() }} din {{ count($regions) }} pagini de raion publicate</strong>, fiecare în română și în rusă:
        <a href="{{ LocalPage::hubUrl() }}" target="_blank" style="text-decoration:underline">Livrare în toată Moldova</a> ·
        <a href="{{ LocalPage::hubUrl('ru') }}" target="_blank" style="text-decoration:underline">versiunea rusă</a> ·
        <a href="{{ u('/sitemap-livrare.xml') }}" target="_blank" style="text-decoration:underline">harta site-ului</a> ·
        <a href="{{ u('/llms.txt') }}" target="_blank" style="text-decoration:underline">rezumat pentru asistenți AI</a>
        @if($staging)<br><span style="color:#b45309">Site-ul este în staging: motoarele de căutare și asistenții AI sunt blocați în robots.txt. Paginile devin vizibile pentru ei după punerea în producție.</span>@endif
    </div>
    <form wire:submit="save" style="display:grid;gap:24px">
        {{ $this->form }}
        <div><x-filament::button type="submit">Salvează</x-filament::button></div>
    </form>
    <x-filament::section heading="Pași care se fac în afara site-ului" description="Nu pot fi făcuți din panou: cer contul și confirmarea firmei.">
        <ol style="list-style:decimal;padding-left:20px;display:grid;gap:8px;font-size:14px;line-height:1.55">
            <li><strong>Google Search Console</strong> (search.google.com/search-console): adăugați argento.md, lipiți mai sus codul de verificare, apoi trimiteți harta <code>{{ u('/sitemap.xml') }}</code>. {{ empty($seo['google']) ? 'Cod nesetat.' : 'Cod setat.' }}</li>
            <li><strong>Bing Webmaster Tools</strong> (bing.com/webmasters): la fel. De aici își iau rezultatele ChatGPT și Copilot. {{ empty($seo['bing']) ? 'Cod nesetat.' : 'Cod setat.' }}</li>
            <li><strong>Profil de companie Google</strong> (business.google.com): adresa depozitului, program, telefon, categorie și „zonă deservită: Republica Moldova”. Este cel mai important pas pentru căutările de tip „feronerie lângă mine” și pentru Google Maps.</li>
            <li><strong>Aceleași date peste tot</strong>: denumirea, adresa și telefonul trebuie scrise identic pe site, în profilul Google și în cataloagele de firme din Moldova.</li>
            <li><strong>Recenzii reale</strong>: rugați clienții mulțumiți să lase o recenzie în profilul Google. Nu cumpărați și nu scrieți recenzii în numele lor.</li>
            <li><strong>Note pe raioane</strong>: unde aveți informații reale (zile fixe de livrare, agent în zonă), adăugați-le mai sus. Paginile cu informație proprie se clasează mai bine decât cele generate.</li>
        </ol>
    </x-filament::section>
    <x-filament::section heading="Raioane cu notă proprie sau ascunse">
        @forelse($rows as $slug => $p)
            @if(isset($regions[$slug]))<div style="font-size:14px;padding:4px 0"><a href="{{ LocalPage::url($slug) }}" target="_blank" style="text-decoration:underline">{{ $regions[$slug]['district'] }}</a>: {{ $p->is_published ? 'publicată' : 'ascunsă' }}{{ $p->note_ro || $p->note_ru ? ', cu notă' : '' }}</div>@endif
        @empty
            <div style="font-size:14px">Toate paginile folosesc textul generat din regulile de livrare.</div>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
