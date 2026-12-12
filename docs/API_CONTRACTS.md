# API Contracts (Proposed)

**Task:** R004 | **Auth:** Session/Sanctum + Device Token + `TenantContext` middleware.

| Method & Route | Purpose | Idempotency | Offline (MODE B/C) |
| :--- | :--- | :---: | :--- |
| `GET /api/v1/pos/bootstrap` | Menu, promos, allergens, station config | — | Served from Edge / IndexedDB |
| `POST /api/v1/carts/{id}/hold` | Hold cart with lease | Yes | Edge (B) / IndexedDB (C) |
| `POST /api/v1/carts/{id}/resume` | Resume & revalidate cart | — | Edge (B) / Local only (C) |
| `POST /api/v1/carts/{id}/transfer` | Transfer held cart to counter | Yes | Edge (B) only; blocked in C |
| `POST /api/v1/orders` | Confirm order + kitchen tasks | Yes | Edge (B) / Outbox (C cash) |
| `POST /api/v1/orders/{id}/payments` | Record/authorise payment | Yes | Cash (B/C); Card per policy |
| `POST /api/v1/orders/{id}/refunds` | Issue full/partial refund | Yes | Edge (B); blocked in C |
| `POST /api/v1/promotions/preview` | Deterministic basket pricing | — | Local TS engine in C |
| `POST /api/v1/kitchen/tasks/{id}/start` | Start station prep task | Yes | Edge (B) only |
| `POST /api/v1/kitchen/tasks/{id}/complete` | Complete station prep task | Yes | Edge (B) only |
| `GET /api/v1/eta/estimate` | Dynamic station-based ETA | — | `STALE` in C |
| `POST /api/v1/sync/push` & `GET /api/v1/sync/pull` | Outbox/inbox sync | Yes | Queued until online |
| `POST /api/v1/webhooks/payments/{provider}` | Provider webhook (signed) | Yes | Cloud / Edge online only |
