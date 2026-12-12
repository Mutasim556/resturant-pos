# Kitchen & Waiting-Time (ETA) Requirements

**Task:** R003 | **Rule:** Never invent prep times; never override safe cooking requirements.

- **Inputs:** Active station workload, pending tasks, product/variant prep times, quantities, station/equipment/staff capacity, batch cooking, parallel vs sequential dependencies, packing time, safety buffers, peak-hour demand, manager adjustments.
- **Outputs:** Pre-checkout estimate, post-acceptance promised ready timestamp, live revised ETA, delay notifications, separate delivery ETA.
- **Offline / Overload Fallback:** If a counter loses access to the shared kitchen queue (MODE C), mark ETA as `STALE / UNAVAILABLE` rather than guessing.
