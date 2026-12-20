<x-filament-panels::page>
    <div style="padding:12px 16px;border-radius:8px;border:1px solid #d4d4d4;background:#fafafa;font-size:14px;line-height:1.6">
        <strong>Acum pe site:</strong>
        Solicită o ofertă · WhatsApp: {{ $ch['whatsapp'] ? 'da' : 'nesetat' }} · Telefon: {{ $ch['phoneLabel'] ?: 'nesetat (Setări → Firmă)' }} ·
        Facebook: {{ $ch['facebook'] ? 'da' : 'nesetat' }} · Instagram: {{ $ch['instagram'] ? 'da' : 'nesetat' }}
        @unless($ch['on'])<br><span style="color:#b45309">Butonul este oprit.</span>@endunless
    </div>
    <form wire:submit="save" style="display:grid;gap:24px">
        {{ $this->form }}
        <div><x-filament::button type="submit">Salvează</x-filament::button></div>
    </form>
</x-filament-panels::page>
