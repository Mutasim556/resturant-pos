# Pricing Engine Architecture

**Task:** R004 | **Rule:** Deterministic parity between PHP (`Modules\Restaurant\Services\Pricing`) and TypeScript (`offline/pricing`) verified via shared JSON test fixtures (`ADR-010`).

- **Services:** `PriceResolver` → `ModifierPricingService` → `PromotionEligibilityService` → `PromotionEngine` → `DiscountAllocationService` → `TaxCalculationService` → `OrderPricingService` → `RefundCalculationService`.
- **Precision:** Integer pence throughout; deterministic half-up / largest-remainder rounding for line-level discount and VAT allocation; zero negative line/order totals.
