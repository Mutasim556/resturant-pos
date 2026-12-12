# Order Transaction & Numbering Architecture

**Task:** R004

- **Dual Identifiers:** Internal `ULID` (`id`) + collision-safe branch/terminal order number (e.g. `SOT-C01-000125`, `SOT-WEB-000127`; never `COUNT(*)`).
- **Cash Checkout:** Single DB transaction commits `orders`, `order_items` (immutable snapshots), `payments`, `cash_movements`, `kitchen_tasks`, `audit_logs`, and `sync_outbox`.
- **Card Checkout:** Recoverable multi-step workflow (`Pending` → provider intent → `Authorised`/`Captured`) using `idempotency_key`; external provider calls never held inside a DB lock.
