<script setup>
import { ref, computed, watch } from 'vue';
import { api } from '../api';
import PeriodFilterBar from './PeriodFilterBar.vue';

const props = defineProps({
    open: Boolean,
    formatMoney: Function,
});

const emit = defineEmits(['close', 'load-quotation']);

const search = ref('');
const loading = ref(false);
const quotations = ref([]);
const error = ref('');
const detailQuotation = ref(null);
const period = ref('all');
const startDate = ref('');
const endDate = ref('');

function inSelectedPeriod(dateStr) {
    if (period.value === 'all' || !dateStr) return true;
    const raw = String(dateStr).length === 10 ? `${dateStr}T12:00:00` : String(dateStr);
    const d = new Date(raw);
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

const visibleQuotations = computed(() =>
    quotations.value.filter((q) => inSelectedPeriod(q.date_order))
);

function stateLabel(state) {
    const map = {
        draft: 'Borrador',
        sent: 'Enviada',
        sale: 'Confirmada',
        done: 'Completada',
        cancel: 'Cancelada',
    };
    return map[String(state || '').toLowerCase()] || state || '—';
}

function buildShareText(q) {
    const header = [
        `Cotización: ${q.name}`,
        q.date_order ? `Fecha: ${q.date_order}` : null,
        `Cliente: ${q.partner_name || q.partner?.name || 'Cliente'}`,
        '',
    ].filter((l) => l !== null);

    const lines = Array.isArray(q.lines) && q.lines.length
        ? ['Detalle:', ...q.lines.map((l) => {
            const qty = Number(l.qty || 1);
            const price = Number(l.price_unit || 0);
            const disc = Number(l.discount || 0);
            const sub = qty * price * (1 - disc / 100);
            return `• ${qty}x ${l.name || 'Producto'} — ${props.formatMoney(sub)}`;
        }), '']
        : [];

    return [...header, ...lines, `Total: ${props.formatMoney(q.amount_total)}`].join('\n');
}

function whatsappHref(q) {
    const phone = String(q.partner_phone || q.partner?.mobile || q.partner?.phone || '').replace(/[^\d]/g, '');
    const text = encodeURIComponent(buildShareText(q));
    return phone ? `https://wa.me/${phone}?text=${text}` : `https://wa.me/?text=${text}`;
}

function emailHref(q) {
    const email = encodeURIComponent(q.partner_email || q.partner?.email || '');
    const subject = encodeURIComponent(`Cotización ${q.name}`);
    const body = encodeURIComponent(buildShareText(q));
    return `mailto:${email}?subject=${subject}&body=${body}`;
}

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
        if (isOpen) {
            detailQuotation.value = null;
            fetchList();
        }
    }
);

