<x-filament-panels::page>
    <form wire:submit="save" style="display:grid;gap:24px">
        {{ $this->form }}
        <div><x-filament::button type="submit">Salvează setările</x-filament::button></div>
    </form>
    <x-filament::section heading="Conversații de pe site">
        <p style="font-size:14px;margin:0 0 12px">Astăzi: <strong>{{ $today }}</strong> mesaje · ultimele 30 de zile: <strong>{{ $month }}</strong> mesaje, {{ number_format((int) $tokens->i, 0, ',', '.') }} tokeni citiți și {{ number_format((int) $tokens->o, 0, ',', '.') }} scriși · fără răspuns normal: {{ $failed }}</p>
        @if($last->isEmpty())
            <p style="font-size:14px;color:#666;margin:0">Nicio conversație încă.</p>
        @else
        <div style="overflow-x:auto"><table style="width:100%;font-size:13px;border-collapse:collapse">
            <thead><tr style="text-align:left"><th style="padding:6px 8px">Când</th><th style="padding:6px 8px">Întrebare</th><th style="padding:6px 8px">Răspuns</th><th style="padding:6px 8px">Rezultat</th></tr></thead>
            <tbody>@foreach($last as $l)<tr style="border-top:1px solid #e5e5e5;vertical-align:top"><td style="padding:6px 8px;white-space:nowrap">{{ $l->created_at?->format('d.m H:i') }}</td><td style="padding:6px 8px;max-width:280px">{{ Str::limit($l->question, 200) }}</td><td style="padding:6px 8px;max-width:420px">{{ Str::limit($l->answer, 300) }}</td><td style="padding:6px 8px">{{ $l->outcome }}@if($l->tools) · {{ implode(', ', array_unique($l->tools)) }}@endif</td></tr>@endforeach</tbody>
        </table></div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
