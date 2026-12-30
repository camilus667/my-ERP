<script setup>
import { ref, watch } from 'vue';
import { api } from '../api';

const props = defineProps({
    open: Boolean,
    sessionId: Number,
    formatMoney: Function,
});

const emit = defineEmits(['close', 'session-closed', 'notify']);

const tab = ref('closing'); // 'closing' | 'cash'
const loading = ref(false);
const error = ref('');
const report = ref(null);
const countedCash = ref('0');
const closingNotes = ref('');

const cashType = ref('in'); // 'in' | 'out'
const cashAmount = ref('');
const cashReason = ref('');

async function loadReport() {
    if (!props.sessionId) return;
    loading.value = true;
    error.value = '';
    try {
        const res = await api.getClosingReport(props.sessionId);
        report.value = res.data || res;
        const expected =
            report.value?.default_cash_details?.amount ??
            report.value?.expected_cash ??
            report.value?.cash_expected ??
            0;
        countedCash.value = String(Number(expected).toFixed(2));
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
            tab.value = 'closing';
            loadReport();
        }
    }
);

async function submitCashMovement() {
    if (!cashAmount.value || Number(cashAmount.value) <= 0) return;
    loading.value = true;
    error.value = '';
    try {
        await api.cashMovement(props.sessionId, cashType.value, Number(cashAmount.value), cashReason.value);
        emit('notify', cashType.value === 'in' ? 'Entrada de efectivo registrada' : 'Salida de efectivo registrada');
        cashAmount.value = '';
        cashReason.value = '';
        await loadReport();
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}

async function submitClose() {
    loading.value = true;
    error.value = '';
    try {
        await api.closeSession(props.sessionId, Number(countedCash.value || 0), closingNotes.value);
        emit('session-closed');
        emit('close');
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div v-if="open" @click.self="$emit('close')" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/70 backdrop-blur-xs p-0 sm:p-4">
        <div class="flex max-h-[90dvh] w-full sm:max-w-lg flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h2 class="text-base font-bold">Control y Cierre de Caja</h2>
                <button type="button" @click="$emit('close')" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
            </div>

            <div class="grid grid-cols-2 border-b border-slate-200 dark:border-slate-800">
                <button type="button" @click="tab = 'closing'" :class="tab === 'closing' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-slate-500'" class="py-2.5 text-xs font-bold">Cierre de Sesión</button>
                <button type="button" @click="tab = 'cash'" :class="tab === 'cash' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-slate-500'" class="py-2.5 text-xs font-bold">Entrada / Salida</button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3">
                <p v-if="error" class="rounded-xl bg-red-50 p-3 text-xs text-red-600 dark:bg-red-500/10 dark:text-red-300">{{ error }}</p>

                <template v-if="tab === 'closing'">
                    <div v-if="report" class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs space-y-1.5 dark:border-slate-800 dark:bg-slate-950/50">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Órdenes</span>
                            <span class="tabular-nums font-bold">{{ report.orders_details?.quantity ?? report.orders_count ?? 0 }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Total vendido</span>
                            <span class="tabular-nums font-bold">{{ formatMoney(report.orders_details?.amount ?? report.total_sales ?? 0) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Efectivo esperado</span>
                            <span class="tabular-nums font-bold text-blue-600 dark:text-blue-400">{{ formatMoney(report.default_cash_details?.amount ?? report.expected_cash ?? report.cash_expected ?? 0) }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-500">Efectivo contado en caja</label>
                        <input v-model="countedCash" type="number" step="0.01" min="0" class="h-11 w-full rounded-xl border border-slate-300 px-3 tabular-nums text-lg font-bold dark:border-slate-700 dark:bg-slate-950">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-500">Notas de cierre (opcional)</label>
                        <textarea v-model="closingNotes" rows="2" class="w-full rounded-xl border border-slate-300 p-2.5 text-sm dark:border-slate-700 dark:bg-slate-950"></textarea>
                    </div>

                    <button type="button" :disabled="loading" @click="submitClose" class="h-11 w-full rounded-xl bg-red-600 text-sm font-bold text-white hover:bg-red-700 disabled:opacity-50">
                        Cerrar Sesión de Caja
                    </button>
                </template>

                <template v-else>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="cashType = 'in'" :class="cashType === 'in' ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'border-slate-200 dark:border-slate-700'" class="h-10 rounded-xl border text-xs font-bold">+ Entrada</button>
                        <button type="button" @click="cashType = 'out'" :class="cashType === 'out' ? 'border-red-600 bg-red-50 text-red-700 dark:bg-red-500/20 dark:text-red-300' : 'border-slate-200 dark:border-slate-700'" class="h-10 rounded-xl border text-xs font-bold">− Salida</button>
                    </div>
                    <input v-model="cashAmount" type="number" step="0.01" min="0" placeholder="Monto" class="h-11 w-full rounded-xl border border-slate-300 px-3 tabular-nums text-lg font-bold dark:border-slate-700 dark:bg-slate-950">
                    <input v-model="cashReason" type="text" placeholder="Motivo (ej. Pago proveedor / Fondo)" class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm dark:border-slate-700 dark:bg-slate-950">
                    <button type="button" :disabled="loading" @click="submitCashMovement" class="h-11 w-full rounded-xl bg-blue-600 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-50">
                        Registrar Movimiento
                    </button>
                </template>
            </div>
        </div>
    </div>
</template>
