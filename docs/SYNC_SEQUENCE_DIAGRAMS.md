# Synchronisation Sequence Diagrams (R023)

## 1. Cloud-to-Branch Configuration Synchronisation
```mermaid
sequenceDiagram
    participant Cloud as Cloud Server
    participant Branch as Branch-Local Server
    Cloud->>Branch: Authenticated Batch (Envelope v1, Cursor)
    Branch->>Branch: Verify R022 Node Credential & Sequence
    Branch->>Branch: Validate Envelope & Ownership (SyncEventValidator)
    Branch-->>Cloud: Ack (APPLIED / PENDING_DEPENDENCY, confirmed_cursor)
```

## 2. Lost Acknowledgement & Safe Retry
```mermaid
sequenceDiagram
    participant Branch as Branch-Local Server
    participant Cloud as Cloud Server
    Branch->>Cloud: Request Seq 100 (Event E1)
    Cloud->>Cloud: Apply E1 (Idempotent)
    Cloud--xBranch: Ack Lost
    Branch->>Cloud: Request Seq 101 (Retry Event E1)
    Cloud-->>Branch: Ack (ALREADY_APPLIED)
```

## 3. Credential Revocation & Replay Rejection
```mermaid
sequenceDiagram
    participant Node as Revoked Node
    participant Cloud as Cloud Server
    Node->>Cloud: Authenticated Request (Revoked Credential)
    Cloud->>Cloud: Verify Credential Status (REVOKED)
    Cloud-->>Node: 401/403 CREDENTIAL_REVOKED
```
