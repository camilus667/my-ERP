<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
    open: Boolean,
    product: Object,
    variantEntry: Object,
    productsById: Object,
    priceFor: Function,
    formatMoney: Function,
});

const emit = defineEmits(['close', 'confirm']);

const selection = ref({});

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen && props.variantEntry?.attributes) {
            const initial = {};
            for (const attr of props.variantEntry.attributes) {
                initial[attr.id] = attr.values?.[0]?.id ?? null;
            }
            selection.value = initial;
        }
    }
);

const resolvedVariant = computed(() => {
    const entry = props.variantEntry;
    if (!entry) return null;
    const chosen = Object.values(selection.value).filter((id) => id !== null && id !== undefined);
    if (chosen.length !== (entry.attributes?.length || 0)) return null;
    const signature = [...chosen].sort((a, b) => a - b).join(',');
    return entry.variants?.find((v) => [...(v.value_ids || [])].sort((a, b) => a - b).join(',') === signature) ?? null;
});

const resolvedProduct = computed(() => {
    if (!resolvedVariant.value) return null;
    if (props.productsById instanceof Map) {
        return props.productsById.get(resolvedVariant.value.id) ?? null;
    }
    return null;
});

const previewImage = computed(() => resolvedProduct.value?.image || props.product?.image || null);

function selectVal(attrId, valId) {
    selection.value = { ...selection.value, [attrId]: valId };
}
</script>

<template>
    <div v-if="open && product && variantEntry" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/70 backdrop-blur-xs p-0 sm:p-4">
        <div class="flex max-h-[90dvh] w-full sm:max-w-2xl flex-col overflow-hidden rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <div class="min-w-0">
                    <h2 class="truncate text-base font-bold">{{ product.name }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Selecciona las opciones de la variante</p>
                </div>
                <button type="button" @click="$emit('close')" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">✕</button>
            </div>

            <div class="grid flex-1 grid-cols-1 gap-4 overflow-y-auto p-4 sm:grid-cols-5">
                <!-- Left: Reference Image -->
                <div class="sm:col-span-2 flex flex-col gap-2">
                    <div class="aspect-square w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100 flex items-center justify-center dark:border-slate-800 dark:bg-slate-800">
                        <img
                            v-if="previewImage"
                            :src="previewImage"
                            :alt="resolvedProduct?.name || product.name"
                            class="h-full w-full object-cover"
                        >
                        <span v-else class="text-4xl font-bold text-slate-300 dark:text-slate-600">
                            {{ (product.name || '?')[0] }}
                        </span>
                    </div>
                    <div v-if="resolvedVariant" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950/60">
                        <p class="truncate text-xs font-semibold text-slate-700 dark:text-slate-200">
                            {{ resolvedProduct?.name || resolvedVariant.name }}
                        </p>
                        <p class="mt-0.5 font-mono text-sm font-extrabold text-blue-600 dark:text-blue-400">
                            {{ formatMoney(priceFor(resolvedVariant.id)) }}
                        </p>
                    </div>
                </div>

                <!-- Right: Variant Attributes -->
                <div class="sm:col-span-3 space-y-4">
                    <div v-for="attr in variantEntry.attributes" :key="attr.id" class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ attr.name }}</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="val in attr.values"
                                :key="val.id"
                                type="button"
                                @click="selectVal(attr.id, val.id)"
                                :class="selection[attr.id] === val.id
                                    ? 'border-blue-600 bg-blue-50 text-blue-700 ring-1 ring-blue-600 dark:border-blue-500 dark:bg-blue-500/20 dark:text-blue-300'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200'"
                                class="flex min-h-10 items-center gap-1.5 rounded-xl border px-3.5 text-sm font-semibold transition"
                            >
                                <span>{{ val.name }}</span>
                                <span v-if="val.extra_price" class="font-mono text-xs opacity-75">
                                    +{{ formatMoney(val.extra_price) }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <p v-if="!resolvedVariant" class="rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-600 dark:bg-red-500/10 dark:text-red-300">
                        Combinación de variante no disponible.
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/50">
                <button
                    type="button"
                    @click="$emit('close')"
                    class="h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    :disabled="!resolvedVariant"
                    @click="$emit('confirm', resolvedVariant.id)"
                    class="h-11 flex-1 sm:flex-none rounded-xl bg-blue-600 px-6 text-sm font-bold text-white hover:bg-blue-700 disabled:opacity-50"
                >
                    Agregar · {{ resolvedVariant ? formatMoney(priceFor(resolvedVariant.id)) : '' }}
                </button>
            </div>
        </div>
    </div>
</template>
