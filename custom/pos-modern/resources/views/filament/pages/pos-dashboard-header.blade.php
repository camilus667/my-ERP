<header class="fi-header pos-db-header">
    <div class="pos-db-header-left">
        <h1 class="fi-header-heading text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
            Panel de control
        </h1>
        <span class="pos-db-header-sep text-xs font-medium text-gray-500 dark:text-gray-400">
            Periodo: <span class="font-semibold text-gray-950 dark:text-white">{{ $periodLabel }}</span>
        </span>
    </div>

    <div class="pos-db-controls">
        @if (($isAdmin ?? false) && count($sellers) > 0)
            <select
                wire:model.live="selectedSeller"
                class="pos-db-select rounded-lg bg-white text-xs font-medium text-gray-700 shadow-sm ring-1 ring-gray-950/10 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10"
                title="Filtrar por vendedor"
            >
                <option value="all">Todos los vendedores</option>
                @foreach ($sellers as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        @endif

        <div class="pos-db-pills bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <button
                type="button"
                wire:click="setPeriod('day')"
                class="pos-db-pill {{ $period === 'day' ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white' }}"
            >Hoy</button>
            <button
                type="button"
                wire:click="setPeriod('week')"
                class="pos-db-pill {{ $period === 'week' ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white' }}"
            >7 días</button>
            <button
                type="button"
                wire:click="setPeriod('month')"
                class="pos-db-pill {{ $period === 'month' ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white' }}"
            >Mes</button>
            <button
                type="button"
                wire:click="setPeriod('year')"
                class="pos-db-pill {{ $period === 'year' ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white' }}"
            >Año</button>
            <button
                type="button"
                wire:click="setPeriod('custom')"
                class="pos-db-pill {{ $period === 'custom' ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white' }}"
                title="Rango personalizado"
            >Rango</button>
        </div>

        @if ($period === 'custom')
            <div class="pos-db-range">
                <input type="date" wire:model.live="customStart" class="pos-db-date rounded-lg bg-white text-xs text-gray-800 shadow-sm ring-1 ring-gray-950/10 dark:bg-gray-900 dark:text-gray-100 dark:ring-white/10" />
                <span class="text-xs text-gray-400">—</span>
                <input type="date" wire:model.live="customEnd" class="pos-db-date rounded-lg bg-white text-xs text-gray-800 shadow-sm ring-1 ring-gray-950/10 dark:bg-gray-900 dark:text-gray-100 dark:ring-white/10" />
            </div>
        @endif

        <button
            type="button"
            wire:click="$refresh"
            class="pos-db-refresh rounded-lg bg-white text-gray-600 shadow-sm ring-1 ring-gray-950/10 transition hover:text-primary-600 dark:bg-gray-900 dark:text-gray-300 dark:ring-white/10 dark:hover:text-primary-400"
            title="Actualizar datos"
        >
            <x-filament::icon icon="heroicon-o-arrow-path" class="h-4 w-4" />
        </button>
    </div>
</header>
