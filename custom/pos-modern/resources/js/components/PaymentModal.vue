<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
    open: Boolean,
    total: Number,
    paymentMethods: Array,
    defaultPaymentMethodId: [Number, String],
    documentMode: String, // 'receipt' | 'invoice'
    customer: Object,
    formatMoney: Function,
    submitting: Boolean,
});

const emit = defineEmits(['close', 'confirm', 'open-customer']);

const payments = ref([]);
const selectedMethodId = ref(null);
const amountInput = ref('');

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            const preferred = props.defaultPaymentMethodId
                ? props.paymentMethods?.find((m) => Number(m.id) === Number(props.defaultPaymentMethodId))
                : null;
            const firstMethod = preferred || props.paymentMethods?.[0];
            selectedMethodId.value = firstMethod?.id ?? null;
            payments.value = [];
            amountInput.value = Number(props.total || 0).toFixed(2);
        }
    }
);

const isRefund = computed(() => Number(props.total || 0) < 0);

const paidTotal = computed(() =>
    payments.value.reduce((sum, p) => sum + Number(p.amount || 0), 0)
);

const pendingAmount = computed(() => {
    const val = Number(amountInput.value);
    if (!Number.isFinite(val)) return 0;
    return isRefund.value ? Math.min(0, val) : Math.max(0, val);
});

const effectivePaid = computed(() =>
    Number((paidTotal.value + pendingAmount.value).toFixed(2))
);

const remaining = computed(() => {
    const diff = Number((props.total - effectivePaid.value).toFixed(2));
    return isRefund.value ? Math.min(0, diff) : Math.max(0, diff);
});
const change = computed(() => {
    if (isRefund.value) return 0;
    return Math.max(0, Number((effectivePaid.value - props.total).toFixed(2)));
});
const canConfirm = computed(() => {
    if (props.submitting) return false;
    if (isRefund.value) {
        if (payments.value.length > 0 && paidTotal.value <= props.total + 0.001) return true;
        const pendingVal = Number(amountInput.value || 0);
        return pendingVal < 0 && Boolean(selectedMethodId.value) && (paidTotal.value + pendingVal <= props.total + 0.001);
    }
    if (paidTotal.value + 0.001 >= props.total && payments.value.length > 0) return true;
    const pendingVal = Number(amountInput.value || 0);
    return pendingVal > 0 && Boolean(selectedMethodId.value) && (paidTotal.value + pendingVal + 0.001 >= props.total);
});

function methodName(id) {
    return props.paymentMethods?.find((m) => m.id === id)?.name ?? 'Pago';
}

function addPaymentLine() {
    const val = Number(amountInput.value || 0);
    if (!selectedMethodId.value || val <= 0) return;
    payments.value.push({
        uuid: crypto.randomUUID(),
        payment_method_id: selectedMethodId.value,
        amount: Number(val.toFixed(2)),
    });
    const nextRem = Math.max(0, Number((props.total - paidTotal.value).toFixed(2)));
    amountInput.value = nextRem > 0 ? nextRem.toFixed(2) : '';
}

function removePaymentLine(idx) {
    payments.value.splice(idx, 1);
    const nextRem = Math.max(0, Number((props.total - paidTotal.value).toFixed(2)));
    amountInput.value = nextRem > 0 ? nextRem.toFixed(2) : '';
}

function setExact() {
    amountInput.value = remaining.value > 0 ? remaining.value.toFixed(2) : Number(props.total).toFixed(2);
}

function bumpAmount(delta) {
    const current = Number(amountInput.value || 0);
    amountInput.value = (current + delta).toFixed(2);
}

function handleConfirm() {
    let finalPayments = [...payments.value];
    const currentPaid = finalPayments.reduce((sum, p) => sum + Number(p.amount || 0), 0);
    const needsMore = isRefund.value
        ? currentPaid > props.total + 0.001
        : currentPaid + 0.001 < props.total;
    if (needsMore) {
        const val = Number(amountInput.value || 0);
        if (!selectedMethodId.value || val === 0) return;
        finalPayments.push({
            uuid: crypto.randomUUID(),
            payment_method_id: selectedMethodId.value,
            amount: Number(val.toFixed(2)),
        });
    }
    emit('confirm', finalPayments);
}
</script>

