# Conceptual Menu Data Model — Restaurant POS

**Task:** R002 | **Note:** Conceptual design only — no migrations or tables created.

---

```mermaid
erDiagram
    CATEGORIES ||--o{ CATEGORIES : "parent_id"
    CATEGORIES ||--o{ PRODUCTS : "has"
    PRODUCTS ||--o{ PRODUCT_VARIANTS : "has"
    PRODUCTS ||--o{ PRODUCT_PRICES : "base_price"
    PRODUCT_VARIANTS ||--o{ PRODUCT_PRICES : "variant_price"
    MODIFIER_GROUPS ||--o{ MODIFIER_OPTIONS : "contains"
    PRODUCTS ||--o{ PRODUCT_MODIFIER_GROUPS : "assigns"
    MODIFIER_GROUPS ||--o{ PRODUCT_MODIFIER_GROUPS : "assigned_to"
    PRODUCT_MODIFIER_GROUPS ||--o{ MODIFIER_PRICE_OVERRIDES : "overrides"
    COMBOS ||--o{ COMBO_SELECTION_GROUPS : "has"
    COMBO_SELECTION_GROUPS ||--o{ PRODUCTS : "includes"
    PRODUCTS ||--o{ RECIPES : "uses"
    PRODUCT_VARIANTS ||--o{ RECIPES : "uses"
    RECIPES ||--o{ INGREDIENTS : "consumes"
    INGREDIENTS ||--o{ ALLERGENS : "declares"
    KITCHEN_STATIONS ||--o{ PRODUCT_PREPARATION_TASKS : "routes_to"
    PRODUCTS ||--o{ PRODUCT_PREPARATION_TASKS : "requires"
```
