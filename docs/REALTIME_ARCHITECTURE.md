# Real-Time Communication Architecture

**Task:** R004 | **Transport:** Laravel Reverb + Laravel Echo (`ADR-024`).

- **Private Scoped Channels:** `private-business.{id}`, `private-branch.{id}.orders`, `private-branch.{id}.kitchen.{stationId}`, `private-branch.{id}.sync`.
- **Public Tracking:** Tokenised `order-tracking.{token}` (order status & ETA only; zero PII/allergens).
- **Source of Truth:** Database is authoritative; WebSockets trigger UI refresh with polling fallback on disconnect.
