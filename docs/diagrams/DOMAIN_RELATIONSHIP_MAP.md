# Domain Relationship Map

**Task:** R004

```mermaid
flowchart TB
    Core["Core (Contracts, Money, Time, Audit, Outbox)"]
    Business["Business (Tenancy, Branches, Roles, Terminals)"]
    Sync["Sync (Outbox/Inbox, Checkpoints, Conflicts)"]
    Payment["Payment (Providers, Intents, Webhooks, Refunds)"]
    Restaurant["Restaurant (Menu, Promos, POS, Orders, KDS, ETA, Inventory, Finance)"]

    Business --> Core
    Sync --> Core
    Sync --> Business
    Payment --> Core
    Payment --> Business
    Restaurant --> Core
    Restaurant --> Business
    Restaurant --> Sync
    Restaurant --> Payment
```
