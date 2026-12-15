export const OFFLINE_DB_NAME = 'restaurant_pos_offline';
export const OFFLINE_DB_VERSION = 1;

const PROHIBITED_KEYS = ['password', 'token', 'secret', 'cvv', 'card_number', 'credential'];

export interface DurableDraftRecord {
    draftId: string;
    branchId: string;
    counterId: string;
    payload: Record<string, unknown>;
    status: 'DRAFT' | 'PENDING_SYNC';
    updatedAt: string;
}

export interface EmergencyOutboxRecord {
    eventId: string;
    eventType: string;
    branchId: string;
    payload: Record<string, unknown>;
    status: 'PENDING' | 'SYNCED';
    createdAt: string;
}

function assertMinimisedPayload(data: unknown): void {
    if (!data || typeof data !== 'object') {
        return;
    }

    for (const [key, value] of Object.entries(data as Record<string, unknown>)) {
        const lower = key.toLowerCase();
        if (PROHIBITED_KEYS.some((p) => lower.includes(p))) {
            throw new Error(`Prohibited sensitive field [${key}] cannot be stored in IndexedDB.`);
        }
        if (value && typeof value === 'object') {
            assertMinimisedPayload(value);
        }
    }
}

export function openOfflineDatabase(): Promise<IDBDatabase> {
    return new Promise((resolve, reject) => {
        if (typeof indexedDB === 'undefined') {
            reject(new Error('IndexedDB is not supported in this environment.'));
            return;
        }

        const request = indexedDB.open(OFFLINE_DB_NAME, OFFLINE_DB_VERSION);

        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains('durable_drafts')) {
                const drafts = db.createObjectStore('durable_drafts', { keyPath: 'draftId' });
                drafts.createIndex('status', 'status', { unique: false });
                drafts.createIndex('updatedAt', 'updatedAt', { unique: false });
            }
            if (!db.objectStoreNames.contains('emergency_outbox')) {
                const outbox = db.createObjectStore('emergency_outbox', { keyPath: 'eventId' });
                outbox.createIndex('status', 'status', { unique: false });
                outbox.createIndex('createdAt', 'createdAt', { unique: false });
            }
        };

        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error ?? new Error('Failed to open IndexedDB.'));
    });
}

export async function saveDurableDraft(draft: DurableDraftRecord): Promise<void> {
    assertMinimisedPayload(draft.payload);
    const db = await openOfflineDatabase();

    return new Promise((resolve, reject) => {
        const tx = db.transaction('durable_drafts', 'readwrite');
        tx.objectStore('durable_drafts').put(draft);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error ?? new Error('Failed to save durable draft.'));
    });
}

export async function listPendingDrafts(): Promise<DurableDraftRecord[]> {
    const db = await openOfflineDatabase();

    return new Promise((resolve, reject) => {
        const tx = db.transaction('durable_drafts', 'readonly');
        const req = tx.objectStore('durable_drafts').getAll();
        req.onsuccess = () => resolve((req.result as DurableDraftRecord[]) ?? []);
        req.onerror = () => reject(req.error ?? new Error('Failed to list durable drafts.'));
    });
}

export async function queueEmergencyOutboxEvent(record: EmergencyOutboxRecord): Promise<void> {
    assertMinimisedPayload(record.payload);
    const db = await openOfflineDatabase();

    return new Promise((resolve, reject) => {
        const tx = db.transaction('emergency_outbox', 'readwrite');
        tx.objectStore('emergency_outbox').put(record);
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error ?? new Error('Failed to queue emergency outbox event.'));
    });
}

export async function listPendingOutboxEvents(): Promise<EmergencyOutboxRecord[]> {
    const db = await openOfflineDatabase();

    return new Promise((resolve, reject) => {
        const tx = db.transaction('emergency_outbox', 'readonly');
        const index = tx.objectStore('emergency_outbox').index('status');
        const req = index.getAll('PENDING');
        req.onsuccess = () => resolve((req.result as EmergencyOutboxRecord[]) ?? []);
        req.onerror = () => reject(req.error ?? new Error('Failed to list pending outbox events.'));
    });
}
