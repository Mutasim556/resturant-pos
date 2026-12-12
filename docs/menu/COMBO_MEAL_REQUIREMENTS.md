# Combo & Meal Deal Requirements — Spice n Grill

**Task:** R002 | **Source:** `docs/references/spice-n-grill-menu-SOTON.pdf`

---

## 1. Menu Combos & Meal Deals

| Combo / Deal | Price (GBP / Pence) | Included Components & Selection Rules | Page |
| :--- | :--- | :--- | :-: |
| **SNG Grill Platter** | £27.99 (`2799p`) | Fixed meats (Lamb Donner*, Chicken Donner, Lamb Shish, Chicken Shish, Lamb Chops) + **Choice of:** `2 Naan`, `2 Chips`, or `1 Chips and 1 Naan`. Optional extra flavour `+£0.99` (`99p`). | 1 |
| **Party Chicken Meal** | £26.99 (`2699p`) | Fixed: `12pc Chicken`, `8 Wings`, `4 Fries`, `1x Bottle of Drink (1.25l)` (customer selects bottle flavour). | 1 |
| **Family Chicken Meal** | £18.99 (`1899p`) | Fixed: `8pc Chicken`, `2 Fries`, `1x Bottle of Drink (1.25l)` (customer selects bottle flavour). | 1 |
| **Variety Meal** | £9.49 (`949p`) | Fixed: `2pc Chicken`, `2pc Wings`, `2pc Strips`, `Fries`, `1x Can of Drink` (customer selects can flavour). | 1 |
| **Make It a Meal** | +£2.99 (`299p`) | Upgrade: `Chips OR Rice` + `1x Can of Drink`. Eligible base products (`Burgers`, `Wraps`, `Kebabs`, `Tacos`) marked `REQUIRES_VERIFICATION`. | 1 |
| **Kids Cheese Burger Meal** | £6.49 (`649p`) | Fixed: `Cheese Burger` + `Fries` + `1x Can of Drink` (customer selects can flavour). | 2 |
| **Kids Chicken Nuggets 6pc** | £6.49 (`649p`) | Fixed: `6pc Chicken Nuggets` + `Fries` + `1x Can of Drink` (customer selects can flavour). | 2 |
| **Combo Shake** | +£1.00 (`100p` over £4.99 base = £5.99 / `599p`) | Mix any `2` milkshake flavours from the 11-flavour list. | 2 |

---

## 2. Required Platform Combo Capabilities

- Fixed components, customer-selectable component groups, min/max quantities, and paid upgrades.
- Individual ingredient consumption per component (for inventory) and individual kitchen station routing per component (e.g., Fries → Fryer, Naan → Bread, Drink → Drinks).
