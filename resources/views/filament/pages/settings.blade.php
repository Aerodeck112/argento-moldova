<x-filament-panels::page>
    <form wire:submit="save" style="display:grid;gap:24px">
        {{ $this->form }}
        <div><x-filament::button type="submit">Salvează setările</x-filament::button></div>
    </form>
    <x-filament-actions::modals />
</x-filament-panels::page>
