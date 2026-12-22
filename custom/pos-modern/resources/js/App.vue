<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { api } from './api';
import { offlineStore } from './offline';
import { createTranslator } from './i18n';
import PaymentModal from './components/PaymentModal.vue';
import QuotationsModal from './components/QuotationsModal.vue';
import CustomerModal from './components/CustomerModal.vue';
import ReceiptModal from './components/ReceiptModal.vue';
import VariantModal from './components/VariantModal.vue';
import SessionHistoryModal from './components/SessionHistoryModal.vue';
import CashClosingModal from './components/CashClosingModal.vue';

const rootEl = document.getElementById('pos-modern-app');
const meta = {
    locale: rootEl?.dataset.locale || 'es',
    userName: rootEl?.dataset.userName || 'Cajero',
    brandLogo: rootEl?.dataset.brandLogo || '',
    darkBrandLogo: rootEl?.dataset.darkBrandLogo || '',
    backOffice: rootEl?.dataset.backOffice || '/admin',
    classicPos: rootEl?.dataset.classicPos || '/pos',
    logoutUrl: rootEl?.dataset.logoutUrl || '/pos/sign-out',
};
const t = createTranslator(meta.locale);

const loading = ref(true);
const errorMsg = ref('');
const toastMsg = ref('');
const registers = ref([]);
const boot = ref(null);
const modern = ref({ settings: {}, discounts: [] });

// Network & Offline Queue
const isOffline = ref(typeof navigator !== 'undefined' ? !navigator.onLine : false);
const pendingOrders = ref([]);
const syncingQueue = ref(false);

const activeTab = ref('products'); // mobile: 'products' | 'cart'
const viewMode = ref('grid'); // 'grid' | 'list'
const search = ref('');
const selectedCategoryId = ref(null);
const darkMode = ref(document.documentElement.classList.contains('dark'));
const menuOpen = ref(false);

// Cart state
const cart = ref([]);
const selectedCustomer = ref(null);
const documentMode = ref('receipt'); // 'receipt' | 'invoice' | 'quotation'
const selectedDiscount = ref(null);
const manualDiscountPct = ref(0);
const couponInput = ref('');
const note = ref('');
const refundedOrderId = ref(null);

// Modals
const showPayment = ref(false);
const showQuotations = ref(false);
const showCustomer = ref(false);
const showReceipt = ref(false);
const showHistory = ref(false);
const showCashClosing = ref(false);
const receiptResult = ref(null);
const submitting = ref(false);

// Variant modal
const variantModalProduct = ref(null);

// Opening control modal
const pendingOpeningSession = ref(null);
const openingCash = ref('0');

// PIN modal
const pinModal = ref({ open: false, value: '', error: '', onSuccess: null });

function notify(msg) {
    toastMsg.value = msg;
    setTimeout(() => {
        if (toastMsg.value === msg) toastMsg.value = '';
    }, 3200);
}

function toggleTheme() {
    darkMode.value = !darkMode.value;
    document.documentElement.classList.toggle('dark', darkMode.value);
    localStorage.setItem('theme', darkMode.value ? 'dark' : 'light');
}

const currency = computed(() => {
    const list = boot.value?.currencies || [];
    const targetId = boot.value?.company?.currency_id || boot.value?.config?.currency_id;
    const cur = list.find((c) => c.id === targetId) || list[0];
    return {
        symbol: cur?.symbol || '$',
        precision: cur?.decimal_places ?? 2,
        position: cur?.position || 'before',
    };
});

function formatMoney(val) {
    const n = Number(val || 0);
    const sign = n < 0 ? '-' : '';
    const num = Math.abs(n).toFixed(currency.value.precision);
    return currency.value.position === 'after'
        ? `${sign}${num} ${currency.value.symbol}`
        : `${sign}${currency.value.symbol}${num}`;
}

function parseRgb(color) {
    if (!color || typeof color !== 'string') return null;
    const str = color.trim();
    const rgbMatch = str.match(/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/i);
    if (rgbMatch) {
        return [Number(rgbMatch[1]), Number(rgbMatch[2]), Number(rgbMatch[3])];
    }
    const hexMatch = str.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
    if (hexMatch) {
        let h = hexMatch[1];
        if (h.length === 3) h = h.split('').map((c) => c + c).join('');
        return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
    }
    return null;
}

function contrastTextFor(color) {
    const rgb = parseRgb(color);
    if (!rgb) return null;
    const [r, g, b] = rgb;
    // YIQ perceived brightness (yellow ~208 -> dark text, deep blue ~58 -> white text)
    const yiq = (r * 299 + g * 587 + b * 114) / 1000;
    return yiq >= 150 ? '#0f172a' : '#ffffff';
}

function categoryChipStyle(cat) {
    if (!cat?.color) return {};
    const textColor = contrastTextFor(cat.color);
    return {
        backgroundColor: cat.color,
        borderColor: cat.color,
        ...(textColor ? { color: textColor } : {}),
    };
}

const categories = computed(() => {
    const sysCats = modern.value?.system_categories || [];
    const posCats = boot.value?.categories || [];
    return sysCats.length ? sysCats : posCats;
});

const productsById = computed(() => {
    const map = new Map();
    for (const p of boot.value?.products || []) {
        map.set(p.id, p);
    }
    return map;
});

const variantsByProduct = computed(() => {
    const map = new Map();
    for (const entry of boot.value?.variants || []) {
        map.set(entry.product_id, entry);
    }
    return map;
});

// Only parent/template products (parent_id === null) are shown in the grid, matching core POS
const products = computed(() => {
    const list = boot.value?.products || [];
    const q = search.value.trim().toLowerCase();
    const sysCatMap = modern.value?.product_category_map || {};
    return list.filter((p) => {
        if (p.parent_id !== null && p.parent_id !== undefined) return false;
        if (selectedCategoryId.value) {
            const catIds = p.pos_category_ids || p.category_ids || (p.pos_category_id ? [p.pos_category_id] : []);
            const sysCatId = sysCatMap[p.id] ?? p.category_id;
            if (!catIds.includes(selectedCategoryId.value) && sysCatId !== selectedCategoryId.value) {
                return false;
            }
        }
        if (!q) return true;
        return (
            (p.name || '').toLowerCase().includes(q) ||
            (p.barcode || '').toLowerCase().includes(q) ||
            (p.reference || '').toLowerCase().includes(q) ||
            (p.sku || '').toLowerCase().includes(q)
        );
    });
});

