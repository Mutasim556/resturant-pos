# Logical Database Design

**Task:** R004 | **Engine:** MySQL `8.4.3` | **Note:** Candidate logical schema — no migrations created.

## Domain Table Groups

1. **Platform & Tenancy:** `users`, `businesses`, `business_users`, `branches`, `branch_users`, `roles`, `permissions`, `terminals`, `devices`, `business_settings`, `branch_settings`
2. **Product Catalogue:** `categories`, `products`, `product_variants`, `product_prices`, `product_availability`, `modifier_groups`, `modifier_options`, `product_modifier_groups`, `modifier_price_overrides`, `combos`, `combo_groups`, `combo_group_items`, `menu_versions`
3. **Ingredients & Allergens:** `ingredients`, `ingredient_units`, `ingredient_unit_conversions`, `allergens`, `ingredient_allergens`, `recipes`, `recipe_versions`, `recipe_items`, `product_recipe_assignments`, `modifier_recipe_assignments`, `allergen_approvals`
4. **Pricing & Promotions:** `tax_rates`, `tax_rules`, `promotions`, `promotion_versions`, `promotion_conditions`, `promotion_targets`, `promotion_rewards`, `promotion_schedules`, `promotion_coupons`, `promotion_redemptions`, `promotion_quotas`, `discount_approvals`
5. **POS & Orders:** `carts`, `cart_items`, `cart_item_modifiers`, `held_order_history`, `orders`, `order_items`, `order_item_modifiers`, `order_discounts`, `order_item_discounts`, `order_item_taxes`, `order_status_history`, `order_amendments`, `order_notes`
6. **Payments & Cash:** `payment_methods`, `payments`, `payment_allocations`, `payment_attempts`, `payment_provider_events`, `refunds`, `refund_items`, `cash_registers`, `cash_sessions`, `cash_movements`, `cash_counts`, `cash_variance_approvals`, `receipt_documents`
7. **Kitchen & ETA:** `kitchen_stations`, `kitchen_equipment`, `station_capacities`, `product_preparation_rules`, `preparation_dependencies`, `kitchen_tasks`, `kitchen_task_history`, `kitchen_workload_snapshots`, `order_eta_history`, `station_availability`
8. **Dine-In:** `dining_areas`, `restaurant_tables`, `table_sessions`, `table_reservations`, `table_order_assignments`, `bill_splits`
9. **Inventory & Purchasing:** `stock_locations`, `ingredient_batches`, `stock_movements`, `stock_balances`, `stock_reservations`, `stock_counts`, `stock_adjustments`, `stock_transfers`, `stock_transfer_items`, `wastages`, `inventory_cost_layers`, `suppliers`, `supplier_products`, `purchase_orders`, `purchase_order_items`, `goods_receipts`, `goods_receipt_items`, `purchase_invoices`, `purchase_invoice_items`, `supplier_returns`, `supplier_payments`
10. **Customers & Delivery:** `customers`, `customer_addresses`, `customer_groups`, `customer_group_memberships`, `customer_consents`, `loyalty_accounts`, `loyalty_transactions`, `gift_cards`, `gift_card_transactions`, `delivery_zones`, `delivery_drivers`, `deliveries`, `delivery_status_history`, `scheduled_order_slots`, `order_tracking_tokens`
11. **Finance, Compliance & Sync:** `expense_categories`, `expenses`, `daily_closings`, `tips`, `tip_allocations`, `food_safety_logs`, `compliance_documents`, `audit_logs`, `sync_nodes`, `sync_events`, `sync_inbox`, `sync_outbox`, `sync_checkpoints`, `sync_conflicts`, `device_heartbeats`, `print_jobs`, `document_snapshots`, `notification_outbox` *(SaaS subscription tables removed per R008.1)*
