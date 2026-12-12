# Deployment & Failure-Mode Architecture

**Task:** R004

## 1. Connectivity & Failure Modes (MODE A–H)

| Mode | Scenario | Authority | Allowed | Restricted / Warning |
| :--- | :--- | :--- | :--- | :--- |
| **MODE A** | Cloud + LAN available | Cloud (config) + Edge (ops) | All features | — |
| **MODE B** | WAN down, LAN up | Branch Edge | POS, KDS, held carts, cash, local print, versioned promos | Online ordering auto-paused; global promo quotas capped |
| **MODE C** | Counter disconnected | Browser IndexedDB | Cached menu/promos, local held carts, pending cash orders | No shared KDS, no held-cart transfer, no live ETA (`STALE`) |
| **MODE D** | Branch server down | Browser (MODE C) | Emergency cash drafts only | Shared KDS/held-cart/inventory unavailable |
| **MODE E** | Cloud down | Branch Edge (MODE B) | Full branch ops | Cross-branch reports & cloud sync queued |
| **MODE F** | Payment provider down | Branch Edge | Cash; idempotent status enquiry | Card checkout blocked/deferred per provider policy |
| **MODE G** | Printer down | Branch Edge | Order & payment succeed | Print job queued for retry; sale never duplicated |
| **MODE H** | KDS down | Branch Edge | POS & kitchen printer fallback | Live KDS & ETA degraded |
