@php
    use Aureus\SaasManager\Services\TableColumnManagerService;

    $tenantId = TableColumnManagerService::resolveCurrentTenantId();
    $isBase = TableColumnManagerService::isBaseCompany($tenantId);
    $component = app()->bound('saas.activeTableComponent')
        ? app('saas.activeTableComponent')
        : app('livewire')->current();
@endphp

@if (! request()->is('super-admin*') && $component && method_exists($component, 'getTableColumnsSessionKey'))
    <template id="saas-default-col-tpl">
        <div id="saas-default-col-actions" style="display:inline-flex; align-items:center; flex-wrap:wrap; gap:0.4rem;">
            <x-filament::button
                type="button"
                color="gray"
                size="sm"
                outlined
                icon="heroicon-o-arrow-path"
                title="Aplicar el orden de columnas definido por default en SuperAdmin"
                onclick="window.__saasApplyGlobalDefault && window.__saasApplyGlobalDefault(this)"
            >
                Default
            </x-filament::button>

            @if ($isBase)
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
                        Fijar
                    </x-filament::button>
                </form>
            @endif
        </div>
    </template>

    <script>
        (function () {
            window.__saasApplyGlobalDefault = function (btn) {
                const lwEl = btn.closest('[wire\\:id]');
                const lwId = lwEl ? lwEl.getAttribute('wire:id') : null;
                if (lwId && window.Livewire && typeof window.Livewire.find === 'function') {
                    const comp = window.Livewire.find(lwId);
                    if (comp && typeof comp.call === 'function') {
                        comp.call('resetTableColumnManager');
                        return;
                    }
                }
                const resetLink = document.querySelector('.fi-ta-col-manager-header button, .fi-ta-col-manager-header a');
                if (resetLink) resetLink.click();
            };

            const TWO_COL_THRESHOLD = 12;

            function applyAdaptiveColGrid() {
                document.querySelectorAll('.fi-ta-col-manager').forEach((mgr) => {
                    const panel = mgr.closest('.fi-dropdown-panel');
                    const containers = mgr.querySelectorAll('.fi-ta-col-manager-items, .fi-ta-col-manager-group-items');
                    let maxItems = 0;

                    containers.forEach((el) => {
                        const count = el.querySelectorAll('.fi-ta-col-manager-item').length;
                        if (count > maxItems) maxItems = count;
                    });

                    const useTwoCols = maxItems > TWO_COL_THRESHOLD;
                    const colsValue = useTwoCols ? '2' : '1';

                    if (panel) {
                        panel.setAttribute('data-saas-cols', colsValue);
                        panel.style.setProperty('width', 'max-content', 'important');
                        panel.style.setProperty('min-width', useTwoCols ? '390px' : '240px', 'important');
                        panel.style.setProperty('max-width', useTwoCols ? 'min(94vw, 520px)' : 'min(94vw, 360px)', 'important');
                    }

                    containers.forEach((el) => {
                        el.style.setProperty('display', 'grid', 'important');
                        el.style.setProperty(
                            'grid-template-columns',
                            useTwoCols ? 'repeat(2, minmax(150px, 1fr))' : 'minmax(180px, 1fr)',
                            'important'
                        );
                        el.style.setProperty('grid-auto-flow', 'row', 'important');
                        el.style.setProperty('columns', 'unset', 'important');
                        el.style.setProperty('column-count', 'unset', 'important');
                        el.style.setProperty('column-gap', '1.25rem', 'important');
                        el.style.setProperty('row-gap', '0.4rem', 'important');
                    });
                });
            }

            function mountSaasDefaultBtn() {
                applyAdaptiveColGrid();
                document.querySelectorAll('.fi-ta-col-manager-header button, .fi-ta-col-manager-header a').forEach((btn) => {
                    const label = btn.querySelector('.fi-btn-label, .fi-link-label') || btn;
                    if (label && label.textContent && label.textContent.trim().toLowerCase() === 'resetear las columnas') {
                        label.textContent = 'Resetear';
                    }
                });
                const tpl = document.getElementById('saas-default-col-tpl');
                const actionsCtn = document.querySelector('.fi-ta-col-manager-actions-ctn');
                if (actionsCtn) {
                    actionsCtn.style.display = 'flex';
                    actionsCtn.style.flexWrap = 'nowrap';
                    actionsCtn.style.alignItems = 'center';
                    actionsCtn.style.gap = '0.35rem';
                    actionsCtn.querySelectorAll('button').forEach((btn) => {
                        const label = btn.querySelector('.fi-btn-label') || btn;
                        if (label && label.textContent && label.textContent.trim() === 'Aplicar columnas') {
                            label.textContent = 'Aplicar';
                        }
                    });
                }
                if (tpl && actionsCtn && !actionsCtn.querySelector('#saas-default-col-actions')) {
                    actionsCtn.appendChild(tpl.content.cloneNode(true));
                }
            }
            document.addEventListener('DOMContentLoaded', mountSaasDefaultBtn);
            document.addEventListener('livewire:navigated', mountSaasDefaultBtn);
            document.addEventListener('click', (e) => {
                if (e.target && e.target.closest && e.target.closest('.fi-ta-col-manager-dropdown')) {
                    setTimeout(mountSaasDefaultBtn, 30);
                    setTimeout(mountSaasDefaultBtn, 140);
                }
            });
            document.addEventListener('livewire:initialized', function () {
                if (window.Livewire && Livewire.hook) {
                    Livewire.hook('morph.updated', () => setTimeout(mountSaasDefaultBtn, 10));
                }
            });
            setTimeout(mountSaasDefaultBtn, 50);
        })();
    </script>
@endif
