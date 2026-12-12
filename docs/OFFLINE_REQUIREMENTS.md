# Offline-First Requirements

**Task:** R003 | **Rule:** No silent last-write-wins for financial transactions (`BR-OFFLINE-001`).

| Mode | Connectivity | Authority | Supported Operations | Restricted / Blocked |
| :--- | :--- | :--- | :--- | :--- |
| **MODE A** | Cloud + Branch LAN | Cloud (config/online) + Edge (ops) | Full POS, KDS, cash, online ordering, real-time sync | — |
| **MODE B** | Branch LAN only (WAN down) | Local Branch Edge Server | Full counter POS, KDS, held carts, cash, local printing, versioned promos | Online ordering auto-paused; global promo quotas restricted |
| **MODE C** | Disconnected Counter | Browser IndexedDB (Emergency) | Restricted draft/cash sales, local queue | No shared KDS, no held-cart transfer, no global promos, no live ETA |

- **Sync:** Transactional outbox/inbox, ULID/UUID event IDs, schema versioning, idempotent replay, clock drift detection, manual conflict resolution queue.
