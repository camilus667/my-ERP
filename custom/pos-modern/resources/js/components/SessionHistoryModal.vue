<script setup>
import { ref, watch } from 'vue';
import { api } from '../api';

const props = defineProps({
    open: Boolean,
    sessionId: Number,
    formatMoney: Function,
});

const emit = defineEmits(['close', 'load-refund']);

const search = ref('');
const orders = ref([]);
const loading = ref(false);
const error = ref('');
const refundTarget = ref(null);
const refundableLines = ref([]);
const refundQuantities = ref({});

async function loadOrders() {
    if (!props.sessionId) return;
    loading.value = true;
    error.value = '';
    try {
        const res = await api.getSessionOrders(props.sessionId, search.value);
        orders.value = res.data || [];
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
            refundTarget.value = null;
            loadOrders();
        }
    }
);

async function startRefund(order) {
    loading.value = true;
    error.value = '';
    try {
        const res = await api.getRefundableLines(order.id);
        const refundableMap = res.data || {};
        const orderLines = order.lines || [];
        const lines = orderLines
            .filter((l) => Number(refundableMap[l.id] ?? 0) > 0)
            .map((l) => ({
                ...l,
                remaining_qty: Number(refundableMap[l.id]),
            }));

        if (!lines.length) {
            error.value = 'Esta orden no tiene líneas disponibles para devolución.';
            return;
        }
        refundTarget.value = order;
        refundableLines.value = lines;
        const qtyMap = {};
        for (const l of lines) {
            qtyMap[l.id] = l.remaining_qty;
        }
        refundQuantities.value = qtyMap;
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}

async function confirmRefund() {
    if (!refundTarget.value) return;
    const quantities = {};
    for (const l of refundableLines.value) {
        const q = Number(refundQuantities.value[l.id] || 0);
        if (q > 0) quantities[l.id] = q;
    }
    if (!Object.keys(quantities).length) {
        error.value = 'Selecciona al menos una cantidad a devolver.';
        return;
    }
    loading.value = true;
    error.value = '';
    try {
        const res = await api.createRefund(refundTarget.value.id, quantities);
        emit('load-refund', res.data);
        emit('close');
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/70 backdrop-blur-xs p-0 sm:p-4">
        <div class="flex max-h-[92dvh] w-full sm:max-w-2xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h2 class="text-base font-bold">
                    {{ refundTarget ? `Devolución · ${refundTarget.reference || refundTarget.name}` : 'Historial de Ventas (Sesión)' }}
                </h2>
                <button type="button" @click="$emit('close')" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
            </div>

            <div v-if="!refundTarget" class="border-b border-slate-200 p-3 dark:border-slate-800">
                <div class="flex gap-2">
                    <input
                        v-model="search"
                        @keyup.enter="loadOrders"
                        type="text"
                        placeholder="Buscar por referencia, ticket o cliente..."
                        class="h-10 flex-1 rounded-xl border border-slate-300 bg-white px-3 text-sm dark:border-slate-700 dark:bg-slate-950"
                    >
                    <button type="button" @click="loadOrders" class="h-10 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white">Buscar</button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-3 space-y-2">
                <p v-if="error" class="rounded-xl bg-red-50 p-3 text-xs text-red-600 dark:bg-red-500/10 dark:text-red-300">{{ error }}</p>
                <p v-if="loading" class="py-8 text-center text-sm text-slate-500">Cargando...</p>

                <template v-else-if="refundTarget">
                    <div v-for="l in refundableLines" :key="l.id" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ l.product_name || l.name }}</p>
                            <p class="text-xs text-slate-500">Máx. devolución: {{ l.remaining_qty ?? l.qty }}</p>
                        </div>
                        <input
                            v-model.number="refundQuantities[l.id]"
                            type="number"
                            min="0"
                            :max="l.remaining_qty ?? l.qty"
                            step="1"
                            class="h-10 w-24 rounded-xl border border-slate-300 px-3 text-right tabular-nums text-sm font-bold dark:border-slate-700 dark:bg-slate-950"
                        >
                    </div>
                </template>

                <template v-else>
                    <p v-if="!orders.length" class="py-8 text-center text-sm text-slate-500">Aún no hay ventas en esta sesión.</p>
                    <div
                        v-for="o in orders"
                        :key="o.id"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-800"
                    >
                        <div class="min-w-0">
                            <p class="tabular-nums text-sm font-bold text-blue-600 dark:text-blue-400">{{ o.reference || o.name }}</p>
                            <p class="text-xs text-slate-500">{{ o.partner?.name || 'Cliente ocasional' }} · {{ o.state }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="tabular-nums text-sm font-extrabold tabular-nums">{{ formatMoney(o.amount_total) }}</span>
                            <a :href="`/pos/till/orders/${o.id}/receipt`" target="_blank" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Recibo</a>
                            <button type="button" @click="startRefund(o)" class="rounded-lg bg-amber-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-amber-700">Devolver</button>
                        </div>
                    </div>
                </template>
            </div>

            <div v-if="refundTarget" class="flex justify-end gap-2 border-t border-slate-200 p-3 dark:border-slate-800">
                <button type="button" @click="refundTarget = null" class="h-10 rounded-xl border border-slate-300 px-4 text-xs font-bold dark:border-slate-700">Volver</button>
                <button type="button" :disabled="loading" @click="confirmRefund" class="h-10 rounded-xl bg-amber-600 px-5 text-xs font-bold text-white hover:bg-amber-700">Preparar Devolución</button>
            </div>
        </div>
    </div>
</template>
