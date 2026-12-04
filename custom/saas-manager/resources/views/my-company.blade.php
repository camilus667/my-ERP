<x-filament-panels::page>
    <form wire:submit="save" class="space-y-3">
        {{ $this->form }}

        @php
            $compactCompany = \Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:company:compact');
        @endphp

        <div class="flex {{ $compactCompany ? 'justify-end lg:hidden' : 'justify-start' }}">
            <x-filament::button type="submit" icon="heroicon-o-check" class="w-full sm:w-auto">
                Guardar
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
