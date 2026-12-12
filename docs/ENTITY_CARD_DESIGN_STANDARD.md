# Entity Card Design Standard

All entity management cards (Branches, Employees, Counters, Devices, Kitchen Stations, Suppliers, Customers, Products, Categories, Promotions, Held Orders, Dining Tables) should compose from the shared entity card primitives:

- `resources/js/components/shared/animated-entity-card.tsx` (`AnimatedEntityCard`, `ENTITY_CARD_PALETTES`, `EntityCardVariant`)
- `resources/js/components/shared/entity-card-header.tsx` (`EntityCardHeader`)
- `resources/js/components/shared/entity-status-switch.tsx` (`EntityStatusSwitch`)
- `resources/js/components/shared/entity-card-actions.tsx` (`EntityCardActions`)
- `resources/js/components/shared/animated-status-indicator.tsx` (`AnimatedStatusIndicator`)

## Structure
1. **Section A — Colourful Identity Header**: Gradient background (`sage`, `emerald`, `blue`, `violet`, `amber`, `coral`, `rose`, `teal`), 48px pastel icon container, title/subtitle, optional badge (e.g. `Main Branch`), and `AnimatedStatusIndicator`.
2. **Section B — Information & Operational Status**: Pastel icon rows for key attributes and `EntityStatusSwitch` for lifecycle toggling.
3. **Section C — Action Footer**: Pill-shaped secondary actions (`Details`, `Edit`) on the left and primary selection/context action on the right.