<template>
    <div v-if="open" @click.self="$emit('close')" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
        <div class="flex max-h-[100dvh] sm:max-h-[90dvh] w-full sm:max-w-3xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">
                        Completar Cobro
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Documento:
                        <span class="font-semibold text-blue-600 dark:text-blue-400">
                            {{ documentMode === 'invoice' ? 'Factura + Recibo' : 'Solo Recibo' }}
                        </span>
                        <span v-if="customer"> · {{ customer.name }}</span>
                    </p>
                </div>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
                >
                    ✕
                </button>
            </div>

            <!-- Body -->
            <div class="grid flex-1 grid-cols-1 gap-4 overflow-y-auto p-4 lg:grid-cols-5">
                <!-- Left: Totals & Added Payments -->
                <div class="flex flex-col gap-3 lg:col-span-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center dark:border-slate-800 dark:bg-slate-950/60">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total a Pagar</p>
                        <p class="mt-1 tabular-nums text-3xl font-extrabold tabular-nums text-blue-600 dark:text-blue-400">
                            {{ formatMoney(total) }}
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-200 pt-3 text-xs dark:border-slate-800">
                            <div>
                                <span class="text-slate-500">Restante</span>
                                <p class="tabular-nums text-sm font-bold text-amber-600">{{ formatMoney(remaining) }}</p>
                            </div>
                            <div>
                                <span class="text-slate-500">Cambio</span>
                                <p class="tabular-nums text-sm font-bold text-emerald-600">{{ formatMoney(change) }}</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="documentMode === 'invoice' && !customer" class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-300">
                        Para emitir <strong>Factura</strong> debes seleccionar un cliente.
                        <button type="button" @click="$emit('open-customer')" class="mt-1 block font-bold underline">
                            Seleccionar cliente ahora
                        </button>
                    </div>

                    <div v-if="payments.length" class="flex flex-col gap-2">
                        <p class="text-xs font-semibold text-slate-500 uppercase">Pagos agregados</p>
                        <div
                            v-for="(p, idx) in payments"
                            :key="p.uuid"
                            class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                        >
                            <span class="font-medium">{{ methodName(p.payment_method_id) }}</span>
                            <div class="flex items-center gap-2">
                                <span class="tabular-nums font-bold tabular-nums">{{ formatMoney(p.amount) }}</span>
                                <button type="button" @click="removePaymentLine(idx)" class="text-red-500 hover:text-red-700 px-1">✕</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Methods & Amount -->
                <div class="flex flex-col gap-3 lg:col-span-3">
                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Método de pago</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                v-for="m in paymentMethods"
                                :key="m.id"
                                type="button"
                                @click="selectedMethodId = m.id"
                                :class="[
                                    'flex min-h-11 items-center justify-center rounded-xl border px-3 text-sm font-semibold transition-all',
                                    selectedMethodId === m.id
                                        ? 'border-blue-600 bg-blue-50 text-blue-700 ring-1 ring-blue-600 dark:border-blue-500 dark:bg-blue-500/15 dark:text-blue-300'
                                        : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'
                                ]"
                            >
                                {{ m.name }}
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Monto recibido
                        </label>
                        <div class="flex gap-2">
                            <input
                                v-model="amountInput"
                                @focus="$event.target.select()"
                                @click="$event.target.select()"
                                type="number"
                                step="0.01"
                                min="0"
                                inputmode="decimal"
                                class="h-12 min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-4 tabular-nums text-xl font-bold text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                            >
                            <button
                                type="button"
                                @click="addPaymentLine"
                                class="h-12 rounded-xl border border-slate-300 bg-slate-100 px-4 text-xs font-bold text-slate-700 hover:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                            >
                                + Dividir
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" @click="setExact" class="h-10 rounded-lg border border-blue-200 bg-blue-50 text-xs font-bold text-blue-700 hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">Exacto</button>
                        <button type="button" @click="bumpAmount(10)" class="h-10 rounded-lg border border-slate-200 bg-white text-xs font-bold hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800">+10</button>
                        <button type="button" @click="bumpAmount(20)" class="h-10 rounded-lg border border-slate-200 bg-white text-xs font-bold hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800">+20</button>
                        <button type="button" @click="bumpAmount(50)" class="h-10 rounded-lg border border-slate-200 bg-white text-xs font-bold hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800">+50</button>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/40">
                <button
                    type="button"
                    @click="$emit('close')"
                    class="h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    :disabled="!canConfirm || (documentMode === 'invoice' && !customer)"
                    @click="handleConfirm"
                    class="h-11 flex-1 sm:flex-none rounded-xl bg-emerald-600 px-6 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ submitting ? 'Procesando...' : 'Confirmar Venta' }}
                </button>
            </div>
        </div>
    </div>
</template>
