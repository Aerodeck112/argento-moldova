<x-filament-panels::page>
    @if(! $enabled)
    <div style="padding:14px 16px;border-radius:8px;border:1px solid #f59e0b;background:#fffbeb;font-size:14px;line-height:1.5">
        Prospectarea AI este oprită. Intrați în <a href="{{ \App\Filament\Pages\AiSettings::getUrl() }}" style="text-decoration:underline;font-weight:600">Sistem → Asistent AI</a>, salvați cheia Claude API și activați „Prospectare AI”.
    </div>
    @endif
    <div style="padding:12px 16px;border-radius:8px;border:1px solid #d4d4d4;background:#fafafa;font-size:14px;line-height:1.55">
        <strong>Cum funcționează.</strong> AI caută pe web, în surse publice, firme dintr-un raion și un sector și le salvează în Radar împreună cu pagina din care provin datele. Firmele intră ca <strong>neverificate</strong>: verificați-le înainte de a le aloca unui agent sau de a le adăuga în lista de email. Căutarea nu trimite nimic firmelor găsite.
        <br>În coadă: <strong>{{ $queued }}</strong>@if($running) · în lucru: <strong>{{ $running->district }} / {{ $sectors[$running->sector] ?? $running->sector }}</strong>@endif
        · căutări în total: {{ (int) $totals->n }} · firme adăugate: <strong>{{ (int) $totals->added }}</strong> · duplicate evitate: {{ (int) $totals->dup }} · de verificat: <strong>{{ $unverified }}</strong>
        · consum: {{ number_format((int) $totals->i, 0, ',', '.') }} tokeni citiți, {{ number_format((int) $totals->o, 0, ',', '.') }} scriși
    </div>
    <x-filament::section heading="Căutări">
        @if($searches->isEmpty())
            <p style="font-size:14px;color:#666;margin:0">Nicio căutare încă. Apăsați „Caută firme cu AI”.</p>
        @else
        <div style="overflow-x:auto" wire:poll.30s><table style="width:100%;font-size:13px;border-collapse:collapse">
            <thead><tr style="text-align:left"><th style="padding:6px 8px">Raion</th><th style="padding:6px 8px">Sector</th><th style="padding:6px 8px">Stare</th><th style="padding:6px 8px;text-align:right">Adăugate</th><th style="padding:6px 8px;text-align:right">Duplicate</th><th style="padding:6px 8px;text-align:right">Respinse</th><th style="padding:6px 8px">Rezumatul AI / eroare</th><th style="padding:6px 8px">Încheiată</th></tr></thead>
            <tbody>@foreach($searches as $s)
                <tr style="border-top:1px solid #e5e5e5;vertical-align:top">
                    <td style="padding:6px 8px;white-space:nowrap">{{ $s->district }}</td>
                    <td style="padding:6px 8px">{{ $sectors[$s->sector] ?? $s->sector }}</td>
                    <td style="padding:6px 8px;white-space:nowrap;font-weight:600;color:{{ ['done' => '#15803d', 'failed' => '#b91c1c', 'running' => '#b45309'][$s->status] ?? '#525252' }}">{{ \App\Models\ProspectSearch::STATUSES[$s->status] ?? $s->status }}</td>
                    <td style="padding:6px 8px;text-align:right">{{ $s->added }}</td>
                    <td style="padding:6px 8px;text-align:right">{{ $s->duplicates }}</td>
                    <td style="padding:6px 8px;text-align:right">{{ $s->rejected }}</td>
                    <td style="padding:6px 8px;max-width:460px;white-space:pre-line">{{ $s->error ? 'Eroare: '.$s->error : Str::limit((string) $s->summary, 400) }}</td>
                    <td style="padding:6px 8px;white-space:nowrap">{{ $s->finished_at?->format('d.m H:i') }}</td>
                </tr>
            @endforeach</tbody>
        </table></div>
        @endif
    </x-filament::section>
    <x-filament-actions::modals />
</x-filament-panels::page>
