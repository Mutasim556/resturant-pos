# Multi-Tenancy & Isolation Architecture

**Task:** R004 | **Model:** Shared-database multi-tenancy with strict `business_id` / `branch_id` scoping (`ADR-004`).

## 1. Hierarchy & Context Resolution

- `User` (identity) → `business_users` (tenant membership + role) → `branch_users` (branch access) → `terminals` / `devices` (counter binding).
- **Trusted Context:** Resolved server-side from authenticated session + active business/branch/device token. Client-supplied `business_id` or `branch_id` is **never** trusted as proof of authority.
- **Scoped Layers:** Eloquent global/local scopes, route model binding, API endpoints, queued jobs (explicit tenant payload), Redis keys (`t:{business_id}:b:{branch_id}:...`), private storage paths, exports, Reverb channels, sync events, and IndexedDB caches.

```mermaid
flowchart LR
    Req["HTTP / API / WS Request"] --> Auth["Auth + Device Middleware"]
    Auth --> Ctx["Trusted TenantContext (business_id, branch_id, terminal_id)"]
    Ctx --> Policy["Laravel Policy (RBAC)"]
    Policy --> Scope["Scoped Query / Job / Cache / Broadcast"]
```