function priceForProductId(productId) {
    const priceMap = boot.value?.prices;
    if (priceMap && priceMap[productId] !== undefined) {
        return Number(priceMap[productId]);
    }
    const p = productsById.value.get(productId);
    return Number(p?.price ?? p?.list_price ?? 0);
}

function productPrice(product) {
    return priceForProductId(product.id);
}

function productStock(product) {
    const stockMap = boot.value?.stock;
    if (!stockMap || stockMap[product.id] === undefined) return null;
    return Number(stockMap[product.id]);
}

function hasVariants(product) {
    return variantsByProduct.value.has(product.id);
}

function pickProduct(product) {
    if (variantsByProduct.value.has(product.id)) {
        variantModalProduct.value = product;
        return;
    }
    addProductLine(product);
}

function confirmVariantSelection(selected) {
    const variantId = typeof selected === 'object' && selected !== null ? selected.id : selected;
    const liveLabel = typeof selected === 'object' && selected !== null ? selected.label : null;
    const parentName = variantModalProduct.value?.name;
    const variantProduct = productsById.value.get(variantId);
    variantModalProduct.value = null;
    if (variantProduct) {
        const displayName = parentName && liveLabel ? `${parentName} - ${liveLabel}` : variantProduct.name;
        addProductLine({ ...variantProduct, name: displayName });
    }
}

function addProductLine(product) {
    const existing = cart.value.find((l) => l.product_id === product.id && !l.refunded_order_line_id);
    if (existing) {
        existing.qty += 1;
    } else {
        cart.value.push({
            uuid: crypto.randomUUID(),
            product_id: product.id,
            name: product.name,
            price_unit: priceForProductId(product.id),
            qty: 1,
            discount: 0,
            tax_ids: product.tax_ids || [],
            uom_id: product.uom_id || null,
        });
    }
}

function handleSearchEnter() {
    const q = search.value.trim().toLowerCase();
    if (!q) return;
    // Exact barcode match can resolve directly to a variant or parent
    const exactBarcode = (boot.value?.products || []).find(
        (p) => (p.barcode || '').toLowerCase() === q
    );
    if (exactBarcode) {
        if (variantsByProduct.value.has(exactBarcode.id)) {
            pickProduct(exactBarcode);
        } else {
            addProductLine(exactBarcode);
        }
        search.value = '';
        return;
    }
    if (products.value.length === 1) {
        pickProduct(products.value[0]);
        search.value = '';
    }
}

function updateQty(line, delta) {
    const next = Number((line.qty + delta).toFixed(3));
    if (next === 0) {
        cart.value = cart.value.filter((l) => l.uuid !== line.uuid);
    } else {
        line.qty = next;
    }
}

function clearCart() {
    cart.value = [];
    selectedDiscount.value = null;
    manualDiscountPct.value = 0;
    note.value = '';
    refundedOrderId.value = null;
}

const cartCount = computed(() =>
    cart.value.reduce((sum, l) => sum + Math.abs(Number(l.qty || 0)), 0)
);

const grossSubtotal = computed(() =>
    cart.value.reduce((sum, l) => {
        const lineNet = Number(l.qty) * Number(l.price_unit) * (1 - Number(l.discount || 0) / 100);
        return sum + lineNet;
    }, 0)
);

const cartDiscountAmount = computed(() => {
    const base = grossSubtotal.value;
    if (base <= 0) return 0;
    if (selectedDiscount.value) {
        const d = selectedDiscount.value;
        if (base < Number(d.min_amount || 0)) return 0;
        let amt = d.type === 'fixed' ? Number(d.value) : base * (Number(d.value) / 100);
        if (d.max_discount_amount && Number(d.max_discount_amount) > 0) {
            amt = Math.min(amt, Number(d.max_discount_amount));
        }
        return Math.min(amt, base);
    }
    if (manualDiscountPct.value > 0) {
        return base * (Math.min(100, Number(manualDiscountPct.value)) / 100);
    }
    return 0;
});

const effectiveGlobalPct = computed(() => {
    if (grossSubtotal.value <= 0 || cartDiscountAmount.value <= 0) return 0;
    return (cartDiscountAmount.value / grossSubtotal.value) * 100;
});

const estimatedTax = computed(() => {
    const taxesMap = new Map((boot.value?.taxes || []).map((t) => [t.id, t]));
    const ratio = grossSubtotal.value > 0 ? (grossSubtotal.value - cartDiscountAmount.value) / grossSubtotal.value : 1;
    let totalTax = 0;
    for (const line of cart.value) {
        const lineNet = Number(line.qty) * Number(line.price_unit) * (1 - Number(line.discount || 0) / 100) * ratio;
        for (const taxId of line.tax_ids || []) {
            const tax = taxesMap.get(taxId);
            if (!tax) continue;
            const amount = Number(tax.amount || 0);
            if (tax.amount_type === 'percent' || !tax.amount_type) {
                totalTax += lineNet * (amount / 100);
            }
        }
    }
    return totalTax;
});

const grandTotal = computed(() =>
    Number((grossSubtotal.value - cartDiscountAmount.value + estimatedTax.value).toFixed(2))
);

async function refreshPendingQueue() {
    try {
        pendingOrders.value = await offlineStore.getPendingOrders();
    } catch {
        pendingOrders.value = [];
    }
}

async function syncPendingQueue() {
    if (isOffline.value || syncingQueue.value) return;
    await refreshPendingQueue();
    if (!pendingOrders.value.length) return;
    syncingQueue.value = true;
    let synced = 0;
    try {
        for (const entry of pendingOrders.value) {
            try {
                const res = await api.syncOrder(entry.payload);
                if (!res.errors?.length) {
                    await offlineStore.removePendingOrder(entry.uuid);
                    synced++;
                }
            } catch {
                // Keep in queue for retry
            }
        }
        await refreshPendingQueue();
        if (synced > 0) {
            notify(`Sincronizadas ${synced} venta(s) offline`);
        }
    } finally {
        syncingQueue.value = false;
    }
}

