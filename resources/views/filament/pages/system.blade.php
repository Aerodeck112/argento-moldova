<x-filament-panels::page>
    @php $f = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone('Europe/Chisinau')->format('d.m.Y H:i') : 'niciodată'; @endphp
    <style>.sy{display:grid;gap:16px;font-size:14px}.sy .c{border:1px solid rgba(120,120,120,.3);border-radius:10px;padding:14px}.sy h3{font-weight:700;margin:0 0 8px}.sy td,.sy th{padding:5px 10px 5px 0;text-align:left;vertical-align:top}.sy .bad{color:#b91c1c;font-weight:700}.sy .ok{color:#166534;font-weight:700}</style>
    <div class="sy">
        <div class="c"><h3>Aplicație</h3>
            Versiune <strong>{{ $version }}</strong> · PHP {{ $php }} ·
            @if ($staging)<span class="bad">MOD DE PROBĂ: neindexat, e-mailurile nu sunt expediate</span>@else<span class="ok">LIVE</span> · e-mail prin {{ $mailer }}, expeditor {{ $mailFrom ?: 'nesetat' }}@endif
            <br>Catalog: <strong>{{ $products }}</strong> produse · imagini valide {{ $mediaOk }} din {{ $mediaAll }}
            <br>Cheia publică de actualizare: @if ($keySet)<span class="ok">configurată</span>@else<span class="bad">lipsește (actualizările sunt respinse)</span>@endif
            <br>Cron: {{ $cronLock ? 'o rulare este în curs' : 'nicio rulare în curs' }} · comanda cPanel (la 5 minute): <code>php {{ base_path('artisan') }} argento:cron</code>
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
