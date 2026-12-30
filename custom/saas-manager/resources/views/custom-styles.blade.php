<style>
    /* Logo enmarcado en círculo */
    .fi-topbar img.fi-logo,
    .fi-topbar-start img {
        border-radius: 9999px !important;
        object-fit: cover !important;
        aspect-ratio: 1 / 1 !important;
        width: 2.15rem !important;
        height: 2.15rem !important;
        overflow: hidden !important;
        background-color: transparent;
        padding: 0;
        border: 1px solid rgba(255, 255, 255, 0.14);
        flex-shrink: 0 !important;
    }

    /* Sub-navegación lateral: icono arriba + texto debajo en mayúsculas pequeñas */
    @media (min-width: 768px) {
        .fi-page-sub-navigation-sidebar-ctn {
            width: 6.5rem !important;
            min-width: 6.5rem !important;
            flex-shrink: 0 !important;
            position: static !important;
        }

        .fi-page-sub-navigation-sidebar-ctn:hover .fi-page-sub-navigation-sidebar {
            position: static !important;
            top: auto !important;
            left: auto !important;
            width: 100% !important;
            padding: 0 !important;
            border-radius: 0 !important;
            background-color: transparent !important;
            box-shadow: none !important;
        }

        .fi-page-sub-navigation-sidebar-ctn .fi-sidebar-item-btn {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 0.25rem !important;
            padding: 0.55rem 0.35rem !important;
            text-align: center !important;
            border-radius: 0.5rem !important;
            border: 0 !important;
            border-inline-start: 0 !important;
            border-left: 0 !important;
            transition: background-color 0.15s ease, color 0.15s ease !important;
        }

        .fi-page-sub-navigation-sidebar-ctn .fi-sidebar-item-label {
            display: block !important;
            font-size: 0.6rem !important;
            line-height: 1.15 !important;
            font-weight: 600 !important;
            letter-spacing: 0.02em !important;
            text-transform: uppercase !important;
            white-space: normal !important;
            word-break: normal !important;
            text-align: center !important;
        }

        .fi-page-sub-navigation-sidebar-ctn .fi-sidebar-item-icon {
            width: 1.25rem !important;
            height: 1.25rem !important;
            margin: 0 !important;
            flex-shrink: 0 !important;
        }

        .fi-page-sub-navigation-sidebar-ctn .fi-sidebar-item-badge-ctn,
        .fi-page-sub-navigation-sidebar-ctn .fi-sidebar-group-btn {
            display: none !important;
        }

        .fi-page-sub-navigation-sidebar-ctn .fi-sidebar-item-btn:hover {
            background-color: rgba(255, 255, 255, 0.08) !important;
        }

        html:not(.dark) .fi-page-sub-navigation-sidebar-ctn .fi-sidebar-item-btn:hover {
            background-color: rgba(0, 0, 0, 0.05) !important;
        }
    }

    /* Sidebar principal (Super Admin) en escritorio (lg: 1024px+), preservando drawer nativo en móvil/tablet */
    @media (min-width: 1024px) {
        .fi-main-sidebar {
            width: 6.5rem !important;
            min-width: 6.5rem !important;
            flex-shrink: 0 !important;
        }

        .fi-main-sidebar .fi-sidebar-nav {
            padding-left: 0.5rem !important;
            padding-right: 0.5rem !important;
        }

        .fi-main-sidebar .fi-sidebar-item-btn {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 0.25rem !important;
            padding: 0.55rem 0.35rem !important;
            text-align: center !important;
            border-radius: 0.5rem !important;
            border: 0 !important;
            border-inline-start: 0 !important;
            border-left: 0 !important;
            transition: background-color 0.15s ease, color 0.15s ease !important;
        }

        .fi-main-sidebar .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
            border: 0 !important;
            border-inline-start: 0 !important;
            border-left: 0 !important;
        }

        .fi-main-sidebar .fi-sidebar-item-label {
            display: block !important;
            font-size: 0.6rem !important;
            line-height: 1.15 !important;
            font-weight: 600 !important;
            letter-spacing: 0.02em !important;
            text-transform: uppercase !important;
            white-space: normal !important;
            word-break: normal !important;
            text-align: center !important;
        }

        .fi-main-sidebar .fi-sidebar-item-icon {
            width: 1.25rem !important;
            height: 1.25rem !important;
            margin: 0 !important;
            flex-shrink: 0 !important;
        }

        .fi-main-sidebar .fi-sidebar-item-badge-ctn,
        .fi-main-sidebar .fi-sidebar-group-btn {
            display: none !important;
        }

        .fi-main-sidebar .fi-sidebar-item-btn:hover {
            background-color: rgba(255, 255, 255, 0.08) !important;
        }

        html:not(.dark) .fi-main-sidebar .fi-sidebar-item-btn:hover {
            background-color: rgba(0, 0, 0, 0.05) !important;
        }
    }

    /* Column Manager: la disposición (1 o 2 columnas) y el ancho se gestionan dinámicamente según la cantidad de ítems */
    .fi-ta-col-manager-dropdown .fi-dropdown-panel,
    .fi-ta-col-manager {
        overflow-x: hidden !important;
        block-size: auto !important;
        max-block-size: 80vh !important;
        height: auto !important;
        max-height: 80vh !important;
    }

    .fi-ta-col-manager {
        padding: 0.55rem 0.75rem !important;
        gap: 0.35rem !important;
    }

    .fi-ta-col-manager-items > div {
        break-inside: avoid !important;
        page-break-inside: avoid !important;
        margin-bottom: 0.125rem !important;
    }

    .fi-ta-col-manager-item {
        padding-top: 0.1rem !important;
        padding-bottom: 0.1rem !important;
        font-size: 0.78rem !important;
        line-height: 1.2 !important;
    }

    .fi-ta-col-manager-actions-ctn {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 0.4rem !important;
        margin-top: 0.25rem !important;
        padding-top: 0.45rem !important;
    }

    /* Eliminar doble flecha nativa en selects de Filament */
    select.fi-select-input {
        appearance: none !important;
        -webkit-appearance: none !important;
    }

    /* Tarjetas KPI compactas en una sola fila (solo en Super Admin para no superponer iconos de /admin) */
    @if (request()->is('super-admin*'))
        .fi-wi-stats-overview-stat {
            padding: 0.6rem 1rem !important;
        }

        .fi-wi-stats-overview-stat-content {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 0.75rem !important;
        }

        .fi-wi-stats-overview-stat-value {
            font-size: 1.35rem !important;
            line-height: 1.2 !important;
        }
    @endif

    /* Margen uniforme alrededor del calendario */
    .fi-wi-full-calendar .fi-section-content,
    .fi-wi-full-calendar .fi-section-content-ctn {
        padding: 0.75rem !important;
    }

    .fi-wi-full-calendar .fi-section-content > .mb-4:has(> .fi-ac:empty) {
        display: none;
    }

    /* Reservar altura nativa del calendario antes de que Alpine cargue app.js (evita salto de layout) */
    .fi-wi-full-calendar .full-calendar {
        min-height: 535px;
    }

    /* Ajustes tipográficos del calendario sin sobrescribir alturas calculadas por FullCalendar */
    .fc .fc-header-toolbar {
        margin-top: 0 !important;
        margin-bottom: 0.65rem !important;
        flex-wrap: wrap !important;
        gap: 0.5rem !important;
    }

    .fc .fc-toolbar-title {
        font-size: 1.05rem !important;
        font-weight: 600 !important;
    }

    .fc .fc-button {
        padding: 0.25rem 0.6rem !important;
        font-size: 0.78rem !important;
    }

    @media (max-width: 640px) {
        .fi-wi-full-calendar .full-calendar {
            min-height: 360px;
        }
        .fc .fc-toolbar-title {
            font-size: 0.92rem !important;
        }
    }

    .saas-settings-compact-grid > .fi-grid {
        gap: 0.65rem !important;
        align-items: start !important;
    }

    .saas-settings-compact-grid .fi-section-header {
        padding: 0.45rem 0.75rem !important;
    }

    .saas-settings-compact-grid .fi-section-header-heading {
        font-size: 0.8rem !important;
    }

    .saas-settings-compact-grid .fi-section-content {
        padding: 0.45rem 0.75rem !important;
    }

    .saas-settings-compact-grid .fi-fo-checkbox-list {
        gap: 0.2rem !important;
    }

    .saas-settings-compact-grid .fi-fo-checkbox-list-option-label {
        font-size: 0.76rem !important;
        line-height: 1.2 !important;
    }

    @php
        $brandGray = null;
        if (request()->is('super-admin*')) {
            $brandGray = strtolower((string) (\Aureus\SaasManager\Services\BrandingService::getColors()['gray_color'] ?? ''));
        } elseif (class_exists(\Webkul\Support\Settings\BrandSettings::class)) {
            try {
                $brandGray = strtolower((string) app(\Webkul\Support\Settings\BrandSettings::class)->gray_color);
            } catch (\Throwable) {
            }
        }
    @endphp
    @if ($brandGray === '#1e293b')
        html.dark {
            --gray-950: #030509;
            --gray-900: #080c14;
            --gray-800: #101726;
            --gray-500: #94a3b8;
            --gray-400: #cbd5e1;
        }
        html.dark .fi-tabs-item:not(.fi-active) .fi-tabs-item-label,
        html.dark .fi-section-header-description,
        html.dark .fi-fo-field-wrp-helper-text {
            color: #cbd5e1 !important;
        }
    @endif

    @if (! request()->is('super-admin*'))
        @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:dashboard:hide-home'))
            .fi-topbar-item:has(a[href$="/admin"]):not(:has(.fi-topbar-app-name)),
            .fi-dropdown-list-item:has(a[href$="/admin"]) {
                display: none !important;
            }
        @endif
        @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:dashboard:hide-invoice-nav'))
            .fi-topbar-item:has(a[href$="/admin/invoice"]):not(:has(.fi-topbar-app-name)),
            .fi-dropdown-list-item:has(a[href$="/admin/invoice"]) {
                display: none !important;
            }
        @endif
        @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:dashboard:hide-project-nav'))
            .fi-topbar-item:has(a[href*="/admin/project"]):not(:has(.fi-topbar-app-name)),
            .fi-dropdown-list-item:has(a[href*="/admin/project"]) {
                display: none !important;
            }
        @endif
        @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:company:hide-user-invitation'))
            .fi-sc-component:has([id="data.enable_user_invitation"]),
            [data-field-wrapper]:has([id="data.enable_user_invitation"]) {
                display: none !important;
            }
        @endif
        .fi-page-sub-navigation-sidebar .fi-sidebar-group:not(:has(.fi-sidebar-item)) {
            display: none !important;
        }
        @php
            $disabledSlugs = \Aureus\SaasManager\Services\SettingsVisibilityService::getDisabledSlugs();
            $disabledSettings = array_values(array_filter($disabledSlugs, fn ($s) => ! str_starts_with($s, 'nav:')));
            $disabledTopNav = array_values(array_filter($disabledSlugs, fn ($s) => str_starts_with($s, 'nav:')));
            $notDisabled = collect($disabledSettings)
                ->map(fn ($s) => ':not([href$="/admin/settings/' . $s . '"])')
                ->implode('');
            $topNavMap = [
                'nav:roles' => ['/admin/shield/roles', '/admin/roles'],
                'nav:companies' => ['/admin/companies'],
                'nav:teams' => ['/admin/teams'],
                'nav:fields' => ['/admin/fields'],
                'nav:sequences' => ['/admin/sequences'],
            ];
        @endphp
        @if (! empty($disabledSettings))
            .fi-page-sub-navigation-sidebar .fi-sidebar-group:not(:has(.fi-sidebar-item a{!! $notDisabled !!})) {
                display: none !important;
            }
            @foreach ($disabledSettings as $disabledSlug)
                .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/settings/{{ $disabledSlug }}"]) {
                    display: none !important;
                }
            @endforeach
        @endif
        @foreach ($disabledTopNav as $navKey)
            @foreach ($topNavMap[$navKey] ?? [] as $navPath)
                .fi-topbar-item:has(a[href$="{{ $navPath }}"]):not(:has(.fi-topbar-app-name)),
                .fi-dropdown-list-item:has(a[href$="{{ $navPath }}"]) {
                    display: none !important;
                }
            @endforeach
        @endforeach
    @endif

    @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:contacts:cards'))
        .saas-retail-contact-cards .fi-ta-record {
            position: relative !important;
        }
        .saas-retail-contact-cards .fi-ta-record-content-ctn .fi-ta-actions {
            position: absolute !important;
            top: 0.7rem !important;
            right: 0.65rem !important;
            margin-top: 0 !important;
        }
        .saas-retail-contact-cards .fi-ta-header-toolbar .fi-ta-sorting-settings {
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            margin-inline-end: auto !important;
        }
    @endif

    @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:contacts:hide-config'))
        .fi-topbar-item:has(a[href*="/admin/contact/configurations"]),
        .fi-dropdown-list-item:has(a[href*="/admin/contact/configurations"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/contact/configurations/titles"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/contact/configurations/industries"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/contact/configurations/banks"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/contact/configurations/bank-accounts"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/bank-accounts"]),
        .fi-sc-tabs .fi-tabs-item:has(a[href$="/bank-accounts"]) {
            display: none !important;
        }
    @endif

    @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:inventory:hide-settings'))
        .fi-topbar-item:has(a[href*="/admin/inventory/settings"]),
        .fi-dropdown-list-item:has(a[href*="/admin/inventory/settings"]) {
            display: none !important;
        }
    @endif

    @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:inventory:operations'))
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/operations/dropships"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/operations/operations"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/operations/replenishments"]) {
            display: none !important;
        }
    @endif

    @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:inventory:products'))
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/products/packages"]),
        .fi-sc-tabs .fi-tabs-item:has(a[href*="/bills-of-materials"]) {
            display: none !important;
        }
    @endif

    /* Ocultar módulos Facturas y Ayuda del menú principal y selector de apps (sin desinstalar tablas base) */
    .fi-app-menu-grid > a.fi-app-menu-item[href*="/admin/invoices"],
    .fi-app-menu-grid > a.fi-app-menu-item[href*="/admin/help"],
    a.fi-app-menu-item[href*="/admin/invoices"],
    a.fi-app-menu-item[href*="/admin/help"],
    .fi-sidebar-item:has(a[href*="/admin/invoices"]),
    .fi-sidebar-group:has(a[href*="/admin/invoices"]),
    .fi-sidebar-item:has(a[href*="/admin/help"]),
    .fi-sidebar-group:has(a[href*="/admin/help"]),
    .fi-topbar-item:has(a[href*="/admin/invoices"]),
    .fi-topbar-item:has(a[href*="/admin/help"]),
    .fi-dropdown-list-item:has(a[href*="/admin/invoices"]),
    .fi-dropdown-list-item:has(a[href*="/admin/help"]),
    a[href$="/admin/invoices"],
    a[href$="/admin/invoices/customers/invoices"],
    a[href$="/admin/help"] {
        display: none !important;
    }

    /* Simplificar menú de Punto de venta: mantener Panel, Cajas, Pedidos, Sesiones, Pagos, Clientes, Productos, Puntos de venta y Métodos de pago */
    .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href*="/point-of-sale/configurations/floors"]),
    .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href*="/point-of-sale/configurations/notes"]),
    .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href*="/point-of-sale/configurations/bills"]),
    .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href*="/point-of-sale/configurations/categories"]),
    .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href*="/point-of-sale/configurations/attributes"]),
    .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href*="/point-of-sale/configurations/taxes"]),
    .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href*="/point-of-sale/orders/printers"]),
    .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href*="/point-of-sale/products/price-lists"]),
    .fi-topbar-item:has(a[href*="/point-of-sale/settings"]),
    .fi-dropdown-list-item:has(a[href*="/point-of-sale/settings"]),
    li:has(> a[href*="/point-of-sale/configurations/floors"]),
    li:has(> a[href*="/point-of-sale/configurations/notes"]),
    li:has(> a[href*="/point-of-sale/configurations/bills"]),
    li:has(> a[href*="/point-of-sale/configurations/categories"]),
    li:has(> a[href*="/point-of-sale/configurations/attributes"]),
    li:has(> a[href*="/point-of-sale/configurations/taxes"]),
    li:has(> a[href*="/point-of-sale/orders/printers"]),
    li:has(> a[href*="/point-of-sale/products/price-lists"]) {
        display: none !important;
    }

    @if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:inventory:configs'))
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/locations"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/warehouses"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/operation-types"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/routes"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/rules"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/putaway-rules"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/storage-categories"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/package-types"]),
        .fi-page-sub-navigation-sidebar .fi-sidebar-item:has(a[href$="/admin/inventory/configurations/packagings"]) {
            display: none !important;
        }
    @endif
</style>

@if (\Aureus\SaasManager\Services\SettingsVisibilityService::isRetailEnabled('retail:contacts:cards'))
    <script>
        (function () {
            function moveContactSortToToolbar() {
                document.querySelectorAll('.saas-retail-contact-cards').forEach(function (root) {
                    var toolbar = root.querySelector('.fi-ta-header-toolbar');
                    var sorting = root.querySelector('.fi-ta-sorting-settings');
                    if (toolbar && sorting && !toolbar.contains(sorting)) {
                        toolbar.insertBefore(sorting, toolbar.firstChild);
                    }
                });
            }
            document.addEventListener('DOMContentLoaded', moveContactSortToToolbar);
            document.addEventListener('livewire:navigated', moveContactSortToToolbar);
            document.addEventListener('livewire:init', function () {
                if (window.Livewire && typeof window.Livewire.hook === 'function') {
                    window.Livewire.hook('morph.updated', function () {
                        setTimeout(moveContactSortToToolbar, 0);
                    });
                }
            });
            setTimeout(moveContactSortToToolbar, 50);
        })();
    </script>
@endif