async function init() {
    loading.value = true;
    errorMsg.value = '';
    await refreshPendingQueue();
    try {
        const regRes = await api.getRegisters();
        registers.value = regRes.data || [];
        await offlineStore.setCache('registers', registers.value);
        if (regRes.own_session_id) {
            await enterSession(regRes.own_session_id);
        }
    } catch (e) {
        // Offline fallback from IndexedDB
        const cachedRegs = await offlineStore.getCache('registers').catch(() => null);
        const lastSessionId = await offlineStore.getCache('last_session_id').catch(() => null);
        if (lastSessionId) {
            const cachedBoot = await offlineStore.getCache(`boot_${lastSessionId}`).catch(() => null);
            const cachedModern = cachedBoot ? await offlineStore.getCache(`modern_${cachedBoot.config.id}`).catch(() => null) : null;
            if (cachedBoot) {
                boot.value = cachedBoot;
                modern.value = cachedModern || { settings: {}, discounts: [] };
                notify('Modo Offline activo (datos locales)');
                loading.value = false;
                return;
            }
        }
        if (cachedRegs) {
            registers.value = cachedRegs;
        } else {
            errorMsg.value = e.message;
        }
    } finally {
        loading.value = false;
    }
}

async function selectRegister(reg) {
    loading.value = true;
    errorMsg.value = '';
    try {
        const res = await api.openSession(reg.id);
        const session = res.data;
        if (session.state === 'opening_control') {
            pendingOpeningSession.value = session;
            openingCash.value = String(session.cash_balance_start ?? 0);
            loading.value = false;
            return;
        }
        await enterSession(session.id);
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        loading.value = false;
    }
}

async function confirmOpeningControl() {
    if (!pendingOpeningSession.value) return;
    loading.value = true;
    try {
        const s = await api.confirmOpening(pendingOpeningSession.value.id, openingCash.value);
        pendingOpeningSession.value = null;
        await enterSession(s.data.id);
    } catch (e) {
        errorMsg.value = e.message;
        loading.value = false;
    }
}

async function enterSession(sessionId) {
    try {
        const bootRes = await api.bootSession(sessionId);
        boot.value = bootRes.data;
        const modRes = await api.bootModern(boot.value.config.id);
        modern.value = modRes;
        await offlineStore.setCache('last_session_id', sessionId);
        await offlineStore.setCache(`boot_${sessionId}`, boot.value);
        await offlineStore.setCache(`modern_${boot.value.config.id}`, modRes);
    } catch (e) {
        const cachedBoot = await offlineStore.getCache(`boot_${sessionId}`).catch(() => null);
        if (!cachedBoot) throw e;
        boot.value = cachedBoot;
        modern.value = (await offlineStore.getCache(`modern_${cachedBoot.config.id}`).catch(() => null)) || { settings: {}, discounts: [] };
        notify('Cargado desde caché offline');
    }
    const defMode = modern.value.settings?.default_document_mode || 'receipt';
    documentMode.value = defMode;
    syncPendingQueue();
}

function requestPinIfNeeded(needsPin, callback) {
    if (!needsPin || !modern.value.settings?.has_supervisor_pin) {
        callback();
        return;
    }
    pinModal.value = { open: true, value: '', error: '', onSuccess: callback };
}

async function submitPin() {
    try {
        await api.verifyPin(boot.value.config.id, pinModal.value.value);
        const cb = pinModal.value.onSuccess;
        pinModal.value.open = false;
        cb?.();
    } catch {
        pinModal.value.error = 'PIN incorrecto';
    }
}

function applyPresetDiscount(discount) {
    if (selectedDiscount.value?.id === discount.id) {
        selectedDiscount.value = null;
        return;
    }
    requestPinIfNeeded(discount.requires_pin, () => {
        manualDiscountPct.value = 0;
        selectedDiscount.value = discount;
        notify(`Descuento aplicado: ${discount.name}`);
    });
}

function applyCouponCode() {
    const code = couponInput.value.trim().toLowerCase();
    if (!code) return;
    const found = (modern.value.discounts || []).find(
        (d) => (d.code || '').toLowerCase() === code
    );
    if (!found) {
        notify('Cupón no encontrado o expirado');
        return;
    }
    applyPresetDiscount(found);
    couponInput.value = '';
}

function applyManualDiscount(pct) {
    const val = Math.min(100, Math.max(0, Number(pct || 0)));
    requestPinIfNeeded(modern.value.settings?.require_pin_for_manual_discount, () => {
        selectedDiscount.value = null;
        manualDiscountPct.value = val;
    });
}

async function handlePrimaryAction() {
    if (!cart.value.length) return;

    if (documentMode.value === 'quotation') {
        if (isOffline.value) {
            notify('Las cotizaciones requieren conexión al servidor');
            return;
        }
        if (!selectedCustomer.value) {
            showCustomer.value = true;
            notify('Selecciona un cliente para guardar la cotización');
            return;
        }
        submitting.value = true;
        try {
            const res = await api.createQuotation({
                config_id: boot.value.config.id,
                partner_id: selectedCustomer.value.id,
                discount_id: selectedDiscount.value?.id ?? null,
                manual_discount_pct: manualDiscountPct.value || 0,
                note: note.value || null,
                lines: cart.value.map((l) => ({
                    product_id: l.product_id,
                    qty: l.qty,
                    price_unit: l.price_unit,
                    discount: l.discount || 0,
                    uom_id: l.uom_id,
                })),
            });
            receiptResult.value = {
                kind: 'quotation',
                reference: res.data.name,
                total: res.data.amount_total,
                orderId: res.data.id,
            };
            showReceipt.value = true;
            clearCart();
        } catch (e) {
            notify(e.message);
        } finally {
            submitting.value = false;
        }
        return;
    }

    showPayment.value = true;
}

