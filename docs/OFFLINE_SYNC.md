# Offline Synchronisation Architecture

**Task:** R004 | **Pattern:** Application-level Transactional Outbox & Inbox (no raw MySQL replication).

- **Outbox:** Domain writes and `sync_outbox` rows commit in the same local DB transaction.
- **Inbox:** Receiving node validates `source_node_id`, `business_id`, `branch_id`, `schema_version`, and `idempotency_key` in `sync_inbox` for effectively-once processing.
- **Transport:** Authenticated `POST /api/v1/sync/push` and `GET /api/v1/sync/pull` with bounded batches, exponential backoff, and durable `sync_checkpoints`.
- **Browser Fallback:** Dexie.js (IndexedDB) stores approved menu/promo/allergen snapshots, local carts, pending cash orders, and outbox events; Workbox caches app shell (requires local HTTPS).
