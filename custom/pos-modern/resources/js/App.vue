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
import OrderDetailModal from './components/OrderDetailModal.vue';

const rootEl = document.getElementById('pos-modern-app');
const meta = {
    locale: rootEl?.dataset.locale || 'es',
    userName: rootEl?.dataset.userName || 'Cajero',
    userEmail: rootEl?.dataset.userEmail || '',
    userAvatar: rootEl?.dataset.userAvatar || '',
    brandLogo: rootEl?.dataset.brandLogo || '',
    darkBrandLogo: rootEl?.dataset.darkBrandLogo || '',
    backOffice: rootEl?.dataset.backOffice || '/admin',
    logoutUrl: rootEl?.dataset.logoutUrl || '/saas/logout',
    defaultConfigId: Number(rootEl?.dataset.defaultConfigId || 0) || null,
};
const userAvatar = ref(meta.userAvatar);
const avatarInput = ref(null);
const uploadingAvatar = ref(false);

function triggerAvatarPicker() {
    avatarInput.value?.click();
}

async function onAvatarSelected(e) {
    const file = e.target?.files?.[0];
    if (!file) return;
    uploadingAvatar.value = true;
    try {
        const res = await api.uploadAvatar(file);
        if (res?.avatar_url) {
            userAvatar.value = `${res.avatar_url}?t=${Date.now()}`;
            notify('Foto de perfil actualizada');
        }
    } catch (err) {
        notify(err.message || 'No se pudo actualizar la foto');
    } finally {
        uploadingAvatar.value = false;
        if (e.target) e.target.value = '';
    }
}
const userInitials = computed(() => {
    const parts = String(meta.userName || 'U').trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return (parts[0] || 'U').slice(0, 2).toUpperCase();
});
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
const detailOrderId = ref(null);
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

function categoryChipStyle(cat, isActive) {
    if (!cat?.color) return {};
    const rgb = parseRgb(cat.color);
    if (!rgb) return {};
    const [r, g, b] = rgb;
    if (isActive) {
        return {
            background: `linear-gradient(135deg, rgba(${r}, ${g}, ${b}, 0.95), rgba(${r}, ${g}, ${b}, 0.78))`,
            borderColor: `rgba(${r}, ${g}, ${b}, 0.9)`,
            color: contrastTextFor(cat.color) || '#ffffff',
            boxShadow: `0 4px 14px -3px rgba(${r}, ${g}, ${b}, 0.55)`,
        };
    }
    return {
        backgroundColor: `rgba(${r}, ${g}, ${b}, 0.10)`,
        borderColor: `rgba(${r}, ${g}, ${b}, 0.28)`,
    };
}

