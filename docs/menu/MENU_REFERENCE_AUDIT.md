# Menu Reference Audit — Spice n Grill (Southampton)

**Source:** `docs/references/spice-n-grill-menu-SOTON.pdf` (Pages 1–2)  
**Task:** R002  
**Status:** DRAFT — Pending Merchant Sign-off on `REQUIRES_VERIFICATION` items

---

## 1. Reference Restaurant Information (Treat as Reference Data Only)

| Field | Extracted Value | Source |
| :--- | :--- | :--- |
| **Business Name** | Spice n Grill (EST 2014) | Page 1, Page 2 |
| **Address** | 11 Onslow Road, Southampton, SO14 0JD | Page 2 |
| **Website** | `WWW.SPICENGRILL.CO.UK` | Page 2 |
| **Telephone** | `023 1234 1234` | Page 2 |
| **Listed Opening Hours** | Open 7 Days a Week — 3PM to 11PM (`15:00–23:00`) | Page 2 |
| **Currency** | GBP (`£` / integer pence) | Page 1, Page 2 |
| **Ingredient Disclosure** | `*` Lamb Donner is made with primarily lamb and has chicken added for a balanced flavour and texture | Page 1 |
| **General Allergen Notice** | *"All foods may contain traces of nuts, gluten & mustard and other allergens. If you have allergies, please speak to a member of staff before placing your order and will try our best to cater for your needs."* | Page 2 |
| **Dietary / Other Notices** | Halal logo shown on Page 2; *"Food may contain bones and whole spices."* | Page 2 |

> [!IMPORTANT]
> All business identity, opening hours, prices, and halal/dietary claims are **reference data only** and must be configurable per business/branch and verified by the merchant before live publication.

---

## 2. Category & Subcategory Structure (19 Menu Sections)

Categories must be data-driven (stored in DB, never hardcoded):

| # | Proposed Category | Subcategory (Optional) | PDF Page |
| :-: | :--- | :--- | :-: |
| 1 | Kebabs | Straight Cut Kebabs | 1 |
| 2 | Kebabs | Grilled Kebabs | 1 |
| 3 | Kebabs | Signature Kebabs | 1 |
| 4 | Kebabs | Special Shish Kebabs | 1 |
| 5 | Grill Platters | — | 1 |
| 6 | Lamb Chops | — | 1 |
| 7 | Chicken | Grilled Wings | 1 |
| 8 | Chicken | Fried Chicken | 1 |
| 9 | Chicken | Chicken Meals | 1 |
| 10 | Burgers | — | 1 |
| 11 | Wraps | — | 1 |
| 12 | Tacos | — | 1 |
| 13 | Kids Meals | — | 2 |
| 14 | Sides | — | 2 |
| 15 | Dips | — | 2 |
| 16 | Breads | — | 2 |
| 17 | Drinks | Milkshakes (Shakes) | 2 |
| 18 | Drinks | Soft Drinks | 2 |
| 19 | Desserts | — | 2 |

---

## 3. Product & Variant Distinction

- **Variants** represent core sellable SKUs/sizes/meats/piece-counts with distinct prices, recipes, or prep times:
  - Sizes: `Small`, `Regular`, `Large` (e.g., Kebabs `Large`, Fries `Small` / `Regular`).
  - Burger weights: `1/4lb`, `1/2lb` (Beef Burger, Cheese Burger).
  - Piece counts: `2pc`, `3pc`, `5pc`, `6pc`, `10pc`, `20pc` (Fried Chicken, Hot Wings, Grilled Wings, Lamb Chops, Nuggets, Goujons, Chilli Cheese Bites, Onion Rings, Pitta Bread).
  - Meat types: `Chicken`, `Lamb*`, `Mixed` (Kebabs, Special Shish).
  - Drink capacities: `330ml Can` (implied), `1.25l Bottle`, `500ml`, `1.5l`.
- **Modifiers** represent customer choices/add-ons attached to a product/variant (sides, flavours, heat levels, paid extras).

---

## 4. Discount Engine & Inventory Preparation

- **Discount Engine Support:** Menu structure separates permanent base prices (integer pence) and permanent meal upgrades (`+£2.99` / `299p`) from future temporary promotions (product, variant, category, multi-category, whole-order, min/max thresholds, `%` or fixed pence, caps, date/time/happy-hour, coupons, Buy X Get Y, combo promos, modifier inclusion/exclusion, branch/channel scope, stacking/priority).
- **Inventory & Costing Support:** Future schema must link products, variants, modifiers, and combos to raw ingredients, sub-recipes, exact decimal portion quantities, packaging, supplier SKUs, wastage, and stock availability—without inventing recipe weights or costs now.
