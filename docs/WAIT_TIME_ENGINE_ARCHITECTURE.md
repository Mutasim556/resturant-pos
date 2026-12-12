# Waiting-Time (ETA) Engine Architecture

**Task:** R004 | **Services:** `KitchenWorkloadService`, `StationCapacityService`, `PreparationTimeResolver`, `KitchenScheduler`, `WaitTimeEstimator`, `EtaHistoryService`.

- **Algorithm:** Computes critical-path completion across active station queues, equipment capacity, batching, sequential dependencies, and packing time (`estimated_ready_at` vs `promised_ready_at`).
- **Distinction:** Separate Kitchen ETA, Collection ETA, and Delivery ETA.
- **Fallback:** Marks ETA `STALE` when terminal is disconnected from branch server (MODE C). Never invents prep times.
