# Kitchen Architecture

**Task:** R004 | **Rule:** Configurable stations; parallel & sequential task dependencies (`ADR-018`).

- **Orchestration:** Order acceptance creates `kitchen_tasks` per station (`Grill`, `Fryer`, `Burger`, `Wrap & Taco`, `Bread`, `Drinks`, `Milkshake`, `Dessert`, `Packing`) with `preparation_dependencies`.
- **Events:** `OrderAccepted`, `KitchenTaskCreated`, `PreparationStarted`, `PreparationCompleted`, `OrderDelayed`, `OrderReady`, `OrderCancelled`.
- **Resilience:** Reverb/Echo for live KDS updates; polling fallback if WebSocket drops; kitchen printer fallback if KDS down.
