# Entity Relationship Diagrams (14 Domains)

**Task:** R004

## 1. Platform & Tenancy
```mermaid
erDiagram
    businesses ||--o{ business_users : has
    users ||--o{ business_users : belongs
    businesses ||--o{ branches : owns
    branches ||--o{ branch_users : has
    branches ||--o{ terminals : operates
    terminals ||--o{ devices : binds
```

## 2. Product Catalogue & Variants
```mermaid
erDiagram
    categories ||--o{ products : contains
    products ||--o{ product_variants : has
    products ||--o{ product_prices : priced_at
    product_variants ||--o{ product_prices : priced_at
```

## 3. Modifiers & Combo Meals
```mermaid
erDiagram
    products ||--o{ product_modifier_groups : assigns
    modifier_groups ||--o{ modifier_options : contains
    combos ||--o{ combo_groups : has
    combo_groups ||--o{ combo_group_items : includes
```

## 4. Ingredients, Recipes & Allergens
```mermaid
erDiagram
    ingredients ||--o{ ingredient_allergens : declares
    allergens ||--o{ ingredient_allergens : maps
    recipes ||--o{ recipe_versions : versions
    recipe_versions ||--o{ recipe_items : uses
    ingredients ||--o{ recipe_items : consumed_in
```

## 5. Pricing, VAT & Promotions
```mermaid
erDiagram
    promotions ||--o{ promotion_versions : versions
    promotion_versions ||--o{ promotion_conditions : requires
    promotion_versions ||--o{ promotion_rewards : grants
    promotion_versions ||--o{ promotion_quotas : allocates
    promotion_versions ||--o{ promotion_redemptions : records
```

## 6. Carts & Held Orders
```mermaid
erDiagram
    carts ||--o{ cart_items : contains
    cart_items ||--o{ cart_item_modifiers : customises
    carts ||--o{ held_order_history : logs
```

## 7. Orders & Payments
```mermaid
erDiagram
    orders ||--o{ order_items : contains
    order_items ||--o{ order_item_modifiers : snapshots
    orders ||--o{ payments : settled_by
    payments ||--o{ refunds : reversed_by
```

## 8. Cash Registers & Shifts
```mermaid
erDiagram
    cash_registers ||--o{ cash_sessions : opens
    cash_sessions ||--o{ cash_movements : records
    cash_sessions ||--o{ cash_counts : closes_with
```

## 9. Kitchen Stations & Preparation Tasks
```mermaid
erDiagram
    kitchen_stations ||--o{ kitchen_tasks : executes
    orders ||--o{ kitchen_tasks : dispatches
    kitchen_tasks ||--o{ kitchen_task_history : logs
```

## 10. Inventory & Purchasing
```mermaid
erDiagram
    stock_locations ||--o{ stock_movements : records
    ingredients ||--o{ stock_movements : tracks
    suppliers ||--o{ purchase_orders : receives
    purchase_orders ||--o{ goods_receipts : fulfilled_by
```

## 11. Customers & Loyalty
```mermaid
erDiagram
    customers ||--o{ customer_addresses : has
    customers ||--o{ loyalty_accounts : owns
    loyalty_accounts ||--o{ loyalty_transactions : records
```

## 12. Online Ordering & Delivery
```mermaid
erDiagram
    delivery_zones ||--o{ deliveries : covers
    delivery_drivers ||--o{ deliveries : assigned
    orders ||--o| deliveries : fulfilled_by
```

## 13. Offline Synchronisation
```mermaid
erDiagram
    sync_nodes ||--o{ sync_outbox : queues
    sync_nodes ||--o{ sync_inbox : deduplicates
    sync_nodes ||--o{ sync_checkpoints : tracks
    sync_inbox ||--o{ sync_conflicts : flags
```

## 14. ~~Future Subscriptions~~ *(REMOVED FROM SCOPE — R008.1)*
*(Removed per R008.1 scope correction.)*
