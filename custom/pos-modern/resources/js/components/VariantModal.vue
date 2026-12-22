<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue';

const props = defineProps({
    open: Boolean,
    product: Object,
    variantEntry: Object,
    productsById: Object,
    stockById: Object,
    attributeValueMeta: Object,
    priceFor: Function,
    formatMoney: Function,
});

const emit = defineEmits(['close', 'confirm']);

function onEscapeKey(e) {
    if (!props.open) return;
    if (e.key === 'Escape' || e.code === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        emit('close');
    }
}

onMounted(() => {
    window.addEventListener('keydown', onEscapeKey, true);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onEscapeKey, true);
});

const SIZE_RANK_MAP = {
    XXXS: 10, '3XS': 10,
    XXS: 20, '2XS': 20,
    XS: 30,
    S: 40, SMALL: 40, CH: 40,
    M: 50, MEDIUM: 50, MEDIANA: 50, MEDIANO: 50,
    L: 60, LARGE: 60, GRANDE: 60, G: 60,
    XL: 70, 'EXTRA LARGE': 70, XG: 70,
    XXL: 80, '2XL': 80, 'DOBLE XL': 80, XXG: 80,
    XXXL: 90, '3XL': 90, 'TRIPLE XL': 90,
    XXXXL: 100, '4XL': 100,
    XXXXXL: 110, '5XL': 110,
};

function logicalOptionRank(optName) {
    const raw = String(optName || '').trim().toUpperCase();
    if (!raw) return null;

    if (SIZE_RANK_MAP[raw] !== undefined) {
        return SIZE_RANK_MAP[raw];
    }

    const token = raw.split(/[\s(/,-]+/)[0];
    if (token && SIZE_RANK_MAP[token] !== undefined) {
        return SIZE_RANK_MAP[token];
    }

    const numMatch = raw.match(/^(?:TALLA\s*)?(\d+(?:\.\d+)?)(?:\s*\/\s*\d+)?$/);
    if (numMatch) {
        return 1000 + parseFloat(numMatch[1]);
    }

    return null;
}

const variantCards = computed(() => {
    const entry = props.variantEntry;
    if (!entry?.variants?.length) return [];
    const parentPrefix = props.product?.name ? `${props.product.name} - ` : '';
    const metaMap = props.attributeValueMeta || {};

    return entry.variants
        .map((v) => {
            const prod = props.productsById instanceof Map ? props.productsById.get(v.id) : null;
            const metas = (v.value_ids || [])
                .map((id) => metaMap[id] || metaMap[String(id)])
                .filter(Boolean)
                .sort((a, b) => Number(a.attr_sort ?? 0) - Number(b.attr_sort ?? 0));

            let label = '';
            if (metas.length) {
                label = metas.map((m) => `${m.attr_name} ${m.opt_name}`).join(' · ');
            } else {
                const rawName = prod?.name || v.name || '';
                label = parentPrefix && rawName.startsWith(parentPrefix)
                    ? rawName.slice(parentPrefix.length)
                    : rawName;
            }

            const sortTuple = metas.map((m) => {
                const manualSort = Number(m.opt_sort ?? 0);
                if (m.manual_order) {
                    return [0, manualSort];
                }
                const logical = logicalOptionRank(m.opt_name);
                return logical !== null ? [0, logical] : [1, manualSort];
            });
            const code = prod?.reference || prod?.sku || prod?.barcode || '';
            const stock = props.stockById && props.stockById[v.id] !== undefined
                ? Number(props.stockById[v.id])
                : null;

            return {
                id: v.id,
                label,
                code,
                stock,
                sortTuple,
                price: props.priceFor ? props.priceFor(v.id) : 0,
            };
        })
        .sort((a, b) => {
            const len = Math.max(a.sortTuple.length, b.sortTuple.length);
            for (let i = 0; i < len; i++) {
                const [aGroup, aVal] = a.sortTuple[i] ?? [1, 0];
                const [bGroup, bVal] = b.sortTuple[i] ?? [1, 0];
                if (aGroup !== bGroup) return aGroup - bGroup;
                if (aVal !== bVal) return aVal - bVal;
            }
            return a.id - b.id;
        });
});
</script>

<template>
    <div
        v-if="open && product && variantEntry"
        @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/70 backdrop-blur-xs p-0 sm:p-4"
    >
        <div class="flex max-h-[88dvh] w-full sm:max-w-3xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-2.5 dark:border-slate-800">
                <h2 class="truncate text-sm sm:text-base font-bold text-slate-900 dark:text-white">{{ product.name }}</h2>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
                    title="Cerrar (Esc)"
                >
                    ✕
                </button>
            </div>

            <!-- Body -->
            <div class="grid min-h-0 flex-1 grid-cols-1 gap-4 overflow-hidden p-4 sm:grid-cols-12">
                <!-- Left: Fixed Parent Product Image -->
                <div class="sm:col-span-4 flex flex-col items-center text-center">
                    <div class="aspect-square w-36 sm:w-full max-w-[200px] overflow-hidden rounded-xl border border-slate-200 bg-slate-100 flex items-center justify-center dark:border-slate-800 dark:bg-slate-800">
                        <img
                            v-if="product.image"
                            :src="product.image"
                            :alt="product.name"
                            class="h-full w-full object-cover"
                        >
                        <span v-else class="text-4xl font-bold text-slate-300 dark:text-slate-600">
                            {{ (product.name || '?')[0] }}
                        </span>
                    </div>
                    <p class="mt-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 line-clamp-2">
                        {{ product.name }}
                    </p>
                    <p class="mt-0.5 text-[11px] font-bold text-blue-600 dark:text-blue-400">
                        Varias Opciones ({{ variantCards.length }})
                    </p>
                </div>

                <!-- Right: Modern Compact Variant Cards Grid -->
                <div class="sm:col-span-8 min-h-0 overflow-y-auto pr-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <button
                            v-for="v in variantCards"
                            :key="v.id"
                            type="button"
                            @click="$emit('confirm', v)"
                            class="group flex w-full flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/80 px-3 py-2.5 text-left transition-all duration-150 hover:border-blue-500/70 hover:bg-white hover:shadow-md hover:shadow-blue-500/5 active:scale-[0.98] dark:border-slate-800 dark:bg-slate-950/70 dark:hover:border-blue-500/60 dark:hover:bg-slate-900"
                        >
                            <div class="flex w-full items-center justify-between gap-2">
                                <span class="min-w-0 truncate text-xs font-bold text-slate-900 group-hover:text-blue-600 dark:text-slate-100 dark:group-hover:text-blue-400">
                                    {{ v.label }}
                                </span>
                                <span class="shrink-0 tabular-nums text-xs font-extrabold text-blue-600 dark:text-blue-400">
                                    {{ formatMoney(v.price) }}
                                </span>
                            </div>

                            <div class="mt-1.5 flex w-full items-center justify-between gap-2 text-[11px]">
                                <span
                                    class="min-w-0 truncate font-medium text-slate-500 dark:text-slate-400"
                                    :title="v.code || ''"
                                >
                                    {{ v.code || '—' }}
                                </span>
                                <span
                                    v-if="v.stock !== null"
                                    class="shrink-0 rounded-md px-1.5 py-0.5 font-semibold tabular-nums"
                                    :class="v.stock > 0
                                        ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-rose-500/10 text-rose-600 dark:text-rose-400'"
                                >
                                    {{ v.stock }} u.
                                </span>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
