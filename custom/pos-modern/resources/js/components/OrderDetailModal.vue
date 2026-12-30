<script setup>
import { ref, computed, watch } from 'vue';
import { api } from '../api';

const props = defineProps({
    open: Boolean,
    orderId: [Number, String],
    receiptFormat: { type: String, default: '80mm' },
    isAdmin: { type: Boolean, default: true },
    requireAdminForRefunds: { type: Boolean, default: false },
    formatMoney: Function,
});

const emit = defineEmits(['close', 'notify', 'request-refund']);

const order = ref(null);
const loading = ref(false);
const error = ref('');
const cancelReason = ref('');
const showCancelBox = ref(false);
const submittingCancel = ref(false);

const stateLabel = computed(() => {
    const map = {
        draft: 'Borrador',
        paid: 'Pagado',
        done: 'Completado',
        invoiced: 'Facturado',
        cancelled: 'Cancelado',
        canceled: 'Cancelado',
    };
    const key = String(order.value?.state || '').toLowerCase();
    return map[key] || order.value?.state || '—';
});

const stateBadgeClass = computed(() => {
    const key = String(order.value?.state || '').toLowerCase();
    if (key === 'paid' || key === 'done' || key === 'invoiced') {
        return 'bg-emerald-600 text-white';
    }
    if (key === 'cancelled' || key === 'canceled') {
        return 'bg-rose-600 text-white';
    }
    return 'bg-slate-600 text-white';
});

