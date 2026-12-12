# Modifier Engine Requirements — Spice n Grill

**Task:** R002 | **Source:** `docs/references/spice-n-grill-menu-SOTON.pdf`

---

## 1. Required Engine Capabilities

The modifier engine must support:
- Single-select & multi-select groups
- Required & optional groups (`min_selections`, `max_selections`, `default_option_id`)
- Free (`0p`) and paid (`>0p`) options, plus product/category-specific price overrides
- Conditional modifiers (e.g. flavour selection required on Signature Kebabs, optional/paid on Grilled Wings/Platter/Tacos)
- Quantity-based modifiers, per-option availability, and modifier-level allergen propagation

---

## 2. Menu Modifier Groups

| Group | Type | Required | Min/Max | Options & Pricing (Pence) | Applicable Products |
| :--- | :--- | :---: | :---: | :--- | :--- |
| **Kebab Side** | Single | Yes | 1 / 1 | `Pitta` (0p), `Naan` (0p), `Chips` (0p), `Rice` (0p) | Straight Cut, Grilled, Signature, Special Shish Kebabs |
| **Lamb Chops Side** | Single | Yes | 1 / 1 | `Rice` (0p), `Chips` (0p) | Lamb Chops (3pc, 6pc) |
| **Signature Kebab Flavour** | Single | Yes | 1 / 1 | `Satkora (Indian Lemon)` (0p), `Naga (Ghost Chilli)` (0p), `Satkora & Naga Combo` (0p), `Garlic Naga` (0p) | Signature Kebabs |
| **Grilled Wings Flavour** | Single | Yes | 1 / 1 | `Smokey BBQ` (0p), `Habanero` (0p), `Naga` (99p), `Shatkora` (99p), `Naga & Shatkora` (99p), `Garlic Naga` (99p), `Mango Habanero` (99p), `Korean BBQ` (99p) | Grilled Wings (5pc, 10pc, 20pc) |
| **Platter / Taco Extra Flavour** | Multi/Single | No | 0 / 1+ | `Satkora` (99p), `Naga` (99p), `Satkora & Naga` (99p), `Garlic Naga` (99p) | SNG Grill Platter, Tacos (`REQUIRES_VERIFICATION` on max) |
| **Heat Level** | Single | `REQUIRES_VERIFICATION` | 0–1 / 1 | `Gentle Heat` (0p), `Mild` (0p), `Medium` (0p), `Hot` (0p), `Naga Hot!` (0p) | `REQUIRES_VERIFICATION` (applicable products) |
| **Kebab Cheese** | Single | No | 0 / 1 | `Add Cheese` (+150p / £1.50) | All Kebabs |
| **Burger Cheese** | Single | No | 0 / 1 | `Add Cheese` (+100p / £1.00) | All Burgers |
| **Green Chillies** | Single | No | 0 / 1 | `Add Green Chillies` (+99p / £0.99) | Signature Kebabs (`REQUIRES_VERIFICATION` for other kebabs) |
| **Taco Dip** | Single | Yes | 1 / 1 | Choice of dip (0p — `Mayo`, `Ketchup`, `Garlic`, `BBQ`, `Hot Chilli`, `Sweet Chilli`, `Naga Chilli`, `Burger Sauce` assumed; `REQUIRES_VERIFICATION`) | All Tacos |
| **Can Flavour** | Single | Yes | 1 / 1 | `Coca Cola`, `Diet Coke`, `Pepsi`, `Rubicon Mango`, `Sprite`, `Fanta`, `Dr Pepper`, `Rio` (0p) | Cans, Kids Meals, Variety Meal, Make It a Meal |
| **Bottle Flavour (1.25l)** | Single | Yes | 1 / 1 | `Coca Cola`, `Diet Coke`, `Pepsi`, `Fanta` (0p) | Bottle (1.25l), Party Chicken Meal, Family Chicken Meal |
