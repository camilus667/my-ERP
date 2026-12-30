<script setup>
import { ref, computed, watch } from 'vue';
import { api } from '../api';
import PeriodFilterBar from './PeriodFilterBar.vue';

const props = defineProps({
    open: Boolean,
    sessionId: Number,
    paymentMethods: { type: Array, default: () => [] },
    isAdmin: { type: Boolean, default: true },
    currentUserId: [Number, String],
    requireAdminForRefunds: { type: Boolean, default: false },
    receiptFormat: { type: String, default: '80mm' },
    formatMoney: Function,
});

const emit = defineEmits(['close', 'load-refund', 'notify', 'open-detail']);

const search = ref('');
const orders = ref([]);
const loading = ref(false);
const error = ref('');
const successMsg = ref('');
const refundTarget = ref(null);
const refundableLines = ref([]);
const refundQuantities = ref({});
const approvalReason = ref('');
const period = ref('all');
const startDate = ref('');
const endDate = ref('');

function inSelectedPeriod(iso) {
    if (period.value === 'all' || !iso) return true;
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return true;
    const now = new Date();
    const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    if (period.value === 'day') return d >= startOfToday;
    if (period.value === 'week') {
        const weekAgo = new Date(startOfToday);
        weekAgo.setDate(weekAgo.getDate() - 6);
        return d >= weekAgo;
    }
    if (period.value === 'month') {
        return d.getFullYear() === now.getFullYear() && d.getMonth() === now.getMonth();
    }
    if (period.value === 'year') {
        return d.getFullYear() === now.getFullYear();
    }
    if (period.value === 'custom') {
        if (startDate.value) {
            const s = new Date(`${startDate.value}T00:00:00`);
            if (d < s) return false;
        }
        if (endDate.value) {
            const e = new Date(`${endDate.value}T23:59:59`);
            if (d > e) return false;
        }
        return true;
    }
    return true;
}

const needsApproval = computed(() => props.requireAdminForRefunds && !props.isAdmin);

const visibleOrders = computed(() => {
    const base = (props.isAdmin || !props.currentUserId)
        ? orders.value
        : orders.value.filter(
            (o) => Number(o.creator_id || o.user_id) === Number(props.currentUserId)
        );
    return base.filter((o) => inSelectedPeriod(o.created_at));
});

const summaryTotal = computed(() =>
    visibleOrders.value.reduce((sum, o) => sum + Number(o.amount_total || 0), 0)
);

const paymentBreakdown = computed(() => {
    const methodMap = new Map((props.paymentMethods || []).map((m) => [Number(m.id), m.name]));
    const map = {};
    for (const o of visibleOrders.value) {
        const list = o.payments || o.payment_lines || [];
        for (const p of list) {
            const label =
                (typeof p.payment_method === 'string' ? p.payment_method : p.payment_method?.name) ||
                p.method_name ||
                p.payment_method_name ||
                methodMap.get(Number(p.payment_method_id)) ||
                'Otro';
            map[label] = (map[label] || 0) + Number(p.amount || 0);
        }
    }
    return Object.entries(map).map(([name, amount]) => ({ name, amount }));
});

function stateLabel(state) {
    const map = {
        draft: 'Borrador',
        paid: 'Pagado',
        done: 'Completado',
        invoiced: 'Facturado',
        cancelled: 'Cancelado',
        canceled: 'Cancelado',
    };
    return map[String(state || '').toLowerCase()] || state || '—';
}

function formatShortDate(iso) {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleString('es-PE', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return String(iso).slice(0, 16);
    }
}

function buildOrderShareText(o) {
    const receiptLink = `${window.location.origin}/pos/till/orders/${o.id}/receipt?format=${encodeURIComponent(props.receiptFormat)}`;
    const lines = (o.lines || []).map((l) => {
        const qty = Number(l.qty || 1);
        const price = Number(l.price_unit || 0);
        const disc = Number(l.discount || 0);
        const sub = qty * price * (1 - disc / 100);
        return `• ${qty}x ${l.product_name || l.name || 'Producto'} — ${props.formatMoney(sub)}`;
    });
    return [
        `Pedido: ${o.reference || o.name}`,
        `Cliente: ${o.partner?.name || 'Cliente ocasional'}`,
        `Estado: ${stateLabel(o.state)}`,
        '',
        ...(lines.length ? ['Detalle:', ...lines, ''] : []),
        `Total: ${props.formatMoney(o.amount_total)}`,
        `Recibo: ${receiptLink}`,
    ].join('\n');
}