const formattedDate = computed(() => {
    if (!order.value?.created_at) return '—';
    try {
        return new Date(order.value.created_at).toLocaleString('es-PE', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return order.value.created_at;
    }
});

const receiptUrl = computed(() => {
    if (!order.value?.id) return '#';
    return `/pos/till/orders/${order.value.id}/receipt?format=${encodeURIComponent(props.receiptFormat)}`;
});

const fullReceiptUrl = computed(() => {
    if (!order.value?.id) return '';
    return `${window.location.origin}${receiptUrl.value}`;
});

function buildShareText() {
    if (!order.value) return '';
    const o = order.value;
    const header = [
        `*${o.company_name || 'Comprobante'}*`,
        `Pedido: ${o.reference}`,
        `Fecha: ${formattedDate.value}`,
        `Cliente: ${o.customer?.name || 'Cliente Sin Nombre'}`,
        '',
        'Detalle:',
    ];
    const items = (o.lines || []).map(
        (l) => `• ${l.qty}x ${l.name} — ${props.formatMoney(l.subtotal)}`
    );
    const footer = [
        '',
        o.total_discount > 0 ? `Descuento: -${props.formatMoney(o.total_discount)}` : null,
        `*Total: ${props.formatMoney(o.amount_total)}*`,
        '',
        `Recibo: ${fullReceiptUrl.value}`,
    ].filter((line) => line !== null);

    return [...header, ...items, ...footer].join('\n');
}

const whatsappUrl = computed(() => {
    const rawPhone = String(order.value?.customer?.phone || '').replace(/[^\d]/g, '');
    const text = encodeURIComponent(buildShareText());
    return rawPhone ? `https://wa.me/${rawPhone}?text=${text}` : `https://wa.me/?text=${text}`;
});

const mailtoUrl = computed(() => {
    const email = encodeURIComponent(order.value?.customer?.email || '');
    const subject = encodeURIComponent(`Comprobante ${order.value?.reference || ''}`);
    const body = encodeURIComponent(buildShareText().replace(/\*/g, ''));
    return `mailto:${email}?subject=${subject}&body=${body}`;
});

async function loadOrder() {
    if (!props.orderId) return;
    loading.value = true;
    error.value = '';
    order.value = null;
    showCancelBox.value = false;
    cancelReason.value = '';
    try {
        const res = await api.getOrderDetail(props.orderId);
        order.value = res.data;
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}

watch(
    () => [props.open, props.orderId],
    ([isOpen, id]) => {
        if (isOpen && id) {
            loadOrder();
        }
    },
    { immediate: true }
);

async function submitCancelRequest() {
    if (!order.value) return;
    submittingCancel.value = true;
    error.value = '';
    try {
        await api.createApproval({
            order_id: order.value.id,
            type: 'cancel',
            reason: cancelReason.value.trim() || 'Solicitud de cancelación desde detalle del pedido',
            payload: { reference: order.value.reference, amount_total: order.value.amount_total },
        });
        showCancelBox.value = false;
        emit('notify', 'Solicitud de cancelación enviada al administrador');
    } catch (e) {
        error.value = e.message;
    } finally {
        submittingCancel.value = false;
    }
}
</script>

<template>
    <div v-if="open" @click.self="$emit('close')" class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center bg-slate-950/75 p-0 sm:p-4">
        <div class="flex max-h-[95dvh] w-full sm:max-w-4xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl border border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-300 bg-slate-100 px-4 py-3 dark:border-slate-700 dark:bg-slate-950">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="flex h-9 items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-bold text-slate-800 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                    >
                        ← Volver
                    </button>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="truncate text-base font-extrabold text-slate-900 dark:text-white">
                                {{ order ? `Pedido ${order.reference}` : 'Detalle del Pedido' }}
                            </h2>
                            <span v-if="order" :class="stateBadgeClass" class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide">
                                {{ stateLabel }}
                            </span>
                        </div>
                    </div>
                </div>

                <div v-if="order" class="flex flex-wrap items-center gap-1.5">
                    <a
                        :href="whatsappUrl"
                        target="_blank"
                        class="flex h-9 items-center rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white hover:bg-emerald-500"
                    >
                        WhatsApp
                    </a>
                    <a
                        :href="mailtoUrl"
                        class="flex h-9 items-center rounded-lg bg-blue-600 px-3 text-xs font-bold text-white hover:bg-blue-500"
                    >
                        Correo
                    </a>
                    <button
                        type="button"
                        @click="showCancelBox = !showCancelBox"
                        class="flex h-9 items-center rounded-lg bg-rose-600 px-3 text-xs font-bold text-white hover:bg-rose-500"
                    >
                        Cancelar pedido
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-y-auto p-4 space-y-4">
                <p v-if="error" class="rounded-xl border border-rose-500/40 bg-rose-50 p-3 text-xs font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                    {{ error }}
                </p>

                <p v-if="loading" class="py-12 text-center text-sm font-semibold text-slate-500 dark:text-slate-400">
                    Cargando detalle...
                </p>

                <template v-else-if="order">
                    <!-- Cancel request inline box -->
                    <div v-if="showCancelBox" class="rounded-xl border border-rose-500/50 bg-rose-50 p-3 space-y-2 dark:bg-rose-500/10">
                        <p class="text-xs font-bold text-rose-700 dark:text-rose-300">
                            Solicitar cancelación del pedido {{ order.reference }}
                        </p>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input
                                v-model="cancelReason"
                                type="text"
                                placeholder="Motivo de cancelación (opcional)..."
                                class="h-9 flex-1 rounded-lg border border-rose-300 bg-white px-3 text-xs text-slate-900 dark:border-rose-500/40 dark:bg-slate-950 dark:text-white"
                            >
                            <button
                                type="button"
                                :disabled="submittingCancel"
                                @click="submitCancelRequest"
                                class="h-9 rounded-lg bg-rose-600 px-4 text-xs font-bold text-white hover:bg-rose-500 disabled:opacity-50"
                            >
                                {{ submittingCancel ? 'Enviando...' : 'Enviar solicitud' }}
                            </button>
                        </div>
                    </div>

                    <!-- 2-Column Summary Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <!-- Resumen y Cliente -->
                        <div class="rounded-xl border border-slate-300 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-800/60">
                            <h3 class="mb-2.5 text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                Resumen y Cliente
                            </h3>
                            <dl class="space-y-1.5 text-xs">
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-600 dark:text-slate-400">Monto total</dt>
                                    <dd class="tabular-nums font-extrabold text-slate-950 dark:text-white">{{ formatMoney(order.amount_total) }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-600 dark:text-slate-400">Vendedor</dt>
                                    <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ order.seller_name }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-600 dark:text-slate-400">Fecha</dt>
                                    <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ formattedDate }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-600 dark:text-slate-400">Punto de venta</dt>
                                    <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ order.register_name }}</dd>
                                </div>
                                <div class="border-t border-slate-200 pt-1.5 dark:border-slate-700 flex justify-between gap-2">
                                    <dt class="text-slate-600 dark:text-slate-400">Cliente</dt>
                                    <dd class="font-bold text-slate-900 dark:text-white text-right">{{ order.customer?.name }}</dd>
                                </div>
                                <div v-if="order.customer?.phone" class="flex justify-between gap-2">
                                    <dt class="text-slate-600 dark:text-slate-400">Teléfono</dt>
                                    <dd class="font-semibold text-slate-900 dark:text-slate-100">{{ order.customer.phone }}</dd>
                                </div>
                                <div v-if="order.customer?.email" class="flex justify-between gap-2">
                                    <dt class="text-slate-600 dark:text-slate-400">Correo</dt>
                                    <dd class="font-semibold text-slate-900 dark:text-slate-100 truncate">{{ order.customer.email }}</dd>
                                </div>
                                <div v-if="order.note" class="flex justify-between gap-2">
                                    <dt class="text-slate-600 dark:text-slate-400">Nota</dt>
                                    <dd class="font-medium text-slate-800 dark:text-slate-200 text-right">{{ order.note }}</dd>
                                </div>
                            </dl>
                        </div>

                        <!-- Pago y Comprobante -->
                        <div class="rounded-xl border border-slate-300 bg-slate-50 p-3.5 flex flex-col justify-between gap-3 dark:border-slate-700 dark:bg-slate-800/60">
                            <div>
                                <h3 class="mb-2.5 text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                    Pago y Comprobante
                                </h3>
                                <dl class="space-y-1.5 text-xs">
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-slate-600 dark:text-slate-400">Estado de pago</dt>
                                        <dd class="font-bold text-emerald-700 dark:text-emerald-400">{{ stateLabel }}</dd>
                                    </div>
                                    <div v-for="p in order.payments" :key="p.id" class="flex justify-between gap-2">
                                        <dt class="text-slate-600 dark:text-slate-400">{{ p.method }}</dt>
                                        <dd class="tabular-nums font-semibold text-slate-900 dark:text-slate-100">{{ formatMoney(p.amount) }}</dd>
                                    </div>
                                    <div v-if="!order.payments?.length" class="flex justify-between gap-2">
                                        <dt class="text-slate-600 dark:text-slate-400">Medio de pago</dt>
                                        <dd class="font-semibold text-slate-900 dark:text-slate-100">—</dd>
                                    </div>
                                    <div class="border-t border-slate-200 pt-1.5 dark:border-slate-700 flex justify-between gap-2">
                                        <dt class="text-slate-600 dark:text-slate-400">Total pagado</dt>
                                        <dd class="tabular-nums font-extrabold text-slate-950 dark:text-white">{{ formatMoney(order.amount_paid) }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <a
                                    :href="receiptUrl"
                                    target="_blank"
                                    class="flex h-9 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-bold text-slate-800 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-700"
                                >
                                    Recibo ({{ receiptFormat }})
                                </a>
                                <a
                                    v-if="order.is_to_invoice"
                                    :href="`/pos/till/orders/${order.id}/invoice-pdf`"
                                    target="_blank"
                                    class="flex h-9 flex-1 items-center justify-center rounded-lg bg-blue-600 px-3 text-xs font-bold text-white hover:bg-blue-500"
                                >
                                    Factura PDF
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Detalle del Pedido Table -->
                    <div class="rounded-xl border border-slate-300 bg-white overflow-hidden dark:border-slate-700 dark:bg-slate-900">
                        <div class="border-b border-slate-300 bg-slate-100 px-3.5 py-2 dark:border-slate-700 dark:bg-slate-950">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                Detalle del Pedido
                            </h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300">
                                        <th class="px-3 py-2 whitespace-nowrap">Código</th>
                                        <th class="px-3 py-2">Producto</th>
                                        <th class="px-3 py-2 text-right whitespace-nowrap">Precio Unit.</th>
                                        <th class="px-3 py-2 text-right whitespace-nowrap">Cant.</th>
                                        <th class="px-3 py-2 text-right whitespace-nowrap">Desc.</th>
                                        <th class="px-3 py-2 text-right whitespace-nowrap">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    <tr v-for="l in order.lines" :key="l.id" class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                        <td class="px-3 py-2 font-mono text-[11px] font-semibold text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ l.code }}</td>
                                        <td class="px-3 py-2 font-semibold text-slate-900 dark:text-slate-100">{{ l.name }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ formatMoney(l.price_unit) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums font-bold text-slate-900 dark:text-white whitespace-nowrap">{{ l.qty }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                                            {{ l.discount_amt > 0 ? `-${formatMoney(l.discount_amt)}` : '—' }}
                                        </td>
                                        <td class="px-3 py-2 text-right tabular-nums font-bold text-slate-950 dark:text-white whitespace-nowrap">{{ formatMoney(l.subtotal) }}</td>
                                    </tr>
                                </tbody>
                                <tfoot class="border-t border-slate-300 bg-slate-50 dark:border-slate-700 dark:bg-slate-950/60">
                                    <tr>
                                        <td colspan="5" class="px-3 py-1.5 text-right font-semibold text-slate-600 dark:text-slate-400">Subtotal</td>
                                        <td class="px-3 py-1.5 text-right tabular-nums font-bold text-slate-900 dark:text-slate-100">{{ formatMoney(order.subtotal_gross) }}</td>
                                    </tr>
                                    <tr v-if="order.total_discount > 0">
                                        <td colspan="5" class="px-3 py-1.5 text-right font-semibold text-emerald-700 dark:text-emerald-400">Descuentos de pedido</td>
                                        <td class="px-3 py-1.5 text-right tabular-nums font-bold text-emerald-700 dark:text-emerald-400">-{{ formatMoney(order.total_discount) }}</td>
                                    </tr>
                                    <tr v-if="order.amount_tax > 0">
                                        <td colspan="5" class="px-3 py-1.5 text-right font-semibold text-slate-600 dark:text-slate-400">Impuestos</td>
                                        <td class="px-3 py-1.5 text-right tabular-nums font-bold text-slate-900 dark:text-slate-100">{{ formatMoney(order.amount_tax) }}</td>
                                    </tr>
                                    <tr class="border-t border-slate-300 dark:border-slate-700">
                                        <td colspan="5" class="px-3 py-2 text-right text-sm font-extrabold text-slate-900 dark:text-white">Total</td>
                                        <td class="px-3 py-2 text-right text-sm tabular-nums font-extrabold text-slate-950 dark:text-white">{{ formatMoney(order.amount_total) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
