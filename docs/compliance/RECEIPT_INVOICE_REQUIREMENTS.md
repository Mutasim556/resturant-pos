# Receipt, Invoice & Credit Note Requirements

**Task:** R005 | **Sources:** HMRC VAT Notice 700/21

- **Document Types:** Ordinary sales receipt, Simplified VAT invoice (up to £250 inc. VAT), Full VAT invoice, Refund receipt / Credit note, Kitchen order ticket, Cash drawer X/Z report.
- **Immutability:** Stored as `document_snapshots` (58mm/80mm thermal + A4/PDF); historical reprints never recalculate prices/VAT or create duplicate sales.
- **Separation:** Legal VAT fields (legal name, address, VAT number, tax point, rate, net/VAT/gross) separated from operational fields (counter, cashier, ETA, QR tracking).