async function confirmSalePayment(paymentLines) {
    submitting.value = true;
    const extraPct = effectiveGlobalPct.value;
    const orderUuid = crypto.randomUUID();
    const payload = {
        uuid: orderUuid,
        config_id: boot.value.config.id,
        session_id: boot.value.session.id,
        partner_id: selectedCustomer.value?.id ?? null,
        is_to_invoice: documentMode.value === 'invoice',
        refunded_order_id: refundedOrderId.value ?? null,
        note: note.value || (selectedDiscount.value ? `Descuento: ${selectedDiscount.value.name}` : null),
        lines: cart.value.map((l) => {
            const lineDisc = Number(l.discount || 0);
            const combinedDisc = lineDisc > 0 ? lineDisc : Number(extraPct.toFixed(4));
            return {
                uuid: crypto.randomUUID(),
                product_id: l.product_id,
                qty: l.qty,
                price_unit: l.price_unit,
                discount: Math.min(100, Math.max(0, combinedDisc)),
                tax_ids: l.tax_ids || [],
                ...(l.refunded_order_line_id ? { refunded_order_line_id: l.refunded_order_line_id } : {}),
            };
        }),
        payments: paymentLines,
    };

    try {
        if (isOffline.value) {
            throw new TypeError('Offline');
        }
        const res = await api.syncOrder(payload);
        if (res.errors?.length) {
            throw new Error(res.errors[0]?.message || 'Error al sincronizar venta');
        }
        const created = res.data?.[0];
        showPayment.value = false;
        receiptResult.value = {
            kind: 'sale',
            reference: created?.reference || 'Venta registrada',
            total: created?.amount_total ?? grandTotal.value,
            is_to_invoice: documentMode.value === 'invoice',
            orderId: created?.id,
        };
        showReceipt.value = true;
        clearCart();
    } catch (e) {
        // Queue in IndexedDB if offline / network error
        if (isOffline.value || e instanceof TypeError || e.message?.includes('Failed to fetch')) {
            await offlineStore.queueOrder({
                uuid: orderUuid,
                created_at: Date.now(),
                total: grandTotal.value,
                payload,
            });
            await refreshPendingQueue();
            showPayment.value = false;
            receiptResult.value = {
                kind: 'sale',
                reference: `OFFLINE-${orderUuid.slice(0, 8).toUpperCase()}`,
                total: grandTotal.value,
                is_to_invoice: false,
                orderId: null,
            };
            showReceipt.value = true;
            clearCart();
            notify('Venta guardada offline. Se sincronizará al volver la conexión.');
        } else {
            notify(e.message);
        }
    } finally {
        submitting.value = false;
    }
}

function loadQuotationIntoCart(quotation) {
    selectedCustomer.value = quotation.partner_id
        ? { id: quotation.partner_id, name: quotation.partner_name }
        : null;
    selectedDiscount.value = null;
    manualDiscountPct.value = 0;
    refundedOrderId.value = null;
    note.value = `Desde cotización ${quotation.name}`;

    cart.value = (quotation.lines || []).map((l) => {
        const prod = productsById.value.get(l.product_id);
        return {
            uuid: crypto.randomUUID(),
            product_id: l.product_id,
            name: l.name || prod?.name || 'Producto',
            price_unit: Number(l.price_unit || 0),
            qty: Number(l.qty || 1),
            discount: Number(l.discount || 0),
            tax_ids: prod?.tax_ids || [],
            uom_id: l.uom_id || prod?.uom_id || null,
        };
    });

    if (documentMode.value === 'quotation') {
        documentMode.value = modern.value.settings?.allow_receipt_mode ? 'receipt' : 'invoice';
    }
    activeTab.value = 'cart';
    notify(`Cotización ${quotation.name} cargada`);
}

function loadRefundIntoCart(pendingRefund) {
    clearCart();
    refundedOrderId.value = pendingRefund.refunded_order_id ?? null;
    selectedCustomer.value = pendingRefund.partner_id
        ? { id: pendingRefund.partner_id, name: pendingRefund.partner_name || 'Cliente' }
        : null;
    note.value = `Devolución`;
    cart.value = (pendingRefund.lines || []).map((l) => ({
        uuid: crypto.randomUUID(),
        product_id: l.product_id,
        name: l.product_name || productsById.value.get(l.product_id)?.name || 'Producto',
        price_unit: Number(l.price_unit || 0),
        qty: -Math.abs(Number(l.qty || 1)),
        discount: Number(l.discount || 0),
        tax_ids: l.tax_ids || [],
        refunded_order_line_id: l.refunded_order_line_id || l.id,
    }));
    documentMode.value = 'receipt';
    activeTab.value = 'cart';
    notify('Devolución cargada en el carrito');
}

let stockRefreshInFlight = false;
let stockPollTimer = null;

async function refreshLiveCatalogAndStock() {
    const sessionId = boot.value?.session?.id;
    const configId = boot.value?.config?.id;
    if (!sessionId || !configId || isOffline.value || !navigator.onLine || stockRefreshInFlight) {
        return;
    }
    if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
        return;
    }
    stockRefreshInFlight = true;
    try {
        const [bootRes, modRes] = await Promise.all([
            api.bootSession(sessionId),
            api.bootModern(configId),
        ]);
        if (bootRes?.data) {
            boot.value = bootRes.data;
            offlineStore.setCache(`boot_${sessionId}`, boot.value).catch(() => {});
        }
        if (modRes) {
            modern.value = modRes;
            offlineStore.setCache(`modern_${configId}`, modRes).catch(() => {});
        }
    } catch {
        // Silent background sync: keep current state if network/server hiccups
    } finally {
        stockRefreshInFlight = false;
    }
}

function onVisibilityChange() {
    if (document.visibilityState === 'visible') {
        refreshLiveCatalogAndStock();
    }
}

function onOnline() {
    isOffline.value = false;
    syncPendingQueue();
    refreshLiveCatalogAndStock();
}
function onOffline() {
    isOffline.value = true;
}

function onKeyDown(e) {
    if (e.key !== 'Escape' && e.code !== 'Escape') return;
    if (pinModal.value.open) {
        pinModal.value.open = false;
    } else if (variantModalProduct.value) {
        variantModalProduct.value = null;
    } else if (showPayment.value) {
        showPayment.value = false;
    } else if (showQuotations.value) {
        showQuotations.value = false;
    } else if (showHistory.value) {
        showHistory.value = false;
    } else if (showCashClosing.value) {
        showCashClosing.value = false;
    } else if (showCustomer.value) {
        showCustomer.value = false;
    } else if (showReceipt.value) {
        showReceipt.value = false;
    } else if (pendingOpeningSession.value) {
        pendingOpeningSession.value = null;
    } else if (menuOpen.value) {
        menuOpen.value = false;
    }
}

