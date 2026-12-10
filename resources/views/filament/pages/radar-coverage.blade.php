<x-filament-panels::page>
    @php $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d.m.Y') : '—'; @endphp
    <style>.rc{display:grid;gap:16px;font-size:14px}.rc .c{border:1px solid rgba(120,120,120,.3);border-radius:10px;padding:14px;overflow-x:auto}.rc h3{font-weight:700;margin:0 0 8px}.rc table{border-collapse:collapse;width:100%}.rc td,.rc th{padding:5px 12px 5px 0;text-align:left;vertical-align:top;border-top:1px solid rgba(120,120,120,.2)}.rc th{border-top:0}.rc .zero{opacity:.55}.rc .n{text-align:right}.rc select{border:1px solid rgba(120,120,120,.5);border-radius:6px;padding:4px 28px 4px 8px;background-color:transparent}</style>
    <div class="rc">
        <div class="c"><h3>Surse de date</h3>
            <p>Radar lucrează numai cu fișiere proprii (CSV / XLSX) și cu prospecții adăugați de agenți. Nu este conectat la nicio sursă externă: conectorii către registre sau directoare se adaugă după ce beneficiarul obține dreptul de reutilizare. Radar nu trimite nicio comunicare către firmele din listă.</p>
            <table><tr><th>Sursă</th><th class="n">Prospecți</th><th>Ultima verificare la sursă</th></tr>
                @forelse($bySource as $s)<tr><td>{{ $s->source }}</td><td class="n">{{ $s->n }}</td><td>{{ $d($s->verified) }}</td></tr>@empty<tr><td colspan="3">Niciun prospect încă.</td></tr>@endforelse</table>
        </div>
        <div class="c"><h3>Parcurs</h3>
            <table><tr>@foreach($funnel as $label => $n)<th>{{ $label }}</th>@endforeach</tr><tr>@foreach($funnel as $n)<td><strong style="font-size:18px">{{ $n }}</strong></td>@endforeach</tr></table>
            <p style="margin-top:8px;opacity:.75">„Deveniți clienți” numără prospecții legați de o firmă din evidență; legătura se face în fișa prospectului.</p>
        </div>
        <div class="c"><h3>Acoperire pe raioane</h3>
            <p><label>Sector: <select wire:model.live="sector"><option value="">toate</option>@foreach($sectors as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label></p>
            <table><tr><th>Raion / municipiu</th><th class="n">Prospecți</th><th class="n">Localități</th><th class="n">Nealocați</th><th class="n">Alocați</th><th>Ultima verificare</th></tr>
                @foreach($coverage as $r)<tr class="{{ $r['count'] === 0 ? 'zero' : '' }}"><td>{{ $r['district'] }}</td><td class="n">{{ $r['count'] ?: 'fără date' }}</td><td class="n">{{ $r['localities'] ?: '' }}</td><td class="n">{{ $r['count'] ? $r['new'] : '' }}</td><td class="n">{{ $r['count'] ? $r['assigned'] : '' }}</td><td>{{ $r['count'] ? $d($r['verified']) : '' }}</td></tr>@endforeach</table>
        </div>
        <div class="c"><h3>Importuri</h3>
            <table><tr><th>Data</th><th>Fișier</th><th>Sursă și drept de reutilizare</th><th class="n">Rânduri</th><th class="n">Adăugate</th><th class="n">Duplicate</th><th class="n">Invalide</th><th>De către</th></tr>
                @forelse($imports as $i)<tr><td>{{ $i->created_at->timezone('Europe/Chisinau')->format('d.m.Y H:i') }}</td><td>{{ $i->filename }}</td><td>{{ $i->source }}<br><span style="opacity:.75">{{ $i->license_note }}</span></td><td class="n">{{ $i->rows_total }}</td><td class="n">{{ $i->rows_created }}</td><td class="n">{{ $i->rows_duplicate }}</td><td class="n">{{ $i->rows_invalid }}</td><td>{{ $i->user?->name }}</td></tr>
                    @if($i->report)<tr><td></td><td colspan="7"><details><summary>Raport ({{ count($i->report) }} observații)</summary>@foreach(array_slice($i->report, 0, 100) as $line)<div>rând {{ $line['row'] + 1 }}: {{ ['duplicate' => 'duplicat', 'invalid' => 'invalid', 'branch' => 'sucursală păstrată', 'note' => 'observație'][$line['result']] ?? $line['result'] }} — {{ $line['why'] }}</div>@endforeach</details></td></tr>@endif
                @empty<tr><td colspan="8">Niciun import.</td></tr>@endforelse</table>
        </div>
    </div>
</x-filament-panels::page>
