export interface StorageQuotaStatus {
    supported: boolean;
    persisted: boolean;
    usageBytes: number;
    quotaBytes: number;
}

export async function getOfflineStorageQuota(): Promise<StorageQuotaStatus> {
    if (typeof navigator === 'undefined' || !navigator.storage) {
        return {
            supported: false,
            persisted: false,
            usageBytes: 0,
            quotaBytes: 0,
        };
    }

    const [estimate, persisted] = await Promise.all([
        navigator.storage.estimate ? navigator.storage.estimate() : Promise.resolve({ usage: 0, quota: 0 }),
        navigator.storage.persisted ? navigator.storage.persisted() : Promise.resolve(false),
    ]);

    return {
        supported: true,
        persisted,
        usageBytes: estimate.usage ?? 0,
        quotaBytes: estimate.quota ?? 0,
    };
}