function categoryDotStyle(cat, isActive) {
    if (!cat?.color) return {};
    if (isActive) {
        const textColor = contrastTextFor(cat.color);
        return { backgroundColor: textColor || '#ffffff', opacity: '0.9' };
    }
    return {
        backgroundColor: cat.color,
        boxShadow: `0 0 0 2px ${cat.color}26`,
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

function productPriceRange(product) {
    const entry = variantsByProduct.value.get(product.id);
    if (!entry?.variants?.length) return null;
    const prices = entry.variants
        .map((v) => priceForProductId(v.id))
        .filter((n) => Number.isFinite(n));
    if (!prices.length) return null;
    return { min: Math.min(...prices), max: Math.max(...prices) };
}

function isProductPriceRange(product) {
    const range = productPriceRange(product);
    return Boolean(range && Math.abs(range.min - range.max) > 0.0001);
}

function formatProductPrice(product) {
    const range = productPriceRange(product);
    if (!range) {
        return formatMoney(productPrice(product));
    }
    if (Math.abs(range.min - range.max) > 0.0001) {
        const minStr = formatMoney(range.min);
        const maxNum = Math.abs(Number(range.max || 0)).toFixed(currency.value.precision);
        return `${minStr} – ${maxNum}`;
    }
    return formatMoney(range.min);
}

function productStock(product) {
    const stockMap = boot.value?.stock;
    if (!stockMap) return null;
    const entry = variantsByProduct.value.get(product.id);
    if (entry?.variants?.length) {
        let hasAny = false;
        let total = 0;
        for (const v of entry.variants) {
            if (stockMap[v.id] !== undefined && stockMap[v.id] !== null) {
                total += Number(stockMap[v.id]);
                hasAny = true;
            }
        }
        return hasAny ? total : (stockMap[product.id] !== undefined ? Number(stockMap[product.id]) : null);
    }
    if (stockMap[product.id] === undefined) return null;
    return Number(stockMap[product.id]);
}

const lowStockThreshold = computed(() => Number(modern.value.settings?.low_stock_threshold ?? 5));
const ghostOutOfStock = computed(() => Boolean(modern.value.settings?.ghost_out_of_stock ?? true));

function isOutOfStock(product) {
    const stock = productStock(product);
    return stock !== null && stock <= 0;
}

function isLowStock(product) {
    const stock = productStock(product);
    return stock !== null && stock > 0 && stock <= lowStockThreshold.value;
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
    if (modern.value?.default_customer) {
        selectedCustomer.value = modern.value.default_customer;
    }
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

const rawSubtotal = computed(() =>
    cart.value.reduce((sum, l) => sum + Number(l.qty) * Number(l.price_unit), 0)
);

const lineDiscountAmount = computed(() =>
    Math.max(0, rawSubtotal.value - grossSubtotal.value)
);

const totalDiscountAmount = computed(() =>
    cartDiscountAmount.value + lineDiscountAmount.value
);

const hasAnyDiscount = computed(() =>
    Boolean(selectedDiscount.value || manualDiscountPct.value > 0 || lineDiscountAmount.value > 0.001)
);

const cartDiscountAmount = computed(() => {
    const base = grossSubtotal.value;
    if (base <= 0) return 0;
    if (selectedDiscount.value) {
        const d = selectedDiscount.value;
        if (base < Number(d.min_amount || 0)) return 0;
        let amt = 0;
        if (d.scope === 'line') {
            for (const line of cart.value) {
                const lineQty = Math.abs(Number(line.qty || 0));
                const lineNet = Number(line.qty) * Number(line.price_unit) * (1 - Number(line.discount || 0) / 100);
                if (lineNet <= 0) continue;
                const lineDisc = d.type === 'fixed'
                    ? Math.min(Number(d.value) * lineQty, lineNet)
                    : lineNet * (Number(d.value) / 100);
                amt += lineDisc;
            }
        } else {
            amt = d.type === 'fixed' ? Number(d.value) : base * (Number(d.value) / 100);
        }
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

        const params = new URLSearchParams(window.location.search);
        const requestedConfigId = Number(params.get('config') || 0) || meta.defaultConfigId || 0;
        if (requestedConfigId) {
            const match = registers.value.find((r) => Number(r.id) === requestedConfigId);
            if (match) {
                await selectRegister(match);
                return;
            }
        }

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
        if (reg.live_session?.id) {
            if (reg.live_session.state === 'opening_control') {
                pendingOpeningSession.value = reg.live_session;
                openingCash.value = String(reg.live_session.cash_balance_start ?? 0);
                loading.value = false;
                return;
            }
            await enterSession(reg.live_session.id, reg.id);
            return;
        }
        const res = await api.openSession(reg.id);
        const session = res.data;
        if (session.state === 'opening_control') {
            pendingOpeningSession.value = session;
            openingCash.value = String(session.cash_balance_start ?? 0);
            loading.value = false;
            return;
        }
        await enterSession(session.id, reg.id);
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

function applySessionDefaults() {
    const defMode = modern.value.settings?.default_document_mode || 'receipt';
    documentMode.value = defMode;

    if (modern.value.user_default_category_id && !selectedCategoryId.value) {
        selectedCategoryId.value = Number(modern.value.user_default_category_id);
    }

    if (!selectedCustomer.value) {
        if (modern.value.default_customer) {
            selectedCustomer.value = modern.value.default_customer;
        } else {
            const partners = boot.value?.partners || [];
            const defCustomerId = modern.value.settings?.default_customer_id;
            const preferred = defCustomerId
                ? partners.find((p) => Number(p.id) === Number(defCustomerId))
                : partners.find((p) => (p.name || '').toLowerCase().includes('cliente sin nombre'));
            if (preferred) {
                selectedCustomer.value = preferred;
            }
        }
    }
}

async function enterSession(sessionId, knownConfigId = null) {
    // 1. Instant stale-while-revalidate from IndexedDB (0 ms perceived load)
    const cachedBoot = await offlineStore.getCache(`boot_${sessionId}`).catch(() => null);
    const cacheConfigId = knownConfigId || cachedBoot?.config?.id;
    const cachedModern = cacheConfigId
        ? await offlineStore.getCache(`modern_${cacheConfigId}`).catch(() => null)
        : null;

    if (cachedBoot) {
        boot.value = cachedBoot;
        modern.value = cachedModern || { settings: {}, discounts: [] };
        applySessionDefaults();
        loading.value = false;
    }

    // 2. Fetch fresh data in parallel (no sequential waterfall)
    try {
        if (cacheConfigId) {
            const [bootRes, modRes] = await Promise.all([
                api.bootSession(sessionId),
                api.bootModern(cacheConfigId),
            ]);
            boot.value = bootRes.data;
            modern.value = modRes;
        } else {
            const bootRes = await api.bootSession(sessionId);
            boot.value = bootRes.data;
            modern.value = await api.bootModern(boot.value.config.id);
        }
        lastStockRefreshAt = Date.now();
        offlineStore.setCache('last_session_id', sessionId).catch(() => {});
        offlineStore.setCache(`boot_${sessionId}`, boot.value).catch(() => {});
        offlineStore.setCache(`modern_${boot.value.config.id}`, modern.value).catch(() => {});
        applySessionDefaults();
    } catch (e) {
        if (!cachedBoot) throw e;
        notify('Cargado desde caché offline');
    }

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

function formatDiscountValue(d) {
    if (!d) return '';
    const raw = Number(d.value || 0);
    const valStr = d.type === 'fixed'
        ? formatMoney(raw)
        : `${Number(raw.toFixed(2))}%`;
    const scopeStr = d.scope === 'line' ? 'c/u' : 'Total';
    return `${valStr} · ${scopeStr}`;
}

function clearActiveDiscount() {
    selectedDiscount.value = null;
    manualDiscountPct.value = 0;
    for (const l of cart.value) {
        l.discount = 0;
    }
}

function lineProductImage(line) {
    const prod = productsById.value.get(line.product_id);
    return prod?.image || null;
}

function removeCartLine(line) {
    cart.value = cart.value.filter((l) => l.uuid !== line.uuid);
}

function applyPresetDiscount(discount) {
    if (selectedDiscount.value?.id === discount.id) {
        selectedDiscount.value = null;
        return;
    }
    requestPinIfNeeded(discount.requires_pin, () => {
        manualDiscountPct.value = 0;
        for (const l of cart.value) {
            l.discount = 0;
        }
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
        refreshLiveCatalogAndStock(true);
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
let lastStockRefreshAt = 0;

async function refreshLiveCatalogAndStock(force = false) {
    const sessionId = boot.value?.session?.id;
    const configId = boot.value?.config?.id;
    if (!sessionId || !configId || isOffline.value || !navigator.onLine || stockRefreshInFlight) {
        return;
    }
    if (!force && typeof document !== 'undefined' && document.visibilityState === 'hidden') {
        return;
    }
    if (!force && Date.now() - lastStockRefreshAt < 15000) {
        return;
    }
    stockRefreshInFlight = true;
    try {
        const [bootRes, modRes] = await Promise.all([
            api.bootSession(sessionId),
            api.bootModern(configId),
        ]);
        lastStockRefreshAt = Date.now();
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
    refreshLiveCatalogAndStock(true);
}
function onOffline() {
    isOffline.value = true;
}

function onKeyDown(e) {
    if (e.key !== 'Escape' && e.code !== 'Escape') return;
    if (pinModal.value.open) {
        e.preventDefault();
        pinModal.value.open = false;
    } else if (detailOrderId.value) {
        e.preventDefault();
        detailOrderId.value = null;
    } else if (variantModalProduct.value) {
        e.preventDefault();
        variantModalProduct.value = null;
    } else if (showPayment.value) {
        e.preventDefault();
        showPayment.value = false;
    } else if (showQuotations.value) {
        e.preventDefault();
        showQuotations.value = false;
    } else if (showHistory.value) {
        e.preventDefault();
        showHistory.value = false;
    } else if (showCashClosing.value) {
        e.preventDefault();
        showCashClosing.value = false;
    } else if (showCustomer.value) {
        e.preventDefault();
        showCustomer.value = false;
    } else if (showReceipt.value) {
        e.preventDefault();
        showReceipt.value = false;
    } else if (pendingOpeningSession.value) {
        e.preventDefault();
        pendingOpeningSession.value = null;
    } else if (menuOpen.value) {
        e.preventDefault();
        menuOpen.value = false;
    }
}

onMounted(() => {
    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);
    window.addEventListener('keydown', onKeyDown, true);
    window.addEventListener('focus', refreshLiveCatalogAndStock);
    document.addEventListener('visibilitychange', onVisibilityChange);
    stockPollTimer = setInterval(refreshLiveCatalogAndStock, 45000);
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
                    class="flex h-9 items-center rounded-xl border border-slate-300 bg-white px-3 text-xs font-bold text-slate-800 transition-colors hover:bg-slate-100 hover:border-slate-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 dark:hover:border-slate-500"
                >
                    {{ t('quotations') }}
                </button>

                <button
                    v-if="boot"
                    type="button"
                    @click="showHistory = true"
                    class="hidden sm:flex h-9 items-center rounded-xl border border-slate-300 bg-white px-3 text-xs font-bold text-slate-800 transition-colors hover:bg-slate-100 hover:border-slate-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700 dark:hover:border-slate-500"
                >
                    {{ t('history') }}
                </button>

                <div class="relative">
                    <button
                        type="button"
                        @click="menuOpen = !menuOpen"
                        :title="meta.userName"
                        aria-label="Menú de usuario"
                        class="flex h-9 w-9 items-center justify-center overflow-hidden rounded-full border border-slate-300 bg-slate-900 text-xs font-extrabold tracking-wide text-white transition-colors hover:border-slate-500 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100 dark:hover:border-slate-400"
                    >
                        <img v-if="userAvatar" :src="userAvatar" :alt="meta.userName" class="h-full w-full object-cover">
                        <span v-else>{{ userInitials }}</span>
                    </button>

                    <!-- Invisible file input for avatar upload -->
                    <input ref="avatarInput" type="file" accept="image/*" class="hidden" @change="onAvatarSelected">

                    <!-- Invisible click-outside catcher -->
                    <div v-if="menuOpen" @click="menuOpen = false" class="fixed inset-0 z-40"></div>

                    <div
                        v-if="menuOpen"
                        @click="menuOpen = false"
                        class="absolute right-0 mt-2 w-60 overflow-hidden rounded-xl border border-slate-300 bg-white z-50 dark:border-slate-700 dark:bg-slate-900"
                    >
                        <!-- User Header (ERP style) -->
                        <div class="flex items-center gap-2.5 border-b border-slate-200 px-3.5 py-2.5 dark:border-slate-800">
                            <button
                                type="button"
                                @click.stop="triggerAvatarPicker"
                                :disabled="uploadingAvatar"
                                title="Cambiar foto de perfil"
                                class="group relative flex h-10 w-10 flex-none items-center justify-center overflow-hidden rounded-full border border-slate-300 bg-slate-900 text-[11px] font-extrabold text-white transition-colors hover:border-blue-500 dark:border-slate-600 dark:bg-slate-950"
                            >
                                <img v-if="userAvatar" :src="userAvatar" :alt="meta.userName" class="h-full w-full object-cover">
                                <span v-else>{{ userInitials }}</span>
                                <span class="absolute inset-0 flex items-center justify-center bg-slate-950/65 opacity-0 transition-opacity group-hover:opacity-100">
                                    <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <circle cx="12" cy="13" r="3" />
                                    </svg>
                                </span>
                            </button>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ meta.userName }}</p>
                                <p v-if="meta.userEmail" class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ meta.userEmail }}</p>
                                <button
                                    type="button"
                                    @click.stop="triggerAvatarPicker"
                                    :disabled="uploadingAvatar"
                                    class="mt-0.5 text-[10px] font-bold text-blue-600 hover:underline dark:text-blue-400"
                                >
                                    {{ uploadingAvatar ? 'Subiendo...' : 'Cambiar foto' }}
                                </button>
                            </div>
                        </div>

                        <!-- Theme Switcher (ERP style) -->
                        <div class="border-b border-slate-200 p-1.5 dark:border-slate-800">
                            <div class="grid grid-cols-2 gap-1 rounded-lg bg-slate-100 p-0.5 dark:bg-slate-950">
                                <button
                                    type="button"
                                    @click.stop="darkMode && toggleTheme()"
                                    :class="!darkMode ? 'bg-white text-slate-900' : 'text-slate-500 hover:text-slate-200'"
                                    class="flex items-center justify-center gap-1.5 rounded-md py-1.5 text-[11px] font-bold transition-colors"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="4" />
                                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                                    </svg>
                                    Claro
                                </button>
                                <button
                                    type="button"
                                    @click.stop="!darkMode && toggleTheme()"
                                    :class="darkMode ? 'bg-slate-800 text-white' : 'text-slate-500 hover:text-slate-900'"
                                    class="flex items-center justify-center gap-1.5 rounded-md py-1.5 text-[11px] font-bold transition-colors"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                                    </svg>
                                    Oscuro
                                </button>
                            </div>
                        </div>

                        <!-- Menu Actions -->
                        <div class="p-1.5 space-y-0.5">
                            <button
                                v-if="boot"
                                type="button"
                                @click="showHistory = true"
                                class="flex sm:hidden w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Mis Ventas / Historial
                            </button>
                            <button
                                v-if="boot"
                                type="button"
                                @click="showCashClosing = true"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                Control y Cierre de Caja
                            </button>
                            <button
                                v-if="boot && modern?.is_admin !== false && registers.length > 1"
                                type="button"
                                @click="boot = null"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                </svg>
                                Cambiar de caja
                            </button>
                            <a
                                :href="meta.backOffice"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                Panel ERP
                            </a>
                        </div>

                        <!-- Sign Out -->
                        <div class="border-t border-slate-200 p-1.5 dark:border-slate-800">
                            <a
                                href="/saas/logout"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-bold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/15"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1" />
                                </svg>
                                Cerrar sesión
                            </a>
                        </div>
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
                                    :class="reg.live_session ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                >
                                    {{ reg.live_session ? 'Abierta' : 'Cerrada' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ reg.warehouse_name || 'Almacén principal' }}</p>
                        </div>

                        <button
                            type="button"
                            @click="selectRegister(reg)"
                            class="mt-5 h-11 w-full rounded-xl bg-blue-600 text-sm font-bold text-white hover:bg-blue-700"
                        >
                            {{ reg.live_session ? 'Entrar a Caja' : 'Abrir Sesión' }}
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
                <div class="flex items-center gap-2 overflow-x-auto scrollbar-hide border-b border-slate-200/80 bg-white/95 backdrop-blur-xs px-3 py-2.5 dark:border-slate-800/90 dark:bg-slate-900/95">
                    <button
                        type="button"
                        @click="selectedCategoryId = null"
                        :class="!selectedCategoryId
                            ? 'bg-gradient-to-br from-blue-500 to-indigo-600 text-white border-blue-400/50 shadow-[0_4px_14px_-3px_rgba(59,130,246,0.55)]'
                            : 'bg-slate-100/80 text-slate-700 border-slate-200/80 hover:bg-slate-200/70 dark:bg-slate-800/70 dark:text-slate-200 dark:border-slate-700/70 dark:hover:bg-slate-700/80'"
                        class="flex flex-none items-center gap-1.5 rounded-xl border px-3.5 py-1.5 text-xs font-semibold tracking-tight transition-all duration-150 active:scale-[0.97]"
                    >
                        <span
                            :class="!selectedCategoryId ? 'bg-white/90' : 'bg-blue-500/80'"
                            class="h-1.5 w-1.5 rounded-full"
                        ></span>
                        <span>Todos</span>
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        type="button"
                        @click="selectedCategoryId = cat.id"
                        :style="categoryChipStyle(cat, selectedCategoryId === cat.id)"
                        :class="[
                            cat.color
                                ? (selectedCategoryId === cat.id
                                    ? 'font-bold'
                                    : 'text-slate-800 dark:text-slate-100 hover:brightness-110')
                                : (selectedCategoryId === cat.id
                                    ? 'bg-gradient-to-br from-blue-500 to-indigo-600 text-white border-blue-400/50 shadow-[0_4px_14px_-3px_rgba(59,130,246,0.55)] font-bold'
                                    : 'bg-slate-100/80 text-slate-700 border-slate-200/80 hover:bg-slate-200/70 dark:bg-slate-800/70 dark:text-slate-200 dark:border-slate-700/70 dark:hover:bg-slate-700/80')
                        ]"
                        class="flex flex-none items-center gap-2 rounded-xl border px-3.5 py-1.5 text-xs font-semibold tracking-tight whitespace-nowrap transition-all duration-150 active:scale-[0.97]"
                    >
                        <span
                            :style="cat.color ? categoryDotStyle(cat, selectedCategoryId === cat.id) : {}"
                            :class="!cat.color ? (selectedCategoryId === cat.id ? 'bg-white/90' : 'bg-slate-400/80 dark:bg-slate-500') : ''"
                            class="h-2 w-2 flex-none rounded-full transition-transform duration-150"
                        ></span>
                        <span>{{ cat.name }}</span>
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
                            :class="[
                                'relative flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white text-left transition hover:border-blue-500 active:scale-[0.98] dark:border-slate-800 dark:bg-slate-900',
                                ghostOutOfStock && isOutOfStock(p) ? 'opacity-45 grayscale' : '',
                            ]"
                        >
                            <span
                                v-if="hasVariants(p)"
                                class="absolute right-1.5 top-1.5 z-10 rounded-md bg-blue-600/90 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-xs"
                            >
                                Variantes
                            </span>
                            <span
                                v-else-if="isOutOfStock(p)"
                                class="absolute left-1.5 top-1.5 z-10 rounded-md bg-slate-800/90 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-xs"
                            >
                                Sin stock
                            </span>
                            <span
                                v-else-if="isLowStock(p)"
                                class="absolute left-1.5 top-1.5 z-10 rounded-md border border-amber-300/40 bg-slate-900/80 px-1.5 py-0.5 text-[10px] font-semibold text-amber-200 backdrop-blur-xs shadow-xs"
                            >
                                Bajo stock
                            </span>
                            <div v-if="boot.config.show_product_images" class="aspect-[4/3] w-full bg-slate-100 dark:bg-slate-800 overflow-hidden flex items-center justify-center">
                                <img v-if="p.image" :src="p.image" :alt="p.name" class="h-full w-full object-cover">
                                <span v-else class="text-xl font-bold text-slate-300 dark:text-slate-600">{{ (p.name || '?')[0] }}</span>
                            </div>
                            <div class="flex flex-1 flex-col p-2.5">
                                <span class="line-clamp-2 text-xs font-semibold leading-snug">{{ p.name }}</span>
                                <div class="mt-auto flex items-end justify-between gap-1.5 pt-2">
                                    <span
                                        :class="[
                                            'tabular-nums font-extrabold text-blue-600 dark:text-blue-400',
                                            isProductPriceRange(p) ? 'text-xs' : 'text-sm',
                                        ]"
                                    >
                                        {{ formatProductPrice(p) }}
                                    </span>
                                    <span
                                        v-if="productStock(p) !== null"
                                        :class="[
                                            'flex-none rounded-md px-1.5 py-0.5 text-[11px] font-bold tabular-nums leading-none',
                                            isOutOfStock(p)
                                                ? 'bg-red-500/20 text-red-700 border border-red-500/30 dark:text-red-300'
                                                : (isLowStock(p)
                                                    ? 'bg-amber-500/25 text-amber-800 border border-amber-500/40 dark:text-amber-200'
                                                    : 'bg-slate-200 text-slate-800 border border-slate-300/70 dark:bg-slate-700 dark:text-slate-100 dark:border-slate-600'),
                                        ]"
                                    >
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
                            :class="[
                                'flex w-full items-center justify-between rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left hover:border-blue-500 dark:border-slate-800 dark:bg-slate-900',
                                ghostOutOfStock && isOutOfStock(p) ? 'opacity-45 grayscale' : '',
                            ]"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="truncate text-sm font-semibold">{{ p.name }}</p>
                                    <span v-if="hasVariants(p)" class="rounded bg-blue-600/20 px-1.5 py-0.5 text-[10px] font-bold text-blue-400">Variantes</span>
                                    <span v-else-if="isOutOfStock(p)" class="rounded bg-slate-700/30 px-1.5 py-0.5 text-[10px] font-bold text-slate-400">Sin stock</span>
                                    <span v-else-if="isLowStock(p)" class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] font-bold text-amber-500">Bajo stock ({{ productStock(p) }})</span>
                                </div>
                                <p class="text-xs text-slate-500">{{ p.barcode || p.sku || '' }}</p>
                            </div>
                            <div class="flex flex-none items-center gap-2">
                                <span
                                    v-if="productStock(p) !== null"
                                    :class="[
                                        'rounded-md px-1.5 py-0.5 text-[11px] font-bold tabular-nums leading-none',
                                        isOutOfStock(p)
                                            ? 'bg-red-500/20 text-red-700 border border-red-500/30 dark:text-red-300'
                                            : (isLowStock(p)
                                                ? 'bg-amber-500/25 text-amber-800 border border-amber-500/40 dark:text-amber-200'
                                                : 'bg-slate-200 text-slate-800 border border-slate-300/70 dark:bg-slate-700 dark:text-slate-100 dark:border-slate-600'),
                                    ]"
                                >
                                    {{ productStock(p) }} u.
                                </span>
                                <span
                                    :class="[
                                        'tabular-nums font-extrabold text-blue-600 dark:text-blue-400 whitespace-nowrap',
                                        isProductPriceRange(p) ? 'text-xs sm:text-sm' : 'text-sm',
                                    ]"
                                >
                                    {{ formatProductPrice(p) }}
                                </span>
                            </div>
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
                class="min-h-0 w-full lg:w-[410px] flex-none flex-col border-l border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900"
            >
                <!-- Customer + Document Mode Switcher -->
                <div class="space-y-2.5 border-b border-slate-300 bg-slate-100 p-3 dark:border-slate-700 dark:bg-slate-950">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="showCustomer = true"
                            class="group flex h-11 min-w-0 flex-1 items-center gap-2.5 rounded-xl border border-slate-300 bg-white px-2.5 text-left transition-colors hover:border-blue-500 dark:border-slate-600 dark:bg-slate-800/90 dark:hover:border-blue-400"
                        >
                            <span class="flex h-7 w-7 flex-none items-center justify-center rounded-lg bg-blue-600 text-[11px] font-bold text-white">
                                {{ (selectedCustomer?.name || 'C').slice(0, 1).toUpperCase() }}
                            </span>
                            <span class="min-w-0 flex-1 truncate text-xs font-bold text-slate-900 dark:text-white">
                                {{ selectedCustomer ? selectedCustomer.name : 'Cliente ocasional (General)' }}
                            </span>
                            <span class="flex-none rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-blue-700 transition-colors group-hover:bg-blue-100 dark:border-blue-500/40 dark:bg-blue-500/20 dark:text-blue-200 dark:group-hover:bg-blue-500/30">
                                Cambiar
                            </span>
                        </button>
                        <button
                            v-if="selectedCustomer"
                            type="button"
                            @click="selectedCustomer = null"
                            class="flex h-11 w-10 flex-none items-center justify-center rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-600 transition-colors hover:border-rose-400 hover:bg-rose-50 hover:text-rose-600 dark:border-slate-600 dark:bg-slate-800/90 dark:text-slate-200 dark:hover:border-rose-500 dark:hover:bg-rose-500/20 dark:hover:text-rose-300"
                            title="Quitar cliente"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- 3-Way Document Mode -->
                    <div class="grid grid-cols-3 gap-1 rounded-xl border border-slate-300 bg-slate-200/80 p-1 dark:border-slate-700 dark:bg-slate-900">
                        <button
                            v-if="modern.settings?.allow_receipt_mode !== false"
                            type="button"
                            @click="documentMode = 'receipt'"
                            :class="documentMode === 'receipt'
                                ? 'bg-emerald-600 text-white'
                                : 'text-slate-700 hover:bg-slate-300/60 dark:text-slate-200 dark:hover:bg-slate-800'"
                            class="rounded-lg py-1.5 text-xs font-bold tracking-tight transition-colors"
                        >
                            Solo Recibo
                        </button>
                        <button
                            v-if="modern.settings?.allow_invoice_mode !== false"
                            type="button"
                            @click="documentMode = 'invoice'"
                            :class="documentMode === 'invoice'
                                ? 'bg-blue-600 text-white'
                                : 'text-slate-700 hover:bg-slate-300/60 dark:text-slate-200 dark:hover:bg-slate-800'"
                            class="rounded-lg py-1.5 text-xs font-bold tracking-tight transition-colors"
                        >
                            Factura
                        </button>
                        <button
                            v-if="modern.settings?.allow_quotation_mode !== false"
                            type="button"
                            @click="documentMode = 'quotation'"
                            :class="documentMode === 'quotation'
                                ? 'bg-violet-600 text-white'
                                : 'text-slate-700 hover:bg-slate-300/60 dark:text-slate-200 dark:hover:bg-slate-800'"
                            class="rounded-lg py-1.5 text-xs font-bold tracking-tight transition-colors"
                        >
                            Cotización
                        </button>
                    </div>
                </div>

                <!-- Cart Lines -->
                <div class="flex-1 overflow-y-auto bg-white p-3 space-y-2 dark:bg-slate-900">
                    <div v-if="!cart.length" class="flex h-full flex-col items-center justify-center py-12 text-center">
                        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl border border-slate-300 bg-slate-100 text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 5h12m-9 0a1 1 0 102 0m7 0a1 1 0 102 0" />
                            </svg>
                        </div>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">El carrito está vacío</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Toca un producto o escanea un código de barras.</p>
                    </div>

                    <div
                        v-for="line in cart"
                        :key="line.uuid"
                        class="flex items-center gap-2.5 rounded-xl border border-slate-300 bg-slate-50 p-2 transition-colors hover:border-slate-400 dark:border-slate-700 dark:bg-slate-800/80 dark:hover:border-slate-500"
                    >
                        <div class="flex h-10 w-10 flex-none items-center justify-center overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-900">
                            <img v-if="lineProductImage(line)" :src="lineProductImage(line)" :alt="line.name" class="h-full w-full object-cover">
                            <span v-else class="text-xs font-bold text-slate-500 dark:text-slate-300">{{ (line.name || '?')[0] }}</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ line.name }}</p>
                            <div class="mt-0.5 flex items-center gap-1.5 text-[11px] font-medium text-slate-600 dark:text-slate-300">
                                <span class="tabular-nums">{{ formatMoney(line.price_unit) }} c/u</span>
                                <span v-if="line.discount > 0" class="rounded bg-emerald-600 px-1 py-0.5 text-[10px] font-bold text-white">
                                    -{{ line.discount }}%
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-none items-center rounded-lg border border-slate-300 bg-white p-0.5 dark:border-slate-600 dark:bg-slate-950">
                            <button
                                type="button"
                                @click="updateQty(line, -1)"
                                class="flex h-7 w-7 items-center justify-center rounded-md text-sm font-bold text-slate-800 transition-colors hover:bg-slate-200 dark:text-slate-100 dark:hover:bg-slate-800"
                            >−</button>
                            <span class="w-7 text-center tabular-nums text-xs font-extrabold text-slate-900 dark:text-white">{{ line.qty }}</span>
                            <button
                                type="button"
                                @click="updateQty(line, 1)"
                                class="flex h-7 w-7 items-center justify-center rounded-md text-sm font-bold text-slate-800 transition-colors hover:bg-slate-200 dark:text-slate-100 dark:hover:bg-slate-800"
                            >+</button>
                        </div>

                        <div class="flex flex-none flex-col items-end">
                            <span class="tabular-nums text-xs font-extrabold text-slate-950 dark:text-white">
                                {{ formatMoney(line.qty * line.price_unit * (1 - (line.discount || 0) / 100)) }}
                            </span>
                            <button
                                type="button"
                                @click="removeCartLine(line)"
                                class="mt-0.5 text-[10px] font-semibold text-slate-500 transition-colors hover:text-rose-600 dark:text-slate-300 dark:hover:text-rose-400"
                                title="Quitar línea"
                            >Quitar</button>
                        </div>
                    </div>
                </div>

                <!-- Discounts Panel -->
                <div
                    v-if="modern.discounts?.length || modern.settings?.allow_manual_discount !== false"
                    class="border-t border-slate-300 bg-slate-100 px-3 py-2.5 space-y-2 dark:border-slate-700 dark:bg-slate-950"
                >
                    <div class="flex h-5 items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                Descuentos
                            </span>
                            <span
                                :class="totalDiscountAmount > 0.001
                                    ? 'opacity-100 bg-emerald-600 text-white'
                                    : 'opacity-0 pointer-events-none'"
                                class="rounded-full px-2 py-0.5 text-[10px] font-bold tabular-nums transition-opacity duration-150"
                            >
                                -{{ formatMoney(totalDiscountAmount) }}
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="clearActiveDiscount"
                            :class="hasAnyDiscount
                                ? 'opacity-100 text-rose-600 hover:underline dark:text-rose-400'
                                : 'opacity-0 pointer-events-none'"
                            class="text-[11px] font-bold transition-opacity duration-150"
                        >
                            Quitar
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="d in modern.discounts"
                            :key="d.id"
                            type="button"
                            @click="applyPresetDiscount(d)"
                            :class="selectedDiscount?.id === d.id
                                ? 'border-emerald-500 bg-emerald-600 text-white'
                                : 'border-slate-300 bg-white text-slate-800 hover:border-slate-400 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:border-slate-400'"
                            class="flex items-center gap-1.5 rounded-xl border px-2.5 py-1.5 text-left transition-colors"
                        >
                            <span class="text-xs font-bold leading-none">{{ d.name }}</span>
                            <span
                                :class="selectedDiscount?.id === d.id
                                    ? 'bg-emerald-800/60 text-white'
                                    : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-100'"
                                class="rounded-md px-1.5 py-0.5 text-[10px] font-bold tabular-nums leading-none"
                            >
                                {{ formatDiscountValue(d) }}
                            </span>
                            <span v-if="d.requires_pin" class="text-[10px]" title="Requiere PIN de supervisor">🔒</span>
                        </button>

                        <div
                            v-if="modern.settings?.allow_manual_discount !== false"
                            class="ml-auto flex items-center gap-1 rounded-xl border border-slate-300 bg-white px-2.5 py-1 dark:border-slate-600 dark:bg-slate-800"
                            title="Descuento manual (%)"
                        >
                            <span class="text-[10px] font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">Manual</span>
                            <input
                                :value="manualDiscountPct || ''"
                                @change="applyManualDiscount($event.target.value)"
                                type="number"
                                min="0"
                                max="100"
                                placeholder="0"
                                class="w-10 bg-transparent text-right tabular-nums text-xs font-extrabold text-slate-900 placeholder:text-slate-400 focus:outline-none dark:text-white dark:placeholder:text-slate-400"
                            >
                            <span class="text-xs font-bold text-slate-600 dark:text-slate-300">%</span>
                        </div>
                    </div>
                </div>

                <!-- Totals & Primary Action -->
                <div class="border-t border-slate-300 bg-white p-3 space-y-2.5 dark:border-slate-700 dark:bg-slate-900">
                    <div class="space-y-1 text-xs">
                        <div class="flex justify-between font-medium text-slate-600 dark:text-slate-300">
                            <span>Subtotal</span>
                            <span class="tabular-nums font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(rawSubtotal) }}</span>
                        </div>
                        <div
                            :class="totalDiscountAmount > 0.001
                                ? 'opacity-100 font-bold text-emerald-700 dark:text-emerald-400'
                                : 'opacity-40 text-slate-500 dark:text-slate-400'"
                            class="flex justify-between transition-opacity duration-150"
                        >
                            <span>
                                Descuento
                                <template v-if="selectedDiscount">({{ selectedDiscount.name }})</template>
                                <template v-else-if="manualDiscountPct > 0">({{ manualDiscountPct }}%)</template>
                                <template v-else-if="lineDiscountAmount > 0.001">(líneas)</template>
                            </span>
                            <span class="tabular-nums">{{ totalDiscountAmount > 0.001 ? `-${formatMoney(totalDiscountAmount)}` : '—' }}</span>
                        </div>
                        <div v-if="estimatedTax > 0" class="flex justify-between font-medium text-slate-600 dark:text-slate-300">
                            <span>Impuestos</span>
                            <span class="tabular-nums font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(estimatedTax) }}</span>
                        </div>
                        <div class="flex items-baseline justify-between border-t border-slate-300 pt-2 dark:border-slate-700">
                            <span class="text-sm font-bold text-slate-900 dark:text-white">Total</span>
                            <span class="tabular-nums text-xl font-extrabold tracking-tight text-slate-950 dark:text-white">{{ formatMoney(grandTotal) }}</span>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button
                            v-if="cart.length"
                            type="button"
                            @click="clearCart"
                            class="h-12 rounded-xl border border-slate-300 bg-slate-100 px-3.5 text-xs font-bold text-slate-800 transition-colors hover:border-rose-400 hover:bg-rose-50 hover:text-rose-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:border-rose-500 dark:hover:bg-rose-500/20 dark:hover:text-rose-300"
                        >
                            {{ t('clear') }}
                        </button>
                        <button
                            type="button"
                            :disabled="!cart.length || submitting"
                            @click="handlePrimaryAction"
                            :class="documentMode === 'quotation'
                                ? 'bg-violet-600 hover:bg-violet-500'
                                : (documentMode === 'invoice'
                                    ? 'bg-blue-600 hover:bg-blue-500'
                                    : 'bg-emerald-600 hover:bg-emerald-500')"
                            class="h-12 flex-1 rounded-xl text-sm font-extrabold tracking-tight text-white transition-colors disabled:cursor-not-allowed disabled:opacity-45"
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
        <div v-if="pendingOpeningSession" @click.self="pendingOpeningSession = null" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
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
        <div v-if="pinModal.open" @click.self="pinModal.open = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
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
            :default-payment-method-id="modern?.settings?.default_payment_method_id"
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
            :payment-methods="boot?.payment_methods || []"
            :is-admin="modern?.is_admin !== false"
            :current-user-id="modern?.current_user_id"
            :require-admin-for-refunds="Boolean(modern?.settings?.require_admin_for_refunds)"
            :receipt-format="modern?.settings?.receipt_format || '80mm'"
            :format-money="formatMoney"
            @close="showHistory = false"
            @notify="notify"
            @open-detail="detailOrderId = $event"
            @load-refund="loadRefundIntoCart"
        />

        <OrderDetailModal
            :open="Boolean(detailOrderId)"
            :order-id="detailOrderId"
            :receipt-format="modern?.settings?.receipt_format || '80mm'"
            :is-admin="modern?.is_admin !== false"
            :require-admin-for-refunds="Boolean(modern?.settings?.require_admin_for_refunds)"
            :format-money="formatMoney"
            @close="detailOrderId = null"
            @notify="notify"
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
            :initial-partners="boot?.partners || []"
            @close="showCustomer = false"
            @select="selectedCustomer = $event"
        />

        <ReceiptModal
            :open="showReceipt"
            :result="receiptResult"
            :settings="modern?.settings"
            :format-money="formatMoney"
            @close="showReceipt = false"
            @open-detail="showReceipt = false; detailOrderId = $event"
        />
    </div>
</template>
