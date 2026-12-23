<x-filament-panels::page>
    <style>
        .inv-ov-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.9rem;
        }
        .inv-ov-links {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.9rem;
        }
        .inv-ov-panels {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.9rem;
        }
        .inv-ov-panel {
            display: flex !important;
            flex-direction: column !important;
        }
        .inv-ov-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.85rem 1.25rem !important;
        }
        .inv-ov-panel-head h3 {
            font-size: 0.92rem !important;
            font-weight: 700 !important;
            line-height: 1.35 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.045em !important;
            margin: 0 !important;
        }
        .inv-ov-kpi-card {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 1.05rem 1.2rem;
            text-decoration: none;
        }
        .inv-ov-kpi-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 0.75rem;
            flex-shrink: 0;
        }
        .inv-ov-kpi-icon.is-products {
            background: rgba(59, 130, 246, 0.14);
            color: #3b82f6;
            box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.25);
        }
        .inv-ov-kpi-icon.is-units {
            background: rgba(14, 165, 233, 0.14);
            color: #0ea5e9;
            box-shadow: inset 0 0 0 1px rgba(14, 165, 233, 0.25);
        }
        .inv-ov-kpi-icon.is-value {
            background: rgba(16, 185, 129, 0.14);
            color: #10b981;
            box-shadow: inset 0 0 0 1px rgba(16, 185, 129, 0.25);
        }
        .inv-ov-kpi-icon.is-alert {
            background: rgba(245, 158, 11, 0.14);
            color: #f59e0b;
            box-shadow: inset 0 0 0 1px rgba(245, 158, 11, 0.25);
        }
        .inv-ov-kpi-icon.is-ok {
            background: rgba(16, 185, 129, 0.14);
            color: #10b981;
            box-shadow: inset 0 0 0 1px rgba(16, 185, 129, 0.25);
        }
        .inv-ov-link-box {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.9rem 1.15rem;
            text-decoration: none;
            transition: border-color 0.15s ease;
        }
        .inv-ov-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.35rem;
            height: 2.35rem;
            border-radius: 0.65rem;
            background: rgba(59, 130, 246, 0.14);
            color: #3b82f6;
            box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.25);
            flex-shrink: 0;
        }
        .inv-ov-table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .fi-ta-table.inv-ov-table thead th,
        .fi-ta-table.inv-ov-table tbody td.fi-ta-cell {
            padding-top: 0.52rem !important;
            padding-bottom: 0.52rem !important;
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
            font-size: 0.84rem;
            vertical-align: middle;
        }
        .fi-ta-table.inv-ov-table thead tr > th:first-child,
        .fi-ta-table.inv-ov-table tbody tr > td.fi-ta-cell:first-child {
            padding-left: 1.25rem !important;
        }
        .fi-ta-table.inv-ov-table thead tr > th:last-child,
        .fi-ta-table.inv-ov-table tbody tr > td.fi-ta-cell:last-child {
            padding-right: 1.25rem !important;
        }
        .fi-ta-table.inv-ov-table th.is-center,
        .fi-ta-table.inv-ov-table td.is-center {
            text-align: center;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        @media (max-width: 1023px) {
            .inv-ov-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .inv-ov-panels {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 639px) {
            .inv-ov-kpis,
            .inv-ov-links,
            .inv-ov-panels {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="space-y-4">
        {{-- 4 KPIs con el mismo estilo visual del Panel de control --}}
        <div class="inv-ov-kpis">
            <a href="{{ url('/admin/inventory/products/products') }}" class="fi-section inv-ov-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                <div class="inv-ov-kpi-icon is-products">
                    <x-filament::icon icon="heroicon-o-cube" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="text-xl font-bold leading-tight tabular-nums text-gray-950 dark:text-white">{{ $totalProducts }}</div>
                    <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Productos activos</div>
                </div>
            </a>

            <a href="{{ url('/admin/inventory/reporting/quantities?activeTableView=with_stock') }}" class="fi-section inv-ov-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                <div class="inv-ov-kpi-icon is-units">
                    <x-filament::icon icon="heroicon-o-archive-box" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="text-xl font-bold leading-tight tabular-nums text-gray-950 dark:text-white">{{ $totalUnits }}</div>
                    <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Unidades en stock</div>
                </div>
            </a>

            <a href="{{ url('/admin/inventory/reporting/quantities') }}" class="fi-section inv-ov-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                <div class="inv-ov-kpi-icon is-value">
                    <x-filament::icon icon="heroicon-o-banknotes" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="text-xl font-bold leading-tight tabular-nums text-gray-950 dark:text-white">{{ $currencySymbol }} {{ $totalCost }}</div>
                    <div class="mt-0.5 text-xs font-medium tabular-nums text-gray-500 dark:text-gray-400">Venta pot.: {{ $currencySymbol }} {{ $totalSale }}</div>
                </div>
            </a>

            <a href="{{ url('/admin/inventory/reporting/quantities?activeTableView=low_stock') }}" class="fi-section inv-ov-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                <div class="inv-ov-kpi-icon {{ $alertCount > 0 ? 'is-alert' : 'is-ok' }}">
                    <x-filament::icon :icon="$alertCount > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle'" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="text-xl font-bold leading-tight tabular-nums {{ $alertCount > 0 ? 'text-warning-600 dark:text-warning-400' : 'text-success-600 dark:text-success-400' }}">{{ $alertCount }}</div>
                    <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Por reponer</div>
                </div>
            </a>
        </div>

        {{-- 3 Accesos rápidos --}}
        <div class="inv-ov-links">
            @foreach ($links as $link)
                <a href="{{ $link['url'] }}" class="fi-section inv-ov-link-box rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                    <span class="inv-ov-icon">
                        <x-filament::icon :icon="$link['icon']" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-gray-950 dark:text-white">{{ $link['label'] }}</div>
                        <div class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $link['desc'] }}</div>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- 2 Listas con el mismo formato del Panel de control --}}
        <div class="inv-ov-panels">
            {{-- Por reponer --}}
            <div class="fi-ta-ctn inv-ov-panel overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="inv-ov-panel-head">
                    <h3 class="text-gray-950 dark:text-white">Por reponer</h3>
                    <a href="{{ url('/admin/inventory/reporting/quantities?activeTableView=low_stock') }}" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">
                        Ver todo
                    </a>
                </div>

                @if (empty($lowStockTop))
                    <div class="px-5 py-8 text-center text-xs text-gray-500 dark:text-gray-400">
                        Todo tu stock está por encima de 5 unidades.
                    </div>
                @else
                    <div class="inv-ov-table-wrap">
                        <table class="fi-ta-table inv-ov-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                            <thead class="bg-gray-50 dark:bg-white/5">
                                <tr>
                                    <th class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Producto</th>
                                    <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Cod</th>
                                    <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Disp.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                                @foreach ($lowStockTop as $item)
                                    <tr class="fi-ta-row transition duration-75 hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="fi-ta-cell">
                                            <a href="{{ $item['url'] }}" class="font-medium text-gray-950 hover:text-primary-600 hover:underline dark:text-white dark:hover:text-primary-400">
                                                {{ \Illuminate\Support\Str::limit($item['name'], 38) }}
                                            </a>
                                        </td>
                                        <td class="fi-ta-cell is-center text-gray-500 dark:text-gray-400">{{ $item['reference'] }}</td>
                                        <td class="fi-ta-cell is-center">
                                            <x-filament::badge :color="$item['qty'] <= 0 ? 'danger' : 'warning'" size="sm">
                                                {{ $item['qty_clean'] }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Últimos movimientos --}}
            <div class="fi-ta-ctn inv-ov-panel overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="inv-ov-panel-head">
                    <h3 class="text-gray-950 dark:text-white">Últimos movimientos</h3>
                    <a href="{{ url('/admin/inventory/reporting/moves') }}" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">
                        Ver todo
                    </a>
                </div>

                @if (empty($recentMoves))
                    <div class="px-5 py-8 text-center text-xs text-gray-500 dark:text-gray-400">
                        Aún no hay movimientos registrados.
                    </div>
                @else
                    <div class="inv-ov-table-wrap">
                        <table class="fi-ta-table inv-ov-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                            <thead class="bg-gray-50 dark:bg-white/5">
                                <tr>
                                    <th class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha</th>
                                    <th class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Producto</th>
                                    <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tipo</th>
                                    <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Cant.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                                @foreach ($recentMoves as $move)
                                    <tr class="fi-ta-row transition duration-75 hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="fi-ta-cell text-xs text-gray-500 dark:text-gray-400">{{ $move['date'] }}</td>
                                        <td class="fi-ta-cell text-gray-950 dark:text-white">{{ \Illuminate\Support\Str::limit($move['product'], 46) }}</td>
                                        <td class="fi-ta-cell is-center">
                                            @php
                                                $badgeColor = match ($move['tone']) {
                                                    'ok' => 'success',
                                                    'zero' => 'danger',
                                                    default => 'gray',
                                                };
                                            @endphp
                                            <x-filament::badge :color="$badgeColor" size="sm">
                                                {{ $move['type'] }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="fi-ta-cell is-center font-semibold text-gray-950 dark:text-white">{{ $move['qty'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
