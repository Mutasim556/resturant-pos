# Frontend Architecture (Inertia + React + TypeScript)

**Task:** R004 | **Standards:** TypeScript `strict: true`, no `any`, shadcn/ui + Tailwind 4 + Lucide React.

- **State Boundaries:**
  - *Inertia Props:* Initial page data & admin CRUD.
  - *Zustand:* Ephemeral UI state (active category, modal state, keyboard focus) — **never** the sole store for financial transactions or held carts.
  - *Dexie.js (IndexedDB):* Durable offline snapshots, held carts, pending cash orders, outbox.
- **POS Layout:** Independent scrolling for catalogue and cart; checkout/hold actions pinned; explicit connectivity banner (MODE A/B/C) and permission-denied/loading/empty/error states.
