<script setup>
import { ref, watch } from 'vue';
import { api } from '../api';

const props = defineProps({
    open: Boolean,
    formatMoney: Function,
});

const emit = defineEmits(['close', 'load-quotation']);

const search = ref('');
const loading = ref(false);
const quotations = ref([]);
const error = ref('');

async function fetchList() {
    loading.value = true;
    error.value = '';
    try {
        const res = await api.listQuotations(search.value);
        quotations.value = res.data || [];
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) fetchList();
    }
);

async function selectQuotation(id) {
    loading.value = true;
    try {
        const res = await api.getQuotation(id);
        emit('load-quotation', res.data);
        emit('close');
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
        <div class="flex max-h-[92dvh] w-full sm:max-w-2xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h2 class="text-base font-bold">Cotizaciones Guardadas</h2>
                <button type="button" @click="$emit('close')" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
            </div>

            <div class="border-b border-slate-200 p-3 dark:border-slate-800">
                <div class="flex gap-2">
                    <input
                        v-model="search"
                        @keyup.enter="fetchList"
                        type="text"
                        placeholder="Buscar por número (POS-COT-...) o cliente..."
                        class="h-10 flex-1 rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-blue-500 focus:outline-none dark:border-slate-700 dark:bg-slate-950"
                    >
                    <button type="button" @click="fetchList" class="h-10 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700">
                        Buscar
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-3 space-y-2">
                <p v-if="error" class="rounded-lg bg-red-50 p-3 text-xs text-red-600">{{ error }}</p>
                <p v-if="loading" class="py-8 text-center text-sm text-slate-500">Cargando cotizaciones...</p>
                <p v-else-if="!quotations.length" class="py-8 text-center text-sm text-slate-500">No hay cotizaciones abiertas.</p>

                <div
                    v-for="q in quotations"
                    :key="q.id"
                    class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 hover:border-blue-400 dark:border-slate-800"
                >
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="tabular-nums text-sm font-bold text-blue-600 dark:text-blue-400">{{ q.name }}</span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ q.state }}</span>
                        </div>
                        <p class="truncate text-xs text-slate-600 dark:text-slate-400">
                            {{ q.partner?.name || 'Sin cliente' }} · {{ q.date_order }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="tabular-nums text-sm font-bold tabular-nums">{{ formatMoney(q.amount_total) }}</span>
                        <button
                            type="button"
                            @click="selectQuotation(q.id)"
                            class="h-9 rounded-lg bg-blue-600 px-3 text-xs font-bold text-white hover:bg-blue-700"
                        >
                            Cargar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
