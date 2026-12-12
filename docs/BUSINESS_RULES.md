# Central Business Rules & State Diagrams

**Task:** R003

---

## 1. Business Rule Register

| ID | Domain | Rule |
| :--- | :--- | :--- |
| `BR-TENANT-001` | Tenancy | Never trust client-supplied `business_id` or `branch_id`; derive from authenticated session/device token. |
| `BR-PRICE-001` | Pricing | All money stored in integer pence (GBP); historical order snapshots are immutable. |
| `BR-MOD-001` | Modifiers | Server validates min/max selections and conditional rules before order acceptance. |
| `BR-PROMO-001` | Promotions | `Europe/London` schedules with start-inclusive, end-exclusive boundaries; default non-stackable. |
| `BR-PROMO-002` | Promotions | Prevent negative line prices and negative order totals; deterministic rounding. |
| `BR-HELD-001` | Held Carts | Unpaid held carts create zero revenue, zero payments, zero kitchen tasks, and zero stock deduction. |
| `BR-ORDER-001` | Orders | Order state, payment state, and kitchen task state are independent state machines. |
| `BR-KDS-001` | Kitchen | An order is `Ready` only when all required station prep tasks and packing are complete. |
| `BR-PAY-001` | Payments | Idempotency keys required on all payment/refund requests; card sales never increase drawer cash. |
| `BR-INV-001` | Inventory | Unprepared cancelled items do not deduct ingredients; prepared cancelled items record wastage. |
| `BR-ALLERGY-001` | Food Safety | Never infer `VERIFIED_ABSENCE` from product name or modifier removal; unknown recipes blocked online. |
| `BR-OFFLINE-001` | Offline | No silent last-write-wins on financial records; completed offline discounts are never silently altered on sync. |

---

## 2. Core State Diagrams

### Order Lifecycle
```mermaid
stateDiagram-v2
    [*] --> PendingAcceptance
    PendingAcceptance --> Accepted : accept_order
    PendingAcceptance --> Cancelled : reject_or_cancel
    Accepted --> Preparing : kds_start
    Preparing --> Ready : all_tasks_complete
    Ready --> OutForDelivery : dispatch_delivery
    Ready --> Completed : customer_collected
    OutForDelivery --> Completed : delivered
    Accepted --> Cancelled : authorised_cancel
```

### Payment Lifecycle
```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Authorised : provider_auth
    Pending --> Captured : cash_or_instant_capture
    Authorised --> Captured : capture
    Pending --> Failed : error_or_timeout
    Pending --> Cancelled : void_before_capture
    Captured --> PartiallyRefunded : partial_refund
    Captured --> Refunded : full_refund
    PartiallyRefunded --> Refunded : remaining_refund
```
