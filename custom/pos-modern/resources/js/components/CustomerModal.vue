<script setup>
import { ref, watch } from 'vue';
import { api } from '../api';

const props = defineProps({
    open: Boolean,
});

const emit = defineEmits(['close', 'select']);

const search = ref('');
const partners = ref([]);
const loading = ref(false);
const creating = ref(false);
const error = ref('');
const form = ref({ name: '', phone: '', email: '' });

async function loadPartners() {
    loading.value = true;
    error.value = '';
    try {
        const res = await api.searchPartners(search.value);
        partners.value = res.data || [];
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            creating.value = false;
            loadPartners();
        }
    }
);

async function submitCreate() {
    if (!form.value.name.trim()) return;
    loading.value = true;
    error.value = '';
    try {
        const res = await api.createPartner(form.value);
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
    <div v-if="open" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
        <div class="flex max-h-[90dvh] w-full sm:max-w-lg flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h2 class="text-base font-bold">{{ creating ? 'Nuevo Cliente' : 'Seleccionar Cliente' }}</h2>
                <button type="button" @click="$emit('close')" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
            </div>

            <div v-if="creating" class="space-y-3 p-4">
                <p v-if="error" class="rounded-lg bg-red-50 p-2 text-xs text-red-600">{{ error }}</p>
                <input v-model="form.name" type="text" placeholder="Nombre completo *" class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm dark:border-slate-700 dark:bg-slate-950">
                <input v-model="form.phone" type="text" placeholder="Teléfono / WhatsApp" class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm dark:border-slate-700 dark:bg-slate-950">
                <input v-model="form.email" type="email" placeholder="Correo electrónico" class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm dark:border-slate-700 dark:bg-slate-950">
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="creating = false" class="h-11 flex-1 rounded-xl border border-slate-300 text-sm font-semibold">Volver</button>
                    <button type="button" :disabled="loading" @click="submitCreate" class="h-11 flex-1 rounded-xl bg-blue-600 text-sm font-bold text-white">Guardar</button>
                </div>
            </div>

            <template v-else>
                <div class="flex gap-2 border-b border-slate-200 p-3 dark:border-slate-800">
                    <input
                        v-model="search"
                        @input="loadPartners"
                        type="text"
                        placeholder="Buscar nombre, teléfono o email..."
                        class="h-10 flex-1 rounded-xl border border-slate-300 px-3 text-sm dark:border-slate-700 dark:bg-slate-950"
                    >
                    <button type="button" @click="creating = true" class="h-10 rounded-xl bg-emerald-600 px-3 text-xs font-bold text-white">+ Nuevo</button>
                </div>

                <div class="flex-1 overflow-y-auto p-3 space-y-1.5">
                    <p v-if="loading" class="py-6 text-center text-sm text-slate-500">Buscando...</p>
                    <button
                        v-for="p in partners"
                        :key="p.id"
                        type="button"
                        @click="$emit('select', p); $emit('close')"
                        class="flex w-full items-center justify-between rounded-xl border border-slate-200 px-3 py-2.5 text-left hover:border-blue-500 hover:bg-blue-50/50 dark:border-slate-800 dark:hover:bg-slate-800"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ p.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ p.mobile || p.phone || p.email || 'Sin contacto' }}</p>
                        </div>
                        <span class="text-xs font-bold text-blue-600">Elegir</span>
                    </button>
                </div>
            </template>
        </div>
    </div>
</template>
