# Inventory & Purchasing Business Rules

**Task:** R003 | **Rule:** No direct unaudited stock balance editing.

- **Recipes & Consumption:** Link products, variants, modifiers, and combos to raw ingredients, sub-recipes, and packaging with exact decimal quantities.
- **Reservation vs Deduction:** Reserve stock on order acceptance (where enabled); post actual ingredient deduction once; prevent double deduction.
- **Cancellation vs Wastage (`BR-INV-001`):** Unprepared cancelled items release reservation without deduction; prepared cancelled items record food wastage.
- **Purchasing & Counts:** Suppliers, POs, goods receiving, purchase invoices, supplier returns, stock transfers, physical stock counts, COGS.