function orderWhatsappUrl(o) {
    return `https://wa.me/?text=${encodeURIComponent(buildOrderShareText(o))}`;
}

function orderEmailUrl(o) {
    const subject = encodeURIComponent(`Comprobante ${o.reference || o.name}`);
    const body = encodeURIComponent(buildOrderShareText(o));
    return `mailto:?subject=${subject}&body=${body}`;
}

async function loadOrders() {
    if (!props.sessionId) return;
    loading.value = true;
    error.value = '';
    successMsg.value = '';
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
            approvalReason.value = '';
            loadOrders();
        }
    }
);

async function startRefund(order) {
    loading.value = true;
    error.value = '';
    successMsg.value = '';
    approvalReason.value = '';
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
        if (needsApproval.value) {
            await api.createApproval({
                order_id: refundTarget.value.id,
                type: 'refund',
                reason: approvalReason.value.trim() || 'Solicitud de devolución desde POS',
                payload: { quantities },
            });
            successMsg.value = 'Solicitud enviada al administrador para aprobación.';
            emit('notify', 'Devolución enviada para aprobación del administrador');
            refundTarget.value = null;
            return;
        }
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
    <div v-if="open" @click.self="$emit('close')" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/75 p-0 sm:p-4">
        <div class="flex max-h-[92dvh] w-full sm:max-w-4xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl border border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <!-- Header -->
            <div class="flex items-center justify-between gap-2 border-b border-slate-300 bg-slate-100 px-4 py-3 dark:border-slate-700 dark:bg-slate-950">
                <div class="flex items-center gap-2 min-w-0">
                    <button
                        v-if="refundTarget"
                        type="button"
                        @click="refundTarget = null"
                        class="flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-bold text-slate-800 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                    >
                        ← Volver
                    </button>
                    <h2 class="truncate text-base font-extrabold text-slate-900 dark:text-white">
                        {{ refundTarget
                            ? `${needsApproval ? 'Pedir devolución' : 'Devolución'} · ${refundTarget.reference || refundTarget.name}`
                            : (isAdmin ? 'Historial de Ventas (Sesión)' : 'Mis Ventas (Sesión)') }}
                    </h2>
                </div>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >✕</button>
            </div>

            <!-- Summary & Search -->
            <div v-if="!refundTarget" class="space-y-2 border-b border-slate-300 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900">
                <PeriodFilterBar
                    v-model:period="period"
                    v-model:start-date="startDate"
                    v-model:end-date="endDate"
                    @refresh="loadOrders"
                />
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                    <div>
                        <span class="font-medium text-slate-600 dark:text-slate-300">Pedidos:</span>
                        <strong class="ml-1 tabular-nums text-slate-900 dark:text-white">{{ visibleOrders.length }}</strong>
                    </div>
                    <div v-if="paymentBreakdown.length" class="flex flex-wrap items-center gap-2 text-slate-700 dark:text-slate-200">
                        <span v-for="pm in paymentBreakdown" :key="pm.name" class="rounded-md border border-slate-300 bg-slate-50 px-2 py-0.5 dark:border-slate-600 dark:bg-slate-800">
                            {{ pm.name }}: <strong class="tabular-nums text-slate-900 dark:text-white">{{ formatMoney(pm.amount) }}</strong>
                        </span>
                    </div>
                    <div>
                        <span class="font-medium text-slate-600 dark:text-slate-300">Total:</span>
                        <strong class="ml-1 tabular-nums text-blue-600 dark:text-blue-400">{{ formatMoney(summaryTotal) }}</strong>
                    </div>
                </div>
                <div class="flex gap-2">
                    <input
                        v-model="search"
                        @keyup.enter="loadOrders"
                        type="text"
                        placeholder="Buscar por referencia, ticket o cliente..."
                        class="h-10 flex-1 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-950 dark:text-white"
                    >
                    <button type="button" @click="loadOrders" class="h-10 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-500">Buscar</button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-3 space-y-2">
                <p v-if="error" class="rounded-xl bg-red-50 p-3 text-xs text-red-600 dark:bg-red-500/10 dark:text-red-300">{{ error }}</p>
                <p v-if="successMsg" class="rounded-xl bg-emerald-50 p-3 text-xs text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ successMsg }}</p>
                <p v-if="loading" class="py-8 text-center text-sm text-slate-500">Cargando...</p>

                <template v-else-if="refundTarget">
                    <div v-if="needsApproval" class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-300">
                        Esta devolución requiere aprobación del administrador. Indica el motivo para enviar la solicitud.
                        <input
                            v-model="approvalReason"
                            type="text"
                            placeholder="Motivo de devolución o cancelación..."
                            class="mt-2 h-9 w-full rounded-lg border border-amber-300 bg-white px-2.5 text-xs text-slate-900 dark:border-amber-500/40 dark:bg-slate-950 dark:text-white"
                        >
                    </div>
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
                    <p v-if="!visibleOrders.length" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">Aún no hay ventas en esta sesión.</p>
                    <div v-else class="overflow-x-auto rounded-xl border border-slate-300 dark:border-slate-700">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-slate-300 bg-slate-100 text-left text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300">
                                    <th class="px-3 py-2.5 whitespace-nowrap">Pedido</th>
                                    <th class="px-3 py-2.5">Cliente</th>
                                    <th class="px-3 py-2.5 whitespace-nowrap">Fecha</th>
                                    <th class="px-3 py-2.5 whitespace-nowrap">Estado</th>
                                    <th class="px-3 py-2.5 text-right whitespace-nowrap">Total</th>
                                    <th class="px-3 py-2.5 text-right whitespace-nowrap">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <tr
                                    v-for="o in visibleOrders"
                                    :key="o.id"
                                    class="hover:bg-slate-50 dark:hover:bg-slate-800/50"
                                >
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <button type="button" @click="$emit('open-detail', o.id)" class="tabular-nums font-bold text-blue-600 hover:underline dark:text-blue-400">
                                            {{ o.reference || o.name }}
                                        </button>
                                    </td>
                                    <td class="px-3 py-2.5 font-medium text-slate-800 dark:text-slate-100">
                                        {{ o.partner?.name || 'Cliente ocasional' }}
                                    </td>
                                    <td class="px-3 py-2.5 tabular-nums text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                        {{ formatShortDate(o.created_at) }}
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <span class="rounded-md bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                                            {{ stateLabel(o.state) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right tabular-nums font-extrabold text-slate-950 dark:text-white whitespace-nowrap">
                                        {{ formatMoney(o.amount_total) }}
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                @click="$emit('open-detail', o.id)"
                                                title="Ver detalle"
                                                aria-label="Ver detalle"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.75 7.5-9.75 7.5S2.25 12 2.25 12z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                            </button>
                                            <a
                                                :href="orderWhatsappUrl(o)"
                                                target="_blank"
                                                title="Enviar por WhatsApp"
                                                aria-label="Enviar por WhatsApp"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white hover:bg-emerald-500"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                                                    <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.14 1.6 5.95L0 24l6.33-1.66a11.87 11.87 0 0 0 5.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42ZM12.07 21.8h-.01a9.86 9.86 0 0 1-5.03-1.38l-.36-.21-3.76.98 1-3.66-.24-.38a9.85 9.85 0 0 1-1.51-5.25c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.82 9.82 0 0 1 2.89 6.99c0 5.46-4.44 9.9-9.88 9.9Zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                                                </svg>
                                            </a>
                                            <a
                                                :href="orderEmailUrl(o)"
                                                title="Enviar por correo"
                                                aria-label="Enviar por correo"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                </svg>
                                            </a>
                                            <a
                                                :href="`/pos/till/orders/${o.id}/receipt?format=${encodeURIComponent(receiptFormat)}`"
                                                target="_blank"
                                                title="Imprimir recibo"
                                                aria-label="Imprimir recibo"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                                                </svg>
                                            </a>
                                            <button
                                                type="button"
                                                @click="startRefund(o)"
                                                :title="needsApproval ? 'Pedir devolución' : 'Devolver'"
                                                class="h-8 rounded-lg bg-rose-600 px-2.5 text-[11px] font-bold text-white hover:bg-rose-500"
                                            >
                                                {{ needsApproval ? 'Devolución' : 'Devolver' }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
            </div>

            <div v-if="refundTarget" class="flex justify-end gap-2 border-t border-slate-200 p-3 dark:border-slate-800">
                <button type="button" @click="refundTarget = null" class="h-10 rounded-xl border border-slate-300 px-4 text-xs font-bold dark:border-slate-700">Volver</button>
                <button type="button" :disabled="loading" @click="confirmRefund" class="h-10 rounded-xl bg-rose-600 px-5 text-xs font-bold text-white hover:bg-rose-500">
                    {{ needsApproval ? 'Enviar devolución' : 'Preparar devolución' }}
                </button>
            </div>
        </div>
    </div>
</template>
