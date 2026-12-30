const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

async function request(url, options = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf(),
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {}),
    };

    const res = await fetch(url, {
        credentials: 'same-origin',
        cache: 'no-store',
        ...options,
        headers,
    });

    const text = await res.text();
    let json = null;
    try {
        json = text ? JSON.parse(text) : null;
    } catch {
        json = null;
    }

    if (!res.ok) {
        const msg = json?.message || `Error HTTP ${res.status}`;
        const err = new Error(msg);
        err.status = res.status;
        err.payload = json;
        throw err;
    }

    return json;
}

export const api = {
    getRegisters: () => request('/pos/till/registers'),
    openSession: (configId) => request(`/pos/till/configs/${configId}/session`, { method: 'POST' }),
    confirmOpening: (sessionId, cashStart, notes = '') =>
        request(`/pos/till/sessions/${sessionId}/opening-control`, {
            method: 'POST',
            body: JSON.stringify({ cash_balance_start: Number(cashStart || 0), opening_notes: notes }),
        }),
    bootSession: (sessionId) => request(`/pos/till/sessions/${sessionId}/boot`),
    bootModern: (configId) => request(`/pos-modern/api/configs/${configId}/boot`),
    verifyPin: (configId, pin) =>
        request(`/pos-modern/api/configs/${configId}/verify-pin`, {
            method: 'POST',
            body: JSON.stringify({ pin }),
        }),
    syncOrder: (orderPayload) =>
        request('/pos/till/orders/sync', {
            method: 'POST',
            body: JSON.stringify({ orders: [orderPayload] }),
        }),
    searchPartners: (q = '') => request(`/pos-modern/api/partners?q=${encodeURIComponent(q)}`),
    createPartner: (payload) =>
        request('/pos-modern/api/partners', {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
    uploadAvatar: async (file) => {
        const fd = new FormData();
        fd.append('avatar', file);
        const res = await fetch('/pos-modern/api/profile/avatar', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf(),
            },
            body: fd,
        });
        const json = await res.json().catch(() => null);
        if (!res.ok) {
            throw new Error(json?.message || `Error HTTP ${res.status}`);
        }
        return json;
    },
    listQuotations: (q = '') => request(`/pos-modern/api/quotations?q=${encodeURIComponent(q)}`),
    getQuotation: (id) => request(`/pos-modern/api/quotations/${id}`),
    createQuotation: (payload) =>
        request('/pos-modern/api/quotations', {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
    getSessionOrders: (sessionId, search = '') =>
        request(`/pos-modern/api/sessions/${sessionId}/orders?search=${encodeURIComponent(search)}`),
    getRefundableLines: (orderId) =>
        request(`/pos/till/orders/${orderId}/refundable-lines`),
    createRefund: (orderId, quantities) =>
        request(`/pos/till/orders/${orderId}/refund`, {
            method: 'POST',
            body: JSON.stringify({ quantities }),
        }),
    cashMovement: (sessionId, type, amount, reason = '') =>
        request(`/pos/till/sessions/${sessionId}/cash-movements`, {
            method: 'POST',
            body: JSON.stringify({ type, amount, reason }),
        }),
    getClosingReport: (sessionId) =>
        request(`/pos/till/sessions/${sessionId}/closing-control-report`),
    closeSession: (sessionId, cashEndReal, notes = '') =>
        request(`/pos/till/sessions/${sessionId}/close`, {
            method: 'POST',
            body: JSON.stringify({ cash_balance_end_real: Number(cashEndReal || 0), closing_notes: notes }),
        }),
    listApprovals: () => request('/pos-modern/api/approvals'),
    createApproval: (payload) =>
        request('/pos-modern/api/approvals', {
            method: 'POST',
            body: JSON.stringify(payload),
        }),
    getOrderDetail: (orderId) => request(`/pos-modern/api/orders/${orderId}`),
};
