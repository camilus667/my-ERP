@php
    use Aureus\SaasManager\Services\TableColumnManagerService;

    $tenantId = TableColumnManagerService::resolveCurrentTenantId();
    $isBase = TableColumnManagerService::isBaseCompany($tenantId);
    $component = app()->bound('saas.activeTableComponent')
        ? app('saas.activeTableComponent')
        : app('livewire')->current();
@endphp

@if (! request()->is('super-admin*') && $isBase && $component && method_exists($component, 'getTableColumnsSessionKey'))
    <template id="saas-default-col-tpl">
        <form id="saas-default-col-form" method="POST" action="{{ route('saas.tables.set-global-default') }}" style="display:inline-flex;">
            @csrf
            <input type="hidden" name="table_key" value="{{ get_class($component) }}">
            <input type="hidden" name="session_key" value="{{ $component->getTableColumnsSessionKey() }}">
            <input type="hidden" name="reordered_key" value="{{ $component->getHasReorderedTableColumnsSessionKey() }}">
            <input type="hidden" name="table_label" value="{{ method_exists($component, 'getTitle') ? $component->getTitle() : class_basename($component) }}">
            <x-filament::button
                type="submit"
                color="gray"
                size="sm"
                outlined
                icon="heroicon-o-star"
                title="Fijar las columnas aplicadas como Default Global (Empresa Base)"
            >
                Fijar como Default
            </x-filament::button>
        </form>
    </template>

    <script>
        (function () {
            function mountSaasDefaultBtn() {
                const tpl = document.getElementById('saas-default-col-tpl');
                const actionsCtn = document.querySelector('.fi-ta-col-manager-actions-ctn');
                if (tpl && actionsCtn && !actionsCtn.querySelector('#saas-default-col-form')) {
                    actionsCtn.appendChild(tpl.content.cloneNode(true));
                }
            }
            document.addEventListener('DOMContentLoaded', mountSaasDefaultBtn);
            document.addEventListener('livewire:navigated', mountSaasDefaultBtn);
            document.addEventListener('livewire:initialized', function () {
                if (window.Livewire && Livewire.hook) {
                    Livewire.hook('morph.updated', () => setTimeout(mountSaasDefaultBtn, 10));
                }
            });
            setTimeout(mountSaasDefaultBtn, 50);
        })();
    </script>
@endif
