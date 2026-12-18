<x-filament-panels::page>
    <div style="padding:12px 16px;border-radius:8px;border:1px solid #d4d4d4;background:#fafafa;font-size:14px;line-height:1.5">
        <strong>Acum:</strong>
        @if($mailer === 'smtp' && $host) emailurile pleacă prin SMTP ({{ $host }}) @else emailurile pleacă prin serviciul de email al găzduirii ({{ $mailer }}) @endif
        de la <strong>{{ $from ?: 'adresă nesetată' }}</strong>.
        @if($staging)<br><span style="color:#b45309">Site-ul este în staging: emailurile către clienți nu sunt expediate. Doar emailul de probă de pe această pagină pleacă.</span>@endif
    </div>
    <form wire:submit="save" style="display:grid;gap:24px">
        {{ $this->form }}
        <div><x-filament::button type="submit">Salvează setările</x-filament::button></div>
    </form>
    <x-filament-actions::modals />
</x-filament-panels::page>
