# Order Lifecycle

**Task:** R003 | **Rule:** Order state is independent of Payment state and Kitchen Task state (`BR-ORDER-001`).

## States & Transitions

| State | Allowed Next States | Responsible Actor | Audit & Side Effects |
| :--- | :--- | :--- | :--- |
| `PendingAcceptance` | `Accepted`, `Cancelled` | Cashier / Branch Mgr | Online/kiosk orders await branch acceptance; auto-pause if branch offline. |
| `Accepted` | `Preparing`, `Cancelled` | System / Kitchen / Supervisor | Immutable price/allergen snapshot locked; KDS tasks dispatched. |
| `Preparing` | `Ready`, `Cancelled` | Kitchen Staff / Supervisor | Station prep started; cancellation of prepared food records wastage. |
| `Ready` | `OutForDelivery`, `Completed` | Kitchen / Packing / Delivery | All station tasks + packing complete (`BR-KDS-001`). |
| `OutForDelivery` | `Completed` | Delivery Staff | Driver assigned and dispatched. |
| `Completed` | — (Terminal; refunds via Payment) | System / Cashier / Driver | Historical record immutable. |
| `Cancelled` | — (Terminal) | Supervisor / Manager | Mandatory reason; audit logged; triggers refund if paid. |
