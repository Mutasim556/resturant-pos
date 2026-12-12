# Deterministic VAT Calculation Rules

**Task:** R005 | **Rule:** Integer pence, VAT fraction on VAT-inclusive prices, immutable historical snapshots.

- **VAT-Inclusive Formula:** `vat_pence = round_half_up(gross_pence * rate_bps / (10000 + rate_bps))`; `net_pence = gross_pence - vat_pence`.
  - *Example:* Gross `£12.00` (`1200p`), 20% (`2000 bps`) → `vat = 200p` (`£2.00`), `net = 1000p` (`£10.00`).
- **Discounted Basket Fixture:** Original `£60.00` (`6000p`), 20% off, min £30, max cap `£10.00` (`1000p`) → Final Gross `£50.00` (`5000p`), `vat = 833p`, `net = 4167p` (`4167 + 833 = 5000p`).
- **Mixed-Rate & Refunds:** Allocate discounts proportionally across eligible lines before VAT calculation; refunds use the original order's allocated discount and tax snapshot.
