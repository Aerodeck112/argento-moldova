<x-filament-panels::page>
    @php $f = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone('Europe/Chisinau')->format('d.m.Y H:i') : 'niciodată'; @endphp
    <style>.sy{display:grid;gap:16px;font-size:14px}.sy .c{border:1px solid rgba(120,120,120,.3);border-radius:10px;padding:14px}.sy h3{font-weight:700;margin:0 0 8px}.sy td,.sy th{padding:5px 10px 5px 0;text-align:left;vertical-align:top}.sy .bad{color:#b91c1c;font-weight:700}.sy .ok{color:#166534;font-weight:700}</style>
    <div class="sy">
        <div class="c"><h3>Aplicație</h3>
            Versiune <strong>{{ $version }}</strong> · PHP {{ $php }} ·
            @if ($staging)<span class="bad">MOD DE PROBĂ: neindexat, e-mailurile nu sunt expediate</span>@else<span class="ok">LIVE</span> · e-mail prin {{ $mailer }}, expeditor {{ $mailFrom ?: 'nesetat' }}@endif
            <br>Catalog: <strong>{{ $products }}</strong> produse · imagini valide {{ $mediaOk }} din {{ $mediaAll }}
            <br>Cheia publică de actualizare: @if ($keySet)<span class="ok">configurată</span>@else<span class="bad">lipsește (actualizările sunt respinse)</span>@endif
            @php
                $cAt = !empty($cronLast['at']) ? \Illuminate\Support\Carbon::parse($cronLast['at']) : null;
                $cMin = $cAt ? (int) $cAt->diffInMinutes(now()) : null;
                $cCli = $cAt && str_contains($cronLast['via'] ?? '', 'cron');
            @endphp
            <br><strong>Cron:</strong>
            @if(!$cAt)<span class="bad">nu a rulat niciodată.</span> Sarcina din cPanel nu pornește sau dă eroare.
            @elseif(!$cCli)<span class="bad">ultima rulare a fost din butonul de mai sus</span> ({{ $cAt->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}), nu din cPanel. Sarcina din cPanel încă nu a rulat.
            @elseif($cMin > 15)<span class="bad">ultima rulare acum {{ $cMin }} minute</span> ({{ $cAt->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}). Ar trebui să ruleze la 5 minute.
            @else<span class="ok">funcționează</span>: ultima rulare acum {{ $cMin }} {{ $cMin === 1 ? 'minut' : 'minute' }}, {{ $cronLast['tasks'] ?? 0 }} sarcini în {{ $cronLast['seconds'] ?? '?' }} s, PHP {{ $cronLast['php'] ?? '?' }}.
            @endif
            @if($cronLock) O rulare este în curs.@endif
            @foreach(($cronLast['errors'] ?? []) as $e)<br><span class="bad">Eroare la „{{ $e['name'] }}”: {{ $e['error'] }}</span>@endforeach
            <br>Comanda pentru cPanel → Cron Jobs, la 5 minute (<code>*/5 * * * *</code>):
            <br><code style="word-break:break-all">{{ PHP_BINDIR }}/php {{ base_path('artisan') }} argento:cron >> {{ storage_path('logs/cron.log') }} 2>&1</code>
            @if(!$cAt || !$cCli || $cMin > 15)
            <br>Dacă nu pornește: 1) apăsați „Rulează sarcinile acum” ca să vedeți că aplicația le poate executa; 2) în cPanel folosiți comanda de mai sus exact așa, cu calea completă către PHP;
            3) după 10 minute deschideți <code>storage/logs/cron.log</code>: dacă fișierul lipsește, sarcina nu este programată; dacă are o eroare, ea spune cauza. Aplicația cere PHP 8.2 sau mai nou și în cron.
            @endif
        </div>
        <div class="c"><h3>Schimb cu 1C</h3>
            Adaptor activ: <strong>{{ $onec }}</strong> ·
            @if ($onecVerified)<span class="ok">conectare reală verificată</span>@else<span class="bad">conectarea la 1C real NU este verificată</span> (devine „verificată” numai după un schimb complet validat de contabilă)@endif
            <table>
                <tr><th>Flux</th><th>Ultima reușită</th><th>Ultima încercare</th><th>Eroare</th></tr>
                @forelse ($streams as $s)<tr><td>{{ $s->stream }}</td><td>{{ $f($s->last_success_at) }}</td><td>{{ $f($s->last_attempt_at) }}</td><td class="{{ $s->last_error ? 'bad' : '' }}">{{ $s->last_error ?: '—' }}</td></tr>
                @empty<tr><td colspan="4">Nicio sincronizare rulată încă.</td></tr>@endforelse
            </table>
            @if ($exchangeOpen->count())<h3 style="margin-top:10px">Schimburi care cer intervenție</h3>
                <table>@foreach ($exchangeOpen as $x)<tr><td>{{ $f($x->updated_at) }}</td><td>{{ $x->entity }} {{ $x->idempotency_key }}</td><td class="bad">{{ $x->status }}</td><td>{{ $x->error }}</td><td>responsabil: {{ ['accounting' => 'contabilitate', 'admin' => 'administrator', '1c_specialist' => 'specialist 1C'][$x->owner] ?? '—' }}</td></tr>@endforeach</table>@endif
        </div>
        <div class="c"><h3>Copii de siguranță</h3>
            <table><tr><th>Copie</th><th>Versiune</th><th>Creată</th></tr>
            @forelse ($backups as $b)<tr><td style="font-family:monospace">{{ $b['name'] }}</td><td>{{ $b['version'] }}</td><td>{{ $f($b['created_at']) }}</td></tr>
            @empty<tr><td colspan="3">Nicio copie. Faceți una înainte de orice modificare importantă.</td></tr>@endforelse</table>
            <p style="color:#737373;margin-top:8px">Copiile stau în <code>storage/app/backups</code> (în afara directorului public). Descărcați-le periodic din cPanel → File Manager; o copie păstrată numai pe același server nu protejează la pierderea serverului.</p>
        </div>
    </div>
</x-filament-panels::page>
