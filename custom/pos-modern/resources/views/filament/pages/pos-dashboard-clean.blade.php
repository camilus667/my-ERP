<x-filament-panels::page>
    <style>
        .pos-db-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .pos-db-header-left {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            min-width: 0;
        }
        .pos-db-header-left h1.fi-header-heading {
            order: 1 !important;
            margin: 0 !important;
        }
        .pos-db-header-sep {
            order: 2 !important;
            padding-left: 0.75rem;
            border-left: 1px solid rgba(148, 163, 184, 0.28);
            white-space: nowrap;
        }
        .pos-db-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.85rem 1.25rem !important;
        }
        .pos-db-panel-head h3 {
            font-size: 0.92rem !important;
            font-weight: 700 !important;
            line-height: 1.35 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.045em !important;
            margin: 0 !important;
        }
        @media (max-width: 639px) {
            .pos-db-header-sep {
                padding-left: 0;
                border-left: none;
            }
        }
        .pos-db-controls {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .pos-db-select {
            height: 2.15rem;
            padding: 0 1.85rem 0 0.7rem;
            border: none;
            cursor: pointer;
        }
        .pos-db-range {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .pos-db-date {
            height: 2.15rem;
            padding: 0 0.55rem;
            border: none;
        }
        .pos-db-refresh {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.15rem;
            height: 2.15rem;
            border: none;
            cursor: pointer;
        }
        .pos-db-pills {
            display: inline-flex;
            padding: 0.25rem;
            border-radius: 0.75rem;
            gap: 0.25rem;
        }
        .pos-db-pill {
            padding: 0.38rem 1rem;
            border-radius: 0.55rem;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            border: none;
        }
        .pos-db-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.9rem;
        }
        .pos-db-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.9rem;
        }
        .pos-db-panel {
            display: flex !important;
            flex-direction: column !important;
            min-height: 0;
        }
        .pos-db-row-1 .pos-db-panel {
            height: 296px;
        }
        .pos-db-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.35) transparent;
        }
        .pos-db-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .pos-db-scroll::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.35);
            border-radius: 9999px;
        }
        .pos-db-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .pos-db-row-2 .pos-db-scroll {
            max-height: 260px;
        }
        .pos-db-row-3 .pos-db-scroll {
            max-height: 320px;
        }
        .pos-db-scroll .fi-ta-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #f9fafb;
        }
        .dark .pos-db-scroll .fi-ta-table thead th {
            background: rgb(24 30 41);
        }
        .pos-db-kpi-card {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 1.05rem 1.2rem;
            text-decoration: none;
        }
        .pos-db-kpi-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 0.75rem;
            flex-shrink: 0;
        }
        .pos-db-kpi-icon.is-revenue {
            background: rgba(16, 185, 129, 0.14);
            color: #10b981;
            box-shadow: inset 0 0 0 1px rgba(16, 185, 129, 0.25);
        }
        .pos-db-kpi-icon.is-orders {
            background: rgba(59, 130, 246, 0.14);
            color: #3b82f6;
            box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.25);
        }
        .pos-db-kpi-icon.is-units {
            background: rgba(14, 165, 233, 0.14);
            color: #0ea5e9;
            box-shadow: inset 0 0 0 1px rgba(14, 165, 233, 0.25);
        }
        .pos-db-kpi-icon.is-alert {
            background: rgba(245, 158, 11, 0.14);
            color: #f59e0b;
            box-shadow: inset 0 0 0 1px rgba(245, 158, 11, 0.25);
        }
        .pos-db-kpi-icon.is-ok {
            background: rgba(16, 185, 129, 0.14);
            color: #10b981;
            box-shadow: inset 0 0 0 1px rgba(16, 185, 129, 0.25);
        }
        .pos-db-chart-body {
            position: relative;
            padding: 1.15rem 1.25rem 0.9rem 1.25rem;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .pos-db-chart-area {
            position: relative;
            display: flex;
            gap: 0.65rem;
            height: 190px;
        }
        .pos-db-yaxis {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding-bottom: 1.4rem;
            font-size: 0.7rem;
            color: #64748b;
            text-align: right;
            min-width: 2.6rem;
            font-variant-numeric: tabular-nums;
            user-select: none;
        }
        .dark .pos-db-yaxis {
            color: #94a3b8;
        }
        .pos-db-bars-outer {
            position: relative;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .pos-db-gridlines {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 1.4rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            pointer-events: none;
        }
        .pos-db-gridline {
            width: 100%;
            border-top: 1px dashed rgba(148, 163, 184, 0.2);
        }
        .pos-db-bars {
            position: relative;
            z-index: 1;
            flex: 1;
            display: flex;
            align-items: flex-end;
            gap: 5px;
            padding-bottom: 1.4rem;
        }
        .pos-db-bar-col {
            position: relative;
            flex: 1 0 12px;
            height: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }
        .pos-db-bar {
            width: 100%;
            max-width: 22px;
            border-radius: 5px 5px 2px 2px;
            min-height: 2px;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .pos-db-bar.is-positive {
            background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);
            box-shadow: 0 2px 10px rgba(59, 130, 246, 0.35);
        }
        .pos-db-bar.is-zero {
            background: rgba(148, 163, 184, 0.18);
        }
        .pos-db-bar-col:hover .pos-db-bar.is-positive {
            transform: scaleY(1.03);
            transform-origin: bottom;
            opacity: 0.9;
        }
        .pos-db-bar-lbl {
            position: absolute;
            bottom: -1.25rem;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.65rem;
            color: #94a3b8;
            white-space: nowrap;
        }
        .pos-db-progress-track {
            width: 100%;
            height: 0.55rem;
            border-radius: 9999px;
            background: rgba(148, 163, 184, 0.16);
            overflow: hidden;
        }
        .pos-db-progress-fill {
            height: 100%;
            border-radius: 9999px;
            background: linear-gradient(90deg, #2563eb 0%, #60a5fa 100%);
            box-shadow: 0 0 10px rgba(59, 130, 246, 0.35);
        }
        .pos-db-table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .fi-ta-table.pos-db-table thead th,
        .fi-ta-table.pos-db-table tbody td.fi-ta-cell {
            padding-top: 0.52rem !important;
            padding-bottom: 0.52rem !important;
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
            font-size: 0.84rem;
            vertical-align: middle;
        }
        .fi-ta-table.pos-db-table thead tr > th:first-child,
        .fi-ta-table.pos-db-table tbody tr > td.fi-ta-cell:first-child {
            padding-left: 1.25rem !important;
        }
        .fi-ta-table.pos-db-table thead tr > th:last-child,
        .fi-ta-table.pos-db-table tbody tr > td.fi-ta-cell:last-child {
            padding-right: 1.25rem !important;
        }
        .fi-ta-table.pos-db-table th.is-center,
        .fi-ta-table.pos-db-table td.is-center {
            text-align: center;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        @media (max-width: 1023px) {
            .pos-db-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .pos-db-grid-2 {
                grid-template-columns: 1fr;
            }
            .pos-db-row-1 .pos-db-panel {
                height: auto;
                max-height: 300px;
            }
        }
        @media (max-width: 639px) {
            .pos-db-kpis {
                grid-template-columns: 1fr;
            }
            .pos-db-pills {
                width: 100%;
            }
            .pos-db-pill {
                flex: 1;
                text-align: center;
            }
            .pos-db-yaxis {
                min-width: 2.1rem;
                font-size: 0.62rem;
            }
        }
    </style>

    <div class="space-y-4">
        {{-- 4 KPIs con iconos y contraste nativo --}}
        <div class="pos-db-kpis">
            <a href="{{ url('/admin/point-of-sale/orders/payments') }}" class="fi-section pos-db-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                <div class="pos-db-kpi-icon is-revenue">
                    <x-filament::icon icon="heroicon-o-banknotes" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="text-xl font-bold leading-tight tabular-nums text-gray-950 dark:text-white">{{ $currencySymbol }} {{ $totalRevenue }}</div>
                    <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Ingresos</div>
                </div>
            </a>

            <a href="{{ url('/admin/point-of-sale/orders/orders') }}" class="fi-section pos-db-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                <div class="pos-db-kpi-icon is-orders">
                    <x-filament::icon icon="heroicon-o-receipt-percent" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <div class="text-xl font-bold leading-tight tabular-nums text-gray-950 dark:text-white">{{ $totalOrders }}</div>
                    <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Pedidos</div>
                </div>
            </a>

            @if ($isAdmin ?? false)
                <a href="{{ url('/admin/inventory/reporting/moves') }}" class="fi-section pos-db-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                    <div class="pos-db-kpi-icon is-units">
                        <x-filament::icon icon="heroicon-o-shopping-bag" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xl font-bold leading-tight tabular-nums text-gray-950 dark:text-white">{{ $unitsSold }}</div>
                        <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Unidades vendidas</div>
                    </div>
                </a>

                <a href="{{ url('/admin/inventory/reporting/quantities?activeTableView=low_stock') }}" class="fi-section pos-db-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                    <div class="pos-db-kpi-icon {{ $alertCount > 0 ? 'is-alert' : 'is-ok' }}">
                        <x-filament::icon :icon="$alertCount > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle'" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xl font-bold leading-tight tabular-nums {{ $alertCount > 0 ? 'text-warning-600 dark:text-warning-400' : 'text-success-600 dark:text-success-400' }}">{{ $alertCount }}</div>
                        <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Stock en alerta</div>
                    </div>
                </a>
            @else
                <div class="fi-section pos-db-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <div class="pos-db-kpi-icon is-units">
                        <x-filament::icon icon="heroicon-o-shopping-bag" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xl font-bold leading-tight tabular-nums text-gray-950 dark:text-white">{{ $unitsSold }}</div>
                        <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Unidades vendidas</div>
                    </div>
                </div>

                <div class="fi-section pos-db-kpi-card rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <div class="pos-db-kpi-icon {{ $alertCount > 0 ? 'is-alert' : 'is-ok' }}">
                        <x-filament::icon :icon="$alertCount > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle'" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xl font-bold leading-tight tabular-nums {{ $alertCount > 0 ? 'text-warning-600 dark:text-warning-400' : 'text-success-600 dark:text-success-400' }}">{{ $alertCount }}</div>
                        <div class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">Stock en alerta</div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Fila 1: Ingresos en el tiempo + Ventas por categoría --}}
        <div class="pos-db-grid-2 pos-db-row-1">
            <div class="fi-ta-ctn pos-db-panel overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="pos-db-panel-head">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Ingresos en el tiempo</h3>
                    <span class="text-xs font-medium tabular-nums text-gray-500 dark:text-gray-400">{{ $currencySymbol }} {{ $totalRevenue }}</span>
                </div>
                <div class="pos-db-chart-body">
                    <div class="pos-db-chart-area">
                        <div class="pos-db-yaxis">
                            <span>{{ number_format($maxSeries, 0, '.', ',') }}</span>
                            <span>{{ number_format($maxSeries / 2, 0, '.', ',') }}</span>
                            <span>0</span>
                        </div>
                        <div class="pos-db-bars-outer">
                            <div class="pos-db-gridlines">
                                <div class="pos-db-gridline"></div>
                                <div class="pos-db-gridline"></div>
                                <div class="pos-db-gridline"></div>
                            </div>
                            <div class="pos-db-bars">
                                @foreach ($series as $idx => $pt)
                                    @php
                                        $pct = $pt['value'] > 0 ? max(8, round(($pt['value'] / $maxSeries) * 100)) : 2;
                                        $showLbl = count($series) <= 12 || $idx === 0 || $idx === count($series) - 1 || (($idx + 1) % 3 === 0);
                                    @endphp
                                    <div class="pos-db-bar-col" title="{{ $pt['label'] }}: {{ $currencySymbol }} {{ $pt['fmt'] }}">
                                        <div class="pos-db-bar {{ $pt['value'] > 0 ? 'is-positive' : 'is-zero' }}" style="height: {{ $pct }}%;"></div>
                                        @if ($showLbl)
                                            <span class="pos-db-bar-lbl">{{ $pt['label'] }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="fi-ta-ctn pos-db-panel overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="pos-db-panel-head">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Ventas por categoría</h3>
                    @if ($isAdmin ?? false)
                        <a href="{{ url('/admin/inventory/configurations/product-categories') }}" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Categorías</a>
                    @endif
                </div>
                @if (empty($categorySales))
                    <div class="flex flex-1 items-center justify-center px-5 py-12 text-xs text-gray-500 dark:text-gray-400">
                        Sin ventas en este periodo.
                    </div>
                @else
                    <div class="pos-db-scroll space-y-3 px-5 py-3.5">
                        @foreach ($categorySales as $cat)
                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-2 text-xs">
                                    <span class="font-semibold text-gray-950 dark:text-white">{{ $cat['name'] }}</span>
                                    <span class="tabular-nums font-medium text-gray-600 dark:text-gray-300">
                                        {{ $currencySymbol }} {{ $cat['fmt'] }}
                                        <span class="ml-1 text-gray-400">({{ $cat['percent'] }}%)</span>
                                    </span>
                                </div>
                                <div class="pos-db-progress-track">
                                    @if ($cat['total'] > 0)
                                        <div class="pos-db-progress-fill" style="width: {{ max(4, $cat['percent']) }}%;"></div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Fila 2: Productos más vendidos + Top vendedores (solo admin) --}}
        <div class="{{ ($isAdmin ?? false) ? 'pos-db-grid-2' : '' }} pos-db-row-2">
            <div class="fi-ta-ctn pos-db-panel overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="pos-db-panel-head">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Productos más vendidos</h3>
                    @if ($isAdmin ?? false)
                        <a href="{{ url('/admin/inventory/products/products') }}" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Ver productos</a>
                    @endif
                </div>
                @if (empty($topProducts))
                    <div class="px-5 py-8 text-center text-xs text-gray-500 dark:text-gray-400">
                        Sin ventas en este periodo.
                    </div>
                @else
                    <div class="pos-db-table-wrap pos-db-scroll">
                        <table class="fi-ta-table pos-db-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                            <thead class="bg-gray-50 dark:bg-white/5">
                                <tr>
                                    <th class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Producto</th>
                                    <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Und.</th>
                                    <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Total {{ $currencySymbol }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                                @foreach ($topProducts as $prod)
                                    <tr class="fi-ta-row hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="fi-ta-cell font-medium text-gray-950 dark:text-white">{{ \Illuminate\Support\Str::limit($prod['name'], 42) }}</td>
                                        <td class="fi-ta-cell is-center text-gray-600 dark:text-gray-300">{{ rtrim(rtrim(number_format($prod['qty'], 4, '.', ''), '0'), '.') ?: '0' }}</td>
                                        <td class="fi-ta-cell is-center font-semibold text-gray-950 dark:text-white">{{ number_format($prod['total'], 2, '.', ',') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($isAdmin ?? false)
                <div class="fi-ta-ctn pos-db-panel overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <div class="pos-db-panel-head">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Top vendedores</h3>
                        <a href="{{ url('/admin/point-of-sale/orders/orders') }}" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Ver pedidos</a>
                    </div>
                    @if (empty($topSellers))
                        <div class="px-5 py-8 text-center text-xs text-gray-500 dark:text-gray-400">
                            Sin ventas en este periodo.
                        </div>
                    @else
                        <div class="pos-db-table-wrap pos-db-scroll">
                            <table class="fi-ta-table pos-db-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                                <thead class="bg-gray-50 dark:bg-white/5">
                                    <tr>
                                        <th class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Vendedor</th>
                                        <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Pedidos</th>
                                        <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Total {{ $currencySymbol }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                                    @foreach ($topSellers as $seller)
                                        <tr class="fi-ta-row hover:bg-gray-50 dark:hover:bg-white/5">
                                            <td class="fi-ta-cell font-medium text-gray-950 dark:text-white">{{ $seller['name'] }}</td>
                                            <td class="fi-ta-cell is-center text-gray-600 dark:text-gray-300">{{ $seller['orders'] }}</td>
                                            <td class="fi-ta-cell is-center font-semibold text-gray-950 dark:text-white">{{ number_format($seller['total'], 2, '.', ',') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Fila 3: Últimas ventas --}}
        <div class="fi-ta-ctn pos-db-panel pos-db-row-3 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="pos-db-panel-head">
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Últimas ventas</h3>
                <a href="{{ url('/admin/point-of-sale/orders/orders') }}" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Ver todo</a>
            </div>
            @if (empty($recentSales))
                <div class="px-5 py-8 text-center text-xs text-gray-500 dark:text-gray-400">
                    Aún no hay ventas registradas en este periodo.
                </div>
            @else
                <div class="pos-db-table-wrap pos-db-scroll">
                    <table class="fi-ta-table pos-db-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha</th>
                                <th class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Pedido</th>
                                <th class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Vendedor</th>
                                <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Estado</th>
                                <th class="is-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Total {{ $currencySymbol }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                            @foreach ($recentSales as $sale)
                                <tr class="fi-ta-row hover:bg-gray-50 dark:hover:bg-white/5">
                                    <td class="fi-ta-cell text-xs text-gray-500 dark:text-gray-400">{{ $sale['date'] }}</td>
                                    <td class="fi-ta-cell font-medium text-gray-950 dark:text-white">{{ $sale['name'] }}</td>
                                    <td class="fi-ta-cell text-gray-700 dark:text-gray-300">{{ $sale['seller'] }}</td>
                                    <td class="fi-ta-cell is-center">
                                        <x-filament::badge :color="$sale['color']" size="sm">{{ $sale['state'] }}</x-filament::badge>
                                    </td>
                                    <td class="fi-ta-cell is-center font-semibold text-gray-950 dark:text-white">{{ $sale['total'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
