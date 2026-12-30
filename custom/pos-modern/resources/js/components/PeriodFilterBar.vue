<script setup>
import { computed } from 'vue';

const props = defineProps({
    period: { type: String, default: 'all' }, // 'all' | 'day' | 'week' | 'month' | 'year' | 'custom'
    startDate: { type: String, default: '' },
    endDate: { type: String, default: '' },
});

const emit = defineEmits(['update:period', 'update:startDate', 'update:endDate', 'refresh']);

const options = [
    { key: 'all', label: 'Todos' },
    { key: 'day', label: 'Hoy' },
    { key: 'week', label: '7 días' },
    { key: 'month', label: 'Mes' },
    { key: 'year', label: 'Año' },
    { key: 'custom', label: 'Rango' },
];

const periodLabel = computed(() => {
    const now = new Date();
    if (props.period === 'day') {
        return now.toLocaleDateString('es-PE', { day: '2-digit', month: 'long', year: 'numeric' });
    }
    if (props.period === 'week') return 'Últimos 7 días';
    if (props.period === 'month') {
        const label = now.toLocaleDateString('es-PE', { month: 'long', year: 'numeric' });
        return label.charAt(0).toUpperCase() + label.slice(1);
    }
    if (props.period === 'year') return `Año ${now.getFullYear()}`;
    if (props.period === 'custom' && (props.startDate || props.endDate)) {
        return `${props.startDate || '...'} — ${props.endDate || '...'}`;
    }
    return 'Todo el historial';
});

function pick(key) {
    emit('update:period', key);
    if (key === 'custom' && !props.startDate && !props.endDate) {
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        const today = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
        const monthStart = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-01`;
        emit('update:startDate', monthStart);
        emit('update:endDate', today);
    }
}
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="text-xs font-medium text-slate-600 dark:text-slate-300">
            Periodo:
            <strong class="ml-1 font-bold text-slate-900 dark:text-white">{{ periodLabel }}</strong>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <div class="inline-flex flex-wrap items-center gap-0.5 rounded-xl border border-slate-300 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-950">
                <button
                    v-for="opt in options"
                    :key="opt.key"
                    type="button"
                    @click="pick(opt.key)"
                    :class="period === opt.key
                        ? 'bg-blue-600 text-white'
                        : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'"
                    class="rounded-lg px-2.5 py-1 text-[11px] font-bold transition-colors whitespace-nowrap"
                >
                    {{ opt.label }}
                </button>
            </div>

            <button
                type="button"
                @click="$emit('refresh')"
                title="Actualizar"
                aria-label="Actualizar"
                class="flex h-8 w-8 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-800"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M20 9A8 8 0 006.34 5.34L4 9m16 6l-2.34 3.66A8 8 0 014 15" />
                </svg>
            </button>
        </div>

        <div v-if="period === 'custom'" class="flex w-full items-center justify-end gap-1.5 pt-0.5">
            <input
                type="date"
                :value="startDate"
                @input="$emit('update:startDate', $event.target.value)"
                class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-950 dark:text-white"
            >
            <span class="text-xs text-slate-400">—</span>
            <input
                type="date"
                :value="endDate"
                @input="$emit('update:endDate', $event.target.value)"
                class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-950 dark:text-white"
            >
        </div>
    </div>
</template>
