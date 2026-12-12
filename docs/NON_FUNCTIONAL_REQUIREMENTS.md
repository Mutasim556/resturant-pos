# Non-Functional Requirements (NFR)

**Task:** R003 | **Note:** Targets below are proposed design goals, not measured benchmarks.

| ID | Category | Requirement | Target / Standard |
| :--- | :--- | :--- | :--- |
| `NFR-PERF-001` | Performance | POS item add / cart recalculation | `< 100ms` local UI response |
| `NFR-PERF-002` | Performance | Checkout & local receipt print trigger | `< 500ms` on LAN (MODE A/B) |
| `NFR-PERF-003` | Concurrency | Multi-counter simultaneous orders | >= 3–5 counters per branch without lock contention |
| `NFR-PERF-004` | Latency | KDS ticket appearance after order accept | `< 1s` on branch LAN |
| `NFR-SEC-001` | Security | Tenant isolation & RBAC | Deny-by-default server policies; zero cross-tenant leakage |
| `NFR-SEC-002` | Security | Payment data | Zero raw PAN, PIN, or CVV stored; PCI DSS scope minimised |
| `NFR-SEC-003` | Security | Audit trail | Append-only audit log for privileged actions, voids, refunds, overrides |
| `NFR-REL-001` | Reliability | Offline continuity | Branch LAN continues full counter/KDS/cash ops during WAN outage |
| `NFR-REL-002` | Data Integrity | Financial immutability | Posted orders/payments/ledgers immutable; reversals/refunds only |
| `NFR-REL-003` | Backup & Recovery | RPO / RTO (Branch & Cloud) | Automated daily backups; tested restore; RPO <= 15m, RTO <= 1h (target) |
| `NFR-A11Y-001` | Accessibility | WCAG & Input | WCAG 2.1 AA contrast, visible focus, keyboard shortcuts + 44px+ touch targets |
| `NFR-TEST-001` | Quality | Automated verification | Pest/PHPUnit + real MySQL concurrency + TypeScript/build + Playwright flows |
