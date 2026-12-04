const DB_NAME = 'aureus_pos_modern';
const DB_VERSION = 1;

function openDb() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains('cache')) {
                db.createObjectStore('cache', { keyPath: 'key' });
            }
            if (!db.objectStoreNames.contains('pending_orders')) {
                db.createObjectStore('pending_orders', { keyPath: 'uuid' });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

export const offlineStore = {
    async setCache(key, value) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('cache', 'readwrite');
            tx.objectStore('cache').put({ key, value: JSON.parse(JSON.stringify(value)), updated_at: Date.now() });
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    },

    async getCache(key) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('cache', 'readonly');
            const req = tx.objectStore('cache').get(key);
            req.onsuccess = () => resolve(req.result?.value ?? null);
            req.onerror = () => reject(req.error);
        });
    },

    async queueOrder(entry) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('pending_orders', 'readwrite');
            tx.objectStore('pending_orders').put(JSON.parse(JSON.stringify(entry)));
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    },

    async getPendingOrders() {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('pending_orders', 'readonly');
            const req = tx.objectStore('pending_orders').getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    },

    async removePendingOrder(uuid) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('pending_orders', 'readwrite');
            tx.objectStore('pending_orders').delete(uuid);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    },
};