onMounted(() => {
    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);
    window.addEventListener('keydown', onKeyDown, true);
    window.addEventListener('focus', refreshLiveCatalogAndStock);
    document.addEventListener('visibilitychange', onVisibilityChange);
    stockPollTimer = setInterval(refreshLiveCatalogAndStock, 8000);
    init();
});

onBeforeUnmount(() => {
    window.removeEventListener('online', onOnline);
    window.removeEventListener('offline', onOffline);
    window.removeEventListener('keydown', onKeyDown, true);
    window.removeEventListener('focus', refreshLiveCatalogAndStock);
    document.removeEventListener('visibilitychange', onVisibilityChange);
    if (stockPollTimer) {
        clearInterval(stockPollTimer);
        stockPollTimer = null;
    }
});
</script>

<template>
    <div class="flex h-[100dvh] flex-col overflow-hidden bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Toast -->
        <div v-if="toastMsg" class="fixed bottom-20 left-1/2 z-[60] -translate-x-1/2 rounded-full bg-slate-900 px-4 py-2 text-xs font-semibold text-white shadow-lg dark:bg-white dark:text-slate-900">
            {{ toastMsg }}
        </div>

        <!-- Header 52px -->
        <header class="flex h-[52px] flex-none items-center justify-between border-b border-slate-200 bg-white px-3 sm:px-4 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex min-w-0 items-center gap-2.5">
                <img
                    v-if="darkMode ? (meta.darkBrandLogo || meta.brandLogo) : meta.brandLogo"
                    :src="darkMode ? (meta.darkBrandLogo || meta.brandLogo) : meta.brandLogo"
                    alt=""
                    class="h-[2.15rem] w-[2.15rem] flex-none rounded-full object-cover border border-slate-300/60 dark:border-white/15"
                >
                <div v-else class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-blue-600 text-sm font-black text-white shadow-xs">
                    POS
                </div>
                <div class="min-w-0 flex items-center gap-2">
                    <h1 class="truncate text-sm font-bold">{{ t('posTitle') }}</h1>
                    <span v-if="boot?.config?.name" class="hidden md:inline rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        {{ boot.config.name }}
                    </span>
                    <button
                        v-if="isOffline || pendingOrders.length"
                        type="button"
                        @click="syncPendingQueue"
                        :class="isOffline ? 'bg-amber-500/20 text-amber-400 border-amber-500/40' : 'bg-blue-500/20 text-blue-400 border-blue-500/40'"
                        class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                    >
                        {{ isOffline ? 'Offline' : (syncingQueue ? 'Sincronizando...' : `Pendientes: ${pendingOrders.length}`) }}
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <button
                    v-if="boot"
                    type="button"
                    @click="showQuotations = true"
                    class="flex h-9 items-center rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                >
                    {{ t('quotations') }}
                </button>

                <button
                    v-if="boot"
                    type="button"
                    @click="showHistory = true"
                    class="hidden sm:flex h-9 items-center rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                >
                    {{ t('history') }}
                </button>

                <button
                    type="button"
                    @click="toggleTheme"
                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800"
                    title="Cambiar tema"
                >
                    {{ darkMode ? '☀️' : '🌙' }}
                </button>

                <div class="relative">
                    <button
                        type="button"
                        @click="menuOpen = !menuOpen"
                        class="flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800"
                    >
                        <span class="hidden sm:inline max-w-[110px] truncate">{{ meta.userName }}</span>
                        <span>☰</span>
                    </button>
                    <div
                        v-if="menuOpen"
                        @click="menuOpen = false"
                        class="absolute right-0 mt-2 w-52 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl z-50 dark:border-slate-700 dark:bg-slate-900"
                    >
                        <button v-if="boot" type="button" @click="showHistory = true" class="block sm:hidden w-full rounded-lg px-3 py-2 text-left text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-800">
                            Historial / Devoluciones
                        </button>
                        <button v-if="boot" type="button" @click="showCashClosing = true" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-800">
                            Control y Cierre de Caja
                        </button>
                        <button v-if="boot" type="button" @click="boot = null" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-800">
                            Cambiar de caja
                        </button>
                        <a :href="meta.classicPos" class="block rounded-lg px-3 py-2 text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-800">
                            Ir al POS Clásico
                        </a>
                        <a :href="meta.backOffice" class="block rounded-lg px-3 py-2 text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-800">
                            Panel Admin (ERP)
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Loading -->
        <div v-if="loading" class="flex flex-1 items-center justify-center p-6">
            <p class="text-sm font-semibold text-slate-500">Cargando terminal...</p>
        </div>

        <!-- Error -->
        <div v-else-if="errorMsg && !boot" class="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center">
            <p class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-600 dark:bg-red-500/10 dark:text-red-300">{{ errorMsg }}</p>
            <button type="button" @click="init" class="h-10 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white">Reintentar</button>
        </div>

        <!-- Register Picker -->
        <div v-else-if="!boot" class="flex-1 overflow-y-auto p-4 sm:p-8">
            <div class="mx-auto max-w-4xl">
                <h2 class="text-xl font-bold">Selecciona una Caja Registradora</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Abre o retoma una sesión para comenzar a vender o cotizar.</p>

                <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="reg in registers"
                        :key="reg.id"
                        class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-base font-bold">{{ reg.name }}</h3>
                                <span
                                    :class="reg.session_state ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                >
                                    {{ reg.session_state ? 'Abierta' : 'Cerrada' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ reg.warehouse_name || 'Almacén principal' }}</p>
                        </div>

                        <button
                            type="button"
                            @click="selectRegister(reg)"
                            class="mt-5 h-11 w-full rounded-xl bg-blue-600 text-sm font-bold text-white hover:bg-blue-700"
                        >
                            {{ reg.session_state ? 'Entrar a Caja' : 'Abrir Sesión' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main POS Workspace -->
        <div v-else class="flex min-h-0 flex-1 flex-col lg:flex-row overflow-hidden">
            <!-- Mobile Tab Bar -->
            <div class="flex flex-none border-b border-slate-200 bg-white lg:hidden dark:border-slate-800 dark:bg-slate-900">
                <button
                    type="button"
                    @click="activeTab = 'products'"
                    :class="activeTab === 'products' ? 'border-b-2 border-blue-600 text-blue-600 bg-blue-50/50 dark:bg-blue-500/10 dark:text-blue-400' : 'text-slate-600 dark:text-slate-400'"
                    class="flex-1 py-3 text-sm font-bold"
                >
                    Productos
                </button>
                <button
                    type="button"
                    @click="activeTab = 'cart'"
                    :class="activeTab === 'cart' ? 'border-b-2 border-blue-600 text-blue-600 bg-blue-50/50 dark:bg-blue-500/10 dark:text-blue-400' : 'text-slate-600 dark:text-slate-400'"
                    class="flex flex-1 items-center justify-center gap-2 py-3 text-sm font-bold"
                >
                    <span>Carrito</span>
                    <span v-if="cartCount > 0" class="rounded-full bg-blue-600 px-2 py-0.5 text-[11px] text-white">
                        {{ +cartCount.toFixed(2) }}
                    </span>
                </button>
            </div>

            <!-- Left: Catalog -->
            <section
                :class="activeTab === 'products' ? 'flex' : 'hidden lg:flex'"
                class="min-h-0 min-w-0 flex-1 flex-col bg-slate-50 dark:bg-slate-950"
            >
                <!-- Category Chips -->
                <div class="flex items-center gap-2 overflow-x-auto scrollbar-hide border-b border-slate-200 bg-white px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                    <button
                        type="button"
                        @click="selectedCategoryId = null"
                        :class="!selectedCategoryId ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700'"
                        class="flex-none rounded-full border px-3.5 py-1.5 text-xs font-semibold"
                    >
                        Todos
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        type="button"
                        @click="selectedCategoryId = cat.id"
                        :style="categoryChipStyle(cat)"
                        :class="[
                            cat.color
                                ? (selectedCategoryId === cat.id ? 'ring-2 ring-white/90 ring-offset-2 ring-offset-slate-900 shadow-sm' : 'opacity-90 hover:opacity-100')
                                : (selectedCategoryId === cat.id ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700')
                        ]"
                        class="flex-none rounded-full border px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap transition"
                    >
                        {{ cat.name }}
                    </button>
                </div>

                <!-- Search & View Mode -->
                <div class="flex items-center gap-2 border-b border-slate-200 bg-white px-3 py-2 dark:border-slate-800 dark:bg-slate-900">
                    <input
                        v-model="search"
                        @keydown.enter.prevent="handleSearchEnter"
                        type="text"
                        placeholder="Buscar producto, SKU o código de barras..."
                        class="h-10 min-w-0 flex-1 rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm focus:border-blue-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:focus:bg-slate-900"
                    >
                    <button
                        type="button"
                        @click="viewMode = viewMode === 'grid' ? 'list' : 'grid'"
                        class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800"
                    >
                        {{ viewMode === 'grid' ? 'Lista' : 'Cuadrícula' }}
                    </button>
                </div>

                <!-- Product Grid / List -->
                <div class="flex-1 overflow-y-auto p-3 pb-24 lg:pb-3">
                    <div
                        v-if="viewMode === 'grid'"
                        class="pos-product-grid"
                    >
                        <button
                            v-for="p in products"
                            :key="p.id"
                            type="button"
                            @click="pickProduct(p)"
                            class="relative flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white text-left transition hover:border-blue-500 active:scale-[0.98] dark:border-slate-800 dark:bg-slate-900"
                        >
                            <span
                                v-if="hasVariants(p)"
                                class="absolute right-1.5 top-1.5 z-10 rounded-md bg-blue-600/90 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-xs"
                            >
                                Variantes
                            </span>
                            <div v-if="boot.config.show_product_images" class="aspect-[4/3] w-full bg-slate-100 dark:bg-slate-800 overflow-hidden flex items-center justify-center">
                                <img v-if="p.image" :src="p.image" :alt="p.name" class="h-full w-full object-cover">
                                <span v-else class="text-xl font-bold text-slate-300 dark:text-slate-600">{{ (p.name || '?')[0] }}</span>
                            </div>
                            <div class="flex flex-1 flex-col p-2.5">
                                <span class="line-clamp-2 text-xs font-semibold leading-snug">{{ p.name }}</span>
                                <div class="mt-auto flex items-end justify-between pt-2">
                                    <span class="tabular-nums text-sm font-extrabold text-blue-600 dark:text-blue-400">
                                        {{ formatMoney(productPrice(p)) }}
                                    </span>
                                    <span v-if="!hasVariants(p) && productStock(p) !== null" class="text-[10px] font-semibold text-slate-400">
                                        {{ productStock(p) }} u.
                                    </span>
                                </div>
                            </div>
                        </button>
                    </div>

                    <div v-else class="space-y-2">
                        <button
                            v-for="p in products"
                            :key="p.id"
                            type="button"
                            @click="pickProduct(p)"
                            class="flex w-full items-center justify-between rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left hover:border-blue-500 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="truncate text-sm font-semibold">{{ p.name }}</p>
                                    <span v-if="hasVariants(p)" class="rounded bg-blue-600/20 px-1.5 py-0.5 text-[10px] font-bold text-blue-400">Variantes</span>
                                </div>
                                <p class="text-xs text-slate-500">{{ p.barcode || p.sku || '' }}</p>
                            </div>
                            <span class="tabular-nums text-sm font-extrabold text-blue-600 dark:text-blue-400">
                                {{ formatMoney(productPrice(p)) }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Mobile sticky bottom bar -->
                <div
                    v-if="cart.length"
                    class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-between border-t border-slate-200 bg-white px-4 py-2.5 shadow-lg lg:hidden dark:border-slate-800 dark:bg-slate-900"
                >
                    <div>
                        <p class="text-[11px] text-slate-500">{{ +cartCount.toFixed(2) }} artículos</p>
                        <p class="tabular-nums text-lg font-extrabold text-blue-600 dark:text-blue-400">{{ formatMoney(grandTotal) }}</p>
                    </div>
                    <button
                        type="button"
                        @click="activeTab = 'cart'"
                        class="h-11 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white"
                    >
                        Ver Carrito →
                    </button>
                </div>
            </section>

            <!-- Right: Cart & Checkout -->
            <aside
                :class="activeTab === 'cart' ? 'flex' : 'hidden lg:flex'"
                class="min-h-0 w-full lg:w-[400px] flex-none flex-col border-l border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
            >
                <!-- Customer + Document Mode Switcher -->
                <div class="space-y-2 border-b border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950/50">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="showCustomer = true"
                            class="flex h-10 min-w-0 flex-1 items-center justify-between rounded-xl border border-slate-200 bg-white px-3 text-left text-xs font-semibold hover:border-blue-400 dark:border-slate-700 dark:bg-slate-900"
                        >
                            <span class="truncate">{{ selectedCustomer ? selectedCustomer.name : 'Cliente ocasional (General)' }}</span>
                            <span class="ml-2 text-blue-600 dark:text-blue-400">Cambiar</span>
                        </button>
                        <button
                            v-if="selectedCustomer"
                            type="button"
                            @click="selectedCustomer = null"
                            class="flex h-10 w-10 flex-none items-center justify-center rounded-xl border border-slate-200 bg-white text-xs text-red-500 dark:border-slate-700 dark:bg-slate-900"
                            title="Quitar cliente"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- 3-Way Document Mode -->
                    <div class="grid grid-cols-3 gap-1 rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-950">
                        <button
                            v-if="modern.settings?.allow_receipt_mode !== false"
                            type="button"
                            @click="documentMode = 'receipt'"
                            :class="documentMode === 'receipt'
                                ? 'bg-emerald-600 text-white shadow-sm'
                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100'"
                            class="rounded-lg py-1.5 text-xs font-bold transition"
                        >
                            Solo Recibo
                        </button>
                        <button
                            v-if="modern.settings?.allow_invoice_mode !== false"
                            type="button"
                            @click="documentMode = 'invoice'"
                            :class="documentMode === 'invoice'
                                ? 'bg-blue-600 text-white shadow-sm'
                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100'"
                            class="rounded-lg py-1.5 text-xs font-bold transition"
                        >
                            Factura
                        </button>
                        <button
                            v-if="modern.settings?.allow_quotation_mode !== false"
                            type="button"
                            @click="documentMode = 'quotation'"
                            :class="documentMode === 'quotation'
                                ? 'bg-amber-600 text-white shadow-sm'
                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100'"
                            class="rounded-lg py-1.5 text-xs font-bold transition"
                        >
                            Cotización
                        </button>
                    </div>
                </div>

                <!-- Cart Lines -->
                <div class="flex-1 overflow-y-auto p-3 space-y-2">
                    <div v-if="!cart.length" class="flex h-full flex-col items-center justify-center py-10 text-center text-slate-400">
                        <p class="text-sm font-medium">El carrito está vacío</p>
                        <p class="mt-1 text-xs">Toca un producto o escanea un código de barras.</p>
                    </div>

                    <div
                        v-for="line in cart"
                        :key="line.uuid"
                        class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 p-2.5 dark:border-slate-800"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-bold">{{ line.name }}</p>
                            <p class="text-[11px] text-slate-500">
                                {{ formatMoney(line.price_unit) }} c/u
                                <span v-if="line.discount > 0" class="text-emerald-600 font-semibold">(-{{ line.discount }}%)</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-1">
                            <button type="button" @click="updateQty(line, -1)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-sm font-bold dark:border-slate-700">−</button>
                            <span class="w-8 text-center tabular-nums text-xs font-bold">{{ line.qty }}</span>
                            <button type="button" @click="updateQty(line, 1)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-sm font-bold dark:border-slate-700">+</button>
                        </div>

                        <div class="w-20 text-right tabular-nums text-xs font-extrabold tabular-nums">
                            {{ formatMoney(line.qty * line.price_unit * (1 - (line.discount || 0) / 100)) }}
                        </div>
                    </div>
                </div>

                <!-- Preset Discounts & Coupons -->
                <div class="border-t border-slate-200 bg-slate-50/70 px-3 py-2 space-y-2 dark:border-slate-800 dark:bg-slate-950/40">
                    <div v-if="modern.discounts?.length" class="flex items-center gap-1.5 overflow-x-auto scrollbar-hide">
                        <button
                            v-for="d in modern.discounts"
                            :key="d.id"
                            type="button"
                            @click="applyPresetDiscount(d)"
                            :class="selectedDiscount?.id === d.id ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'"
                            class="flex-none rounded-lg border px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap"
                        >
                            {{ d.name }}
                        </button>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <input
                            v-model="couponInput"
                            @keydown.enter.prevent="applyCouponCode"
                            type="text"
                            placeholder="Cupón..."
                            class="h-8 min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs dark:border-slate-700 dark:bg-slate-900"
                        >
                        <button type="button" @click="applyCouponCode" class="h-8 rounded-lg bg-slate-800 px-2.5 text-[11px] font-bold text-white dark:bg-slate-700">Aplicar</button>
                        <input
                            v-if="modern.settings?.allow_manual_discount !== false"
                            :value="manualDiscountPct"
                            @change="applyManualDiscount($event.target.value)"
                            type="number"
                            min="0"
                            max="100"
                            placeholder="% Desc."
                            class="h-8 w-16 rounded-lg border border-slate-300 bg-white px-2 text-right tabular-nums text-xs dark:border-slate-700 dark:bg-slate-900"
                            title="Descuento manual (%)"
                        >
                    </div>
                </div>

                <!-- Totals & Primary Action -->
                <div class="border-t border-slate-200 p-3 space-y-2 dark:border-slate-800">
                    <div class="space-y-1 text-xs">
                        <div class="flex justify-between text-slate-500">
                            <span>Subtotal</span>
                            <span class="tabular-nums">{{ formatMoney(grossSubtotal) }}</span>
                        </div>
                        <div v-if="cartDiscountAmount > 0" class="flex justify-between font-semibold text-emerald-600">
                            <span>Descuento {{ selectedDiscount ? `(${selectedDiscount.name})` : '' }}</span>
                            <span class="tabular-nums">-{{ formatMoney(cartDiscountAmount) }}</span>
                        </div>
                        <div v-if="estimatedTax > 0" class="flex justify-between text-slate-500">
                            <span>Impuestos</span>
                            <span class="tabular-nums">{{ formatMoney(estimatedTax) }}</span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-1.5 text-base font-extrabold dark:border-slate-800">
                            <span>Total</span>
                            <span class="tabular-nums text-blue-600 dark:text-blue-400 tabular-nums">{{ formatMoney(grandTotal) }}</span>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button
                            v-if="cart.length"
                            type="button"
                            @click="clearCart"
                            class="h-12 rounded-xl border border-slate-300 px-3 text-xs font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300"
                        >
                            {{ t('clear') }}
                        </button>
                        <button
                            type="button"
                            :disabled="!cart.length || submitting"
                            @click="handlePrimaryAction"
                            :class="documentMode === 'quotation'
                                ? 'bg-amber-600 hover:bg-amber-700'
                                : (documentMode === 'invoice' ? 'bg-blue-600 hover:bg-blue-700' : 'bg-emerald-600 hover:bg-emerald-700')"
                            class="h-12 flex-1 rounded-xl text-sm font-extrabold text-white shadow-sm disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <template v-if="documentMode === 'quotation'">
                                {{ t('saveQuotation') }} · {{ formatMoney(grandTotal) }}
                            </template>
                            <template v-else-if="documentMode === 'invoice'">
                                {{ t('chargeInvoice') }} · {{ formatMoney(grandTotal) }}
                            </template>
                            <template v-else>
                                {{ t('chargeReceipt') }} · {{ formatMoney(grandTotal) }}
                            </template>
                        </button>
                    </div>
                </div>
            </aside>
        </div>

        <!-- Opening Control Modal -->
        <div v-if="pendingOpeningSession" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl dark:bg-slate-900">
                <h2 class="text-base font-bold">Apertura de Caja</h2>
                <p class="mt-1 text-xs text-slate-500">Ingresa el efectivo inicial en gaveta para comenzar.</p>
                <input
                    v-model="openingCash"
                    type="number"
                    step="0.01"
                    min="0"
                    class="mt-4 h-11 w-full rounded-xl border border-slate-300 px-3 tabular-nums text-lg font-bold dark:border-slate-700 dark:bg-slate-950"
                >
                <div class="mt-4 flex gap-2">
                    <button type="button" @click="pendingOpeningSession = null" class="h-11 flex-1 rounded-xl border border-slate-300 text-xs font-bold dark:border-slate-700">Cancelar</button>
                    <button type="button" @click="confirmOpeningControl" class="h-11 flex-1 rounded-xl bg-blue-600 text-xs font-bold text-white">Abrir Caja</button>
                </div>
            </div>
        </div>

        <!-- Supervisor PIN Modal -->
        <div v-if="pinModal.open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="w-full max-w-xs rounded-2xl bg-white p-5 shadow-2xl dark:bg-slate-900">
                <h2 class="text-base font-bold">Autorización Supervisor</h2>
                <p class="mt-1 text-xs text-slate-500">Ingresa el PIN para aplicar este descuento.</p>
                <input
                    v-model="pinModal.value"
                    @keydown.enter.prevent="submitPin"
                    type="password"
                    inputmode="numeric"
                    placeholder="PIN"
                    class="mt-3 h-11 w-full rounded-xl border border-slate-300 px-3 text-center tabular-nums text-lg tracking-widest dark:border-slate-700 dark:bg-slate-950"
                >
                <p v-if="pinModal.error" class="mt-2 text-xs text-red-500">{{ pinModal.error }}</p>
                <div class="mt-4 flex gap-2">
                    <button type="button" @click="pinModal.open = false" class="h-10 flex-1 rounded-xl border border-slate-300 text-xs font-bold dark:border-slate-700">Cancelar</button>
                    <button type="button" @click="submitPin" class="h-10 flex-1 rounded-xl bg-blue-600 text-xs font-bold text-white">Verificar</button>
                </div>
            </div>
        </div>

        <VariantModal
            :open="Boolean(variantModalProduct)"
            :product="variantModalProduct"
            :variant-entry="variantModalProduct ? variantsByProduct.get(variantModalProduct.id) : null"
            :products-by-id="productsById"
            :stock-by-id="boot?.stock || {}"
            :attribute-value-meta="modern?.attribute_value_meta || {}"
            :price-for="priceForProductId"
            :format-money="formatMoney"
            @close="variantModalProduct = null"
            @confirm="confirmVariantSelection"
        />

        <PaymentModal
            :open="showPayment"
            :total="grandTotal"
            :payment-methods="boot?.payment_methods || []"
            :document-mode="documentMode"
            :customer="selectedCustomer"
            :format-money="formatMoney"
            :submitting="submitting"
            @close="showPayment = false"
            @open-customer="showPayment = false; showCustomer = true"
            @confirm="confirmSalePayment"
        />

        <QuotationsModal
            :open="showQuotations"
            :format-money="formatMoney"
            @close="showQuotations = false"
            @load-quotation="loadQuotationIntoCart"
        />

        <SessionHistoryModal
            :open="showHistory"
            :session-id="boot?.session?.id"
            :format-money="formatMoney"
            @close="showHistory = false"
            @load-refund="loadRefundIntoCart"
        />

        <CashClosingModal
            :open="showCashClosing"
            :session-id="boot?.session?.id"
            :format-money="formatMoney"
            @close="showCashClosing = false"
            @notify="notify"
            @session-closed="boot = null; init()"
        />

        <CustomerModal
            :open="showCustomer"
            @close="showCustomer = false"
            @select="selectedCustomer = $event"
        />

        <ReceiptModal
            :open="showReceipt"
            :result="receiptResult"
            :format-money="formatMoney"
            @close="showReceipt = false"
        />
    </div>
</template>