async function openDetail(id) {
    loading.value = true;
    error.value = '';
    try {
        const res = await api.getQuotation(id);
        detailQuotation.value = res.data;
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}

async function shareVia(id, channel) {
    try {
        const res = await api.getQuotation(id);
        const q = res.data;
        const url = channel === 'whatsapp' ? whatsappHref(q) : emailHref(q);
        window.open(url, channel === 'whatsapp' ? '_blank' : '_self');
    } catch (e) {
        error.value = e.message;
    }
}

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
    <div v-if="open" @click.self="$emit('close')" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/75 p-0 sm:p-4">
        <div class="flex max-h-[92dvh] w-full sm:max-w-4xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl border border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <!-- Header -->
            <div class="flex items-center justify-between gap-2 border-b border-slate-300 bg-slate-100 px-4 py-3 dark:border-slate-700 dark:bg-slate-950">
                <div class="flex items-center gap-2 min-w-0">
                    <button
                        v-if="detailQuotation"
                        type="button"
                        @click="detailQuotation = null"
                        class="flex h-8 items-center rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-bold text-slate-800 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                    >
                        ← Volver
                    </button>
                    <h2 class="truncate text-base font-extrabold text-slate-900 dark:text-white">
                        {{ detailQuotation ? `Cotización ${detailQuotation.name}` : 'Cotizaciones Guardadas' }}
                    </h2>
                </div>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >✕</button>
            </div>

            <!-- Search & Period -->
            <div v-if="!detailQuotation" class="space-y-2 border-b border-slate-300 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-900">
                <PeriodFilterBar
                    v-model:period="period"
                    v-model:start-date="startDate"
                    v-model:end-date="endDate"
                    @refresh="fetchList"
                />
                <div class="flex gap-2">
                    <input
                        v-model="search"
                        @keyup.enter="fetchList"
                        type="text"
                        placeholder="Buscar por número (POS-COT-...) o cliente..."
                        class="h-10 flex-1 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-slate-600 dark:bg-slate-950 dark:text-white"
                    >
                    <button type="button" @click="fetchList" class="h-10 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-500">
                        Buscar
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-y-auto p-3 space-y-2">
                <p v-if="error" class="rounded-lg border border-rose-500/40 bg-rose-50 p-3 text-xs font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ error }}</p>
                <p v-if="loading" class="py-8 text-center text-sm font-medium text-slate-500 dark:text-slate-400">Cargando cotizaciones...</p>

                <!-- Detail View -->
                <template v-else-if="detailQuotation">
                    <div class="rounded-xl border border-slate-300 bg-slate-50 p-3.5 text-xs space-y-1.5 dark:border-slate-700 dark:bg-slate-800/70">
                        <div class="flex justify-between">
                            <span class="text-slate-600 dark:text-slate-300">Cliente</span>
                            <span class="font-bold text-slate-900 dark:text-white">{{ detailQuotation.partner_name || 'Sin cliente' }}</span>
                        </div>
                        <div v-if="detailQuotation.date_order" class="flex justify-between">
                            <span class="text-slate-600 dark:text-slate-300">Fecha</span>
                            <span class="font-semibold text-slate-900 dark:text-slate-100">{{ detailQuotation.date_order }}</span>
                        </div>
                        <div v-if="detailQuotation.note" class="flex justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-300">Nota</span>
                            <span class="font-medium text-slate-800 dark:text-slate-200 text-right">{{ detailQuotation.note }}</span>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-300 overflow-hidden dark:border-slate-700">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="border-b border-slate-300 bg-slate-100 text-left text-[11px] font-bold uppercase text-slate-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300">
                                        <th class="px-3 py-2">Producto</th>
                                        <th class="px-3 py-2 text-right">Precio</th>
                                        <th class="px-3 py-2 text-right">Cant.</th>
                                        <th class="px-3 py-2 text-right">Desc.</th>
                                        <th class="px-3 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    <tr v-for="(l, i) in (detailQuotation.lines || [])" :key="i">
                                        <td class="px-3 py-2 font-semibold text-slate-900 dark:text-slate-100">{{ l.name || 'Producto' }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ formatMoney(l.price_unit) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums font-bold text-slate-900 dark:text-white">{{ l.qty }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums text-emerald-600 dark:text-emerald-400">
                                            {{ Number(l.discount || 0) > 0 ? `${l.discount}%` : '—' }}
                                        </td>
                                        <td class="px-3 py-2 text-right tabular-nums font-bold text-slate-950 dark:text-white">
                                            {{ formatMoney(Number(l.qty || 1) * Number(l.price_unit || 0) * (1 - Number(l.discount || 0) / 100)) }}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="border-t border-slate-300 bg-slate-50 dark:border-slate-700 dark:bg-slate-950/60">
                                    <tr>
                                        <td colspan="4" class="px-3 py-2 text-right text-sm font-extrabold text-slate-900 dark:text-white">Total</td>
                                        <td class="px-3 py-2 text-right text-sm tabular-nums font-extrabold text-slate-950 dark:text-white">{{ formatMoney(detailQuotation.amount_total) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                        <a
                            :href="whatsappHref(detailQuotation)"
                            target="_blank"
                            title="Enviar por WhatsApp"
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-600 text-white hover:bg-emerald-500"
                        >
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.14 1.6 5.95L0 24l6.33-1.66a11.87 11.87 0 0 0 5.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42ZM12.07 21.8h-.01a9.86 9.86 0 0 1-5.03-1.38l-.36-.21-3.76.98 1-3.66-.24-.38a9.85 9.85 0 0 1-1.51-5.25c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.82 9.82 0 0 1 2.89 6.99c0 5.46-4.44 9.9-9.88 9.9Zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                            </svg>
                        </a>
                        <a
                            :href="emailHref(detailQuotation)"
                            title="Enviar por correo"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-800 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </a>
                        <button
                            type="button"
                            @click="emit('load-quotation', detailQuotation); emit('close')"
                            class="h-9 rounded-lg bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-500"
                        >
                            Cargar en carrito
                        </button>
                    </div>
                </template>

                <!-- List View -->
                <template v-else>
                    <p v-if="!visibleQuotations.length" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">No hay cotizaciones en este periodo.</p>

                    <div v-else class="overflow-x-auto rounded-xl border border-slate-300 dark:border-slate-700">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-slate-300 bg-slate-100 text-left text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300">
                                    <th class="px-3 py-2.5 whitespace-nowrap">Cotización</th>
                                    <th class="px-3 py-2.5">Cliente</th>
                                    <th class="px-3 py-2.5 whitespace-nowrap">Fecha</th>
                                    <th class="px-3 py-2.5 whitespace-nowrap">Estado</th>
                                    <th class="px-3 py-2.5 text-right whitespace-nowrap">Total</th>
                                    <th class="px-3 py-2.5 text-right whitespace-nowrap">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <tr
                                    v-for="q in visibleQuotations"
                                    :key="q.id"
                                    class="hover:bg-slate-50 dark:hover:bg-slate-800/50"
                                >
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <button type="button" @click="openDetail(q.id)" class="tabular-nums font-bold text-blue-600 hover:underline dark:text-blue-400">
                                            {{ q.name }}
                                        </button>
                                    </td>
                                    <td class="px-3 py-2.5 font-medium text-slate-800 dark:text-slate-100">
                                        {{ q.partner?.name || 'Sin cliente' }}
                                    </td>
                                    <td class="px-3 py-2.5 tabular-nums text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                        {{ q.date_order || '—' }}
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <span class="rounded-md bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                                            {{ stateLabel(q.state) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right tabular-nums font-extrabold text-slate-950 dark:text-white whitespace-nowrap">
                                        {{ formatMoney(q.amount_total) }}
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                @click="openDetail(q.id)"
                                                title="Ver detalle"
                                                aria-label="Ver detalle"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.75 7.5-9.75 7.5S2.25 12 2.25 12z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                @click="shareVia(q.id, 'whatsapp')"
                                                title="Enviar por WhatsApp"
                                                aria-label="Enviar por WhatsApp"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white hover:bg-emerald-500"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                                                    <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.14 1.6 5.95L0 24l6.33-1.66a11.87 11.87 0 0 0 5.73 1.46h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.42ZM12.07 21.8h-.01a9.86 9.86 0 0 1-5.03-1.38l-.36-.21-3.76.98 1-3.66-.24-.38a9.85 9.85 0 0 1-1.51-5.25c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.82 9.82 0 0 1 2.89 6.99c0 5.46-4.44 9.9-9.88 9.9Zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                @click="shareVia(q.id, 'email')"
                                                title="Enviar por correo"
                                                aria-label="Enviar por correo"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                @click="selectQuotation(q.id)"
                                                class="h-8 rounded-lg bg-blue-600 px-2.5 text-[11px] font-bold text-white hover:bg-blue-500"
                                            >
                                                Cargar
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
