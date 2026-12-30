<script setup>
import { ref, watch } from 'vue';
import { api } from '../api';

const props = defineProps({
    open: Boolean,
    initialPartners: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'select']);

const search = ref('');
const partners = ref([]);
const loading = ref(false);
const creating = ref(false);
const error = ref('');
const form = ref({
    sub_type: 'individual',
    name: '',
    tax_id: '',
    phone: '',
    email: '',
    street1: '',
});
let cachedAllPartners = [];
let searchTimer = null;

async function loadPartners(silent = false) {
    if (!silent) {
        loading.value = true;
    }
    error.value = '';
    try {
        const res = await api.searchPartners(search.value);
        const list = res.data || [];
        partners.value = list;
        if (!search.value.trim()) {
            cachedAllPartners = list;
        }
    } catch (e) {
        if (!partners.value.length) {
            error.value = e.message;
        }
    } finally {
        loading.value = false;
    }
}

function onSearchInput() {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        loadPartners(false);
    }, 200);
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            creating.value = false;
            search.value = '';
            const seed = cachedAllPartners.length ? cachedAllPartners : (props.initialPartners || []);
            if (seed.length) {
                partners.value = seed;
                loadPartners(true);
            } else {
                loadPartners(false);
            }
        }
    }
);

async function submitCreate() {
    if (!form.value.name.trim()) return;
    loading.value = true;
    error.value = '';
    try {
        const res = await api.createPartner(form.value);
        if (res?.data) {
            cachedAllPartners = [res.data, ...cachedAllPartners];
            form.value = {
                sub_type: 'individual',
                name: '',
                tax_id: '',
                phone: '',
                email: '',
                street1: '',
            };
        }
        emit('select', res.data);
        emit('close');
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div v-if="open" @click.self="$emit('close')" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/75 p-0 sm:p-4">
        <div class="flex max-h-[90dvh] w-full sm:max-w-3xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl border border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <!-- Header -->
            <div class="flex items-center justify-between gap-2 border-b border-slate-300 bg-slate-100 px-4 py-3 dark:border-slate-700 dark:bg-slate-950">
                <div class="flex items-center gap-2 min-w-0">
                    <button
                        v-if="creating"
                        type="button"
                        @click="creating = false"
                        class="flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-bold text-slate-800 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                    >
                        ← Volver
                    </button>
                    <h2 class="truncate text-base font-extrabold text-slate-900 dark:text-white">
                        {{ creating ? 'Nuevo Cliente' : 'Seleccionar Cliente' }}
                    </h2>
                </div>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >✕</button>
            </div>

            <!-- Create Form -->
            <div v-if="creating" class="space-y-3 p-4">
                <p v-if="error" class="rounded-lg border border-rose-500/40 bg-rose-50 p-2.5 text-xs font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ error }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-4">
                        <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-200">Tipo *</label>
                        <div class="grid grid-cols-2 gap-1 rounded-xl border border-slate-300 bg-slate-100 p-1 dark:border-slate-600 dark:bg-slate-950">
                            <button
                                type="button"
                                @click="form.sub_type = 'individual'"
                                :class="form.sub_type === 'individual' ? 'bg-blue-600 text-white' : 'text-slate-700 dark:text-slate-300'"
                                class="h-8 rounded-lg text-xs font-bold transition-colors"
                            >Persona</button>
                            <button
                                type="button"
                                @click="form.sub_type = 'company'"
                                :class="form.sub_type === 'company' ? 'bg-blue-600 text-white' : 'text-slate-700 dark:text-slate-300'"
                                class="h-8 rounded-lg text-xs font-bold transition-colors"
                            >Empresa</button>
                        </div>
                    </div>
                    <div class="sm:col-span-8">
                        <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-200">Nombre completo *</label>
                        <input v-model="form.name" type="text" placeholder="Ej. Ana Gómez" class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-950 dark:text-white">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-200">DNI / RUC</label>
                        <input v-model="form.tax_id" type="text" placeholder="Opcional" class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-950 dark:text-white">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-200">Teléfono / WhatsApp</label>
                        <input v-model="form.phone" type="text" placeholder="Opcional" class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-950 dark:text-white">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-200">Correo</label>
                        <input v-model="form.email" type="email" placeholder="Opcional" class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-950 dark:text-white">
                    </div>
                    <div class="sm:col-span-12">
                        <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-200">Dirección</label>
                        <input v-model="form.street1" type="text" placeholder="Opcional" class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-950 dark:text-white">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="creating = false" class="h-10 rounded-xl border border-slate-300 bg-white px-4 text-xs font-bold text-slate-800 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">Cancelar</button>
                    <button type="button" :disabled="loading" @click="submitCreate" class="h-10 rounded-xl bg-emerald-600 px-5 text-xs font-bold text-white hover:bg-emerald-500 disabled:opacity-50">
                        {{ loading ? 'Guardando...' : 'Guardar cliente' }}
                    </button>
                </div>
            </div>

            <!-- List View (Table) -->
            <template v-else>
                <div class="flex gap-2 border-b border-slate-300 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900">
                    <input
                        v-model="search"
                        @input="onSearchInput"
                        type="text"
                        placeholder="Buscar nombre, teléfono o email..."
                        class="h-10 flex-1 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-950 dark:text-white"
                    >
                    <button type="button" @click="creating = true" class="h-10 rounded-xl bg-emerald-600 px-4 text-xs font-bold text-white hover:bg-emerald-500 whitespace-nowrap">+ Nuevo</button>
                </div>

                <div class="flex-1 overflow-y-auto p-3">
                    <p v-if="error" class="mb-2 rounded-lg border border-rose-500/40 bg-rose-50 p-2.5 text-xs font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ error }}</p>
                    <p v-if="loading && !partners.length" class="py-8 text-center text-sm font-medium text-slate-500 dark:text-slate-400">Buscando clientes...</p>
                    <p v-else-if="!partners.length" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">No se encontraron clientes.</p>

                    <div v-else class="overflow-x-auto rounded-xl border border-slate-300 dark:border-slate-700">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-slate-300 bg-slate-100 text-left text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300">
                                    <th class="px-3 py-2.5">Cliente</th>
                                    <th class="px-3 py-2.5 whitespace-nowrap">Teléfono</th>
                                    <th class="px-3 py-2.5">Correo</th>
                                    <th class="px-3 py-2.5 text-right whitespace-nowrap">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <tr
                                    v-for="p in partners"
                                    :key="p.id"
                                    @click="$emit('select', p); $emit('close')"
                                    class="cursor-pointer transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/60"
                                >
                                    <td class="px-3 py-2.5 font-bold text-slate-900 dark:text-white">
                                        {{ p.name }}
                                    </td>
                                    <td class="px-3 py-2.5 tabular-nums text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                        {{ p.mobile || p.phone || '—' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 truncate max-w-[180px]">
                                        {{ p.email || '—' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click.stop="$emit('select', p); $emit('close')"
                                            class="h-8 rounded-lg bg-blue-600 px-3 text-[11px] font-bold text-white hover:bg-blue-500"
                                        >
                                            Elegir
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
