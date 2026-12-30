<script setup>
import { computed } from 'vue';

const props = defineProps({
    open: Boolean,
    result: Object, // { kind: 'sale' | 'quotation', reference, total, is_to_invoice, orderId }
    settings: Object,
    formatMoney: Function,
});

defineEmits(['close', 'open-detail']);

const receiptFormat = computed(() => props.settings?.receipt_format || '80mm');
const footerMessage = computed(() => props.settings?.receipt_footer_message || '¡Gracias por su compra!');
const receiptUrl = computed(() => {
    if (!props.result?.orderId) return '#';
    return `/pos/till/orders/${props.result.orderId}/receipt?format=${encodeURIComponent(receiptFormat.value)}`;
});
</script>

<template>
    <div v-if="open && result" @click.self="$emit('close')" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-2xl dark:bg-slate-900">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-600 dark:bg-emerald-500/20">
                ✓
            </div>
            <h2 class="mt-3 text-lg font-bold">
                {{ result.kind === 'quotation' ? 'Cotización Guardada' : '¡Venta Completada!' }}
            </h2>
            <p class="mt-1 tabular-nums text-sm font-semibold text-blue-600 dark:text-blue-400">{{ result.reference }}</p>
            <p class="mt-3 tabular-nums text-3xl font-extrabold tabular-nums">{{ formatMoney(result.total) }}</p>
            <p v-if="result.kind === 'sale' && footerMessage" class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                {{ footerMessage }}
            </p>

            <div class="mt-6 flex flex-col gap-2">
                <button
                    v-if="result.kind === 'sale' && result.orderId"
                    type="button"
                    @click="$emit('open-detail', result.orderId)"
                    class="flex h-11 items-center justify-center rounded-xl border border-slate-300 bg-slate-100 text-sm font-bold text-slate-800 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                >
                    Ver detalle del pedido
                </button>

                <a
                    v-if="result.kind === 'sale' && result.orderId"
                    :href="receiptUrl"
                    target="_blank"
                    class="flex h-11 items-center justify-center rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                >
                    Ver / Imprimir Recibo ({{ receiptFormat }})
                </a>

                <a
                    v-if="result.kind === 'sale' && result.is_to_invoice && result.orderId"
                    :href="`/pos/till/orders/${result.orderId}/invoice-pdf`"
                    target="_blank"
                    class="flex h-11 items-center justify-center rounded-xl border border-blue-300 bg-blue-50 text-sm font-semibold text-blue-700 hover:bg-blue-100 dark:border-blue-500/40 dark:bg-blue-500/15 dark:text-blue-300"
                >
                    Descargar Factura PDF
                </a>

                <button
                    type="button"
                    @click="$emit('close')"
                    class="h-12 rounded-xl bg-blue-600 text-sm font-bold text-white hover:bg-blue-700"
                >
                    Nueva Operación
                </button>
            </div>
        </div>
    </div>
</template>
