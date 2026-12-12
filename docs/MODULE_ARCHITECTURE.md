# Module Architecture

**Task:** R004 | **Selected Approach:** Explicit Laravel Service-Provider Modular Monolith (`ADR-001`)

---

## 1. Directory Structure (Proposed — Do Not Create Yet)

```text
app/                          Laravel bootstrap, shared auth (Fortify), Kernel
Modules/
  Core/                       Contracts, Money/Time helpers, Audit, Outbox/Inbox primitives
  Business/                   Businesses, memberships, branches, roles, permissions, terminals, devices
  Sync/                       Push/pull transport, checkpoints, conflict queue
  Payment/                    Provider contracts, idempotency, webhooks, refunds
  Restaurant/                 Internal domains: Catalogue, Pricing, Promotions, POS, Orders, Kitchen,
                              WaitingTime, Tables, Inventory, Purchasing, Customers, Loyalty,
                              Delivery, Finance, Reporting, Compliance
resources/js/                 Shared React UI, layouts, hooks, lib, types
```

## 2. Restaurant Module Conventions

- **PSR-4:** `Modules\Restaurant\...`
- **Inertia Page Naming:** `Restaurant::POS/Index`, `Restaurant::Products/Index`, `Restaurant::Promotions/Index`, `Restaurant::Kitchen/Index`
- **Internal Layers:** `Models/`, `Http/Controllers/`, `Http/Requests/`, `Policies/`, `Actions/`, `Services/`, `DTOs/`, `Enums/`, `Events/`, `Listeners/`, `Jobs/`, `Exceptions/`, `routes/`, `database/migrations/`, `tests/`, `resources/js/{pages,components,hooks,stores,offline}/`.
