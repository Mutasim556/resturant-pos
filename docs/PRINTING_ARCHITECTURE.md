# Printing & Hardware Architecture

**Task:** R004 | **Rule:** Printer failure never fails or duplicates a sale (`ADR-025`).

- **Print Queue:** `print_jobs` table claimed by local print agent (ESC/POS bridge for 58/80mm thermal printers & RJ11/12 cash drawers).
- **Resilience:** Retries, failure alerts, permission-gated reprints, and immutable `document_snapshots` for historical receipts.
