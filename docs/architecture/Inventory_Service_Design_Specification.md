# Inventory Service Design Specification

**Document Version:** 2.0  
**Implementation Status:** As Built  
**Project:** Inventory Intelligence Platform  
**Framework:** Laravel 13.20  
**PHP:** 8.3+  
**Primary Service:** `App\Services\InventoryTransactionService`  
**Last Updated:** 24 July 2026  
**Copyright:** Copyright (c) 2026 As'ad Alisabeni

---

## 1. Purpose

This document specifies the implemented design, contracts, invariants, transaction boundaries, concurrency behavior, and integration points of the inventory domain service.

It is an as-built specification. Where older planning documents describe a draft/approval lifecycle, single-warehouse stock, transaction types such as `PURCHASE` or `SALES`, or a read-only stock service, this document takes precedence for the current implementation.

The service is responsible for protecting the immutable inventory ledger and synchronizing its materialized stock projection. It is not a generic CRUD service.

---

## 2. Scope

### 2.1 Included

- Reading and paginating inventory ledger entries.
- Looking up ledger entries by internal ID or public transaction number.
- Reading current stock for one product, optionally within one warehouse.
- Posting inbound and outbound ledger entries.
- Deriving stock-adjustment direction and quantity from a physical count.
- Posting atomic stock transfers between warehouses.
- Reversing posted ledger entries without mutating the original.
- Maintaining `inventory_stocks` as a materialized projection.
- Enforcing product, supplier, warehouse, unit, quantity, date, evidence, and stock rules.
- Preventing current and historical negative stock unless an authorized override is supplied.
- Applying database transactions, row locks, and deadlock retries.

### 2.2 Excluded

- HTTP validation and response formatting.
- Authentication and permission resolution.
- Purchase-order approval and remaining-quantity policy.
- Creation of stock-opname header records.
- Product, supplier, warehouse, or user CRUD.
- Draft, approval, cancellation, or posting workflows for inventory transactions.
- Reservations, allocations, batch/lot tracking, serial numbers, expiry dates, valuation, or costing.
- Automatic accounting journals for inventory movements.
- Forecasting and AI recommendations.

These excluded concerns are handled by controllers or other modules, or remain future work.

---

## 3. Design Classification

`InventoryTransactionService` is a **domain-oriented application service**.

It is a domain service because it coordinates business rules that do not naturally belong to a single entity:

- immutable ledger creation;
- historical balance validation;
- cross-warehouse transfers;
- reversals;
- stock projection synchronization; and
- transactional concurrency control.

It is physically located in `app/Services` to preserve the project's current lightweight DDD convention. Its logical ownership remains the Inventory domain. A future namespace move to `App\Domain\Inventory\Services` must not change its public behavior.

---

## 4. Authoritative Implementation Files

| Concern | Implementation |
|---|---|
| Domain service | `app/Services/InventoryTransactionService.php` |
| Transaction type | `app/Enums/InventoryTransactionType.php` |
| Movement direction | `app/Enums/InventoryMovementDirection.php` |
| Domain exceptions | `app/Domain/Inventory/Exceptions/` |
| Immutable ledger model | `app/Models/InventoryTransaction.php` |
| Stock projection model | `app/Models/InventoryStock.php` |
| Transfer header model | `app/Models/InventoryTransfer.php` |
| Opname evidence model | `app/Models/StockOpname.php` |
| Warehouse model | `app/Models/Warehouse.php` |
| Transaction HTTP boundary | `app/Http/Controllers/InventoryTransactionController.php` |
| Transfer integration | `app/Http/Controllers/InventoryTransferController.php` |
| Opname integration | `app/Http/Controllers/StockOpnameController.php` |
| PO receipt integration | `app/Http/Controllers/GoodsReceiptController.php` |
| HTTP request validation | `app/Http/Requests/StoreInventoryTransactionRequest.php` |
| Permission defaults | `database/seeders/PermissionSeeder.php` |
| Service feature tests | `tests/Feature/InventoryTransactionServiceTest.php` |

---

## 5. Core Architecture

```mermaid
flowchart LR
    UI["Blade UI"] --> HTTP["Route + Controller + Form Request"]
    HTTP --> AUTH["Gate / database-backed permission"]
    AUTH --> SVC["InventoryTransactionService"]
    SVC --> PROD["Product"]
    SVC --> SUP["Supplier"]
    SVC --> WH["Warehouse"]
    SVC --> LEDGER["InventoryTransaction<br>immutable ledger"]
    SVC --> STOCK["InventoryStock<br>materialized projection"]
    SVC --> TRANSFER["InventoryTransfer<br>transfer evidence"]
```

### 5.1 Source of truth

`inventory_transactions` is the authoritative inventory ledger.

`inventory_stocks` is a derived, materialized projection used for fast operational reads and locking. It is updated in the same database transaction as each ledger write. It can be reconciled or rebuilt from the ledger.

The Product model does not store current stock.

### 5.2 Immediate posting

The implemented inventory ledger has no `status` column. A transaction created through this service is posted immediately and affects the ledger and stock projection atomically.

There is currently no inventory `DRAFT`, `APPROVED`, or `CANCELLED` lifecycle. Such a workflow must be modeled as a separate document layer before calling this service.

### 5.3 Immutability

The application exposes no edit or delete operation for posted ledger entries. Corrections use `reverse()`, which creates a new opposite entry linked through `reversal_of_id`.

Immutability is currently enforced at the application and routing layers, plus the unique reversal relationship. It is not enforced by database triggers.

---

## 6. Domain Model

```mermaid
erDiagram
    PRODUCT ||--o{ INVENTORY_TRANSACTION : has
    WAREHOUSE ||--o{ INVENTORY_TRANSACTION : records
    SUPPLIER o|--o{ INVENTORY_TRANSACTION : supplies
    USER o|--o{ INVENTORY_TRANSACTION : creates
    INVENTORY_TRANSACTION o|--o| INVENTORY_TRANSACTION : reverses
    PRODUCT ||--o{ INVENTORY_STOCK : projects
    WAREHOUSE ||--o{ INVENTORY_STOCK : contains
    PRODUCT ||--o{ INVENTORY_TRANSFER : moves
    WAREHOUSE ||--o{ INVENTORY_TRANSFER : source
    WAREHOUSE ||--o{ INVENTORY_TRANSFER : destination
    INVENTORY_TRANSACTION o|--o| STOCK_OPNAME : explains
```

### 6.1 Ledger identity

- Internal identity: auto-increment database ID.
- Public identity: `INV-` followed by a ULID encoded in base32.
- Transaction number is unique and generated only by the service.

### 6.2 Transfer identity

- Public transfer number: `TRF-` followed by a ULID encoded in base32.
- One transfer produces one `inventory_transfers` header and two ledger entries.
- Both ledger entries use `reference_type = STOCK_TRANSFER` and share the transfer number as `reference_number`.

### 6.3 Projection uniqueness

`inventory_stocks` has one logical row per:

```text
(product_id, warehouse_id)
```

The application never treats this projection as an independent source of inventory changes.

---

## 7. Transaction Types

| Enum | Direction | Direct `create()` | Supplier | Notes |
|---|---|---:|---|---|
| `INITIAL_STOCK` | `IN` | Yes | Optional | Used to establish an opening balance. |
| `GOODS_RECEIPT` | `IN` | Yes | Required and active | May be called by PO goods receipt. |
| `GOODS_ISSUE` | `OUT` | Yes | Optional | Subject to negative-stock validation. |
| `STOCK_ADJUSTMENT` | Derived | Yes | Optional | Requires physical quantity and evidence. |
| `STOCK_TRANSFER` | Paired `OUT`/`IN` | No | Not used | Created only through `transfer()`. |
| `REVERSAL` | Opposite of original | No | Copied | Created only through `reverse()`. |

`movement_direction` is never trusted from caller input.

---

## 8. Public Service Contract

### 8.1 Read methods

| Method | Return | Behavior |
|---|---|---|
| `getAll()` | Eloquent collection | Returns all ledger entries newest first with core relationships. |
| `paginate(int $perPage = 15)` | Length-aware paginator | Returns newest entries using `transaction_date DESC, id DESC`. |
| `findById(int $id)` | `InventoryTransaction` | Fails with `ModelNotFoundException` when absent. |
| `findByTransactionNumber(string $number)` | `InventoryTransaction` | Looks up the unique public number or fails. |
| `currentStockForProduct(int $productId, ?int $warehouseId = null)` | Numeric string | Returns three-decimal stock for one warehouse or the sum across warehouses. |

Read methods eager-load:

- product;
- warehouse;
- supplier;
- creator; and
- original reversal target where applicable.

### 8.2 Write methods

| Method | Return | Atomic effects |
|---|---|---|
| `create(array $data, User $actor, bool $mayOverrideNegativeStock = false)` | `InventoryTransaction` | Creates one ledger row and updates one stock row. |
| `transfer(array $data, User $actor, bool $mayOverrideNegativeStock = false)` | `InventoryTransfer` | Creates one transfer header, two ledger rows, and updates two stock rows. |
| `reverse(InventoryTransaction $transaction, User $actor, bool $mayOverrideNegativeStock = false, ?string $notes = null)` | `InventoryTransaction` | Creates one linked opposite ledger row and updates one stock row. |

All write methods execute in `DB::transaction(..., attempts: 3)`.

---

## 9. `create()` Contract

### 9.1 Input

| Field | Requirement |
|---|---|
| `transaction_date` | Required; parseable; not in the future. |
| `product_id` | Required positive integer; product must exist and be active. |
| `warehouse_id` | Optional at service boundary; defaults to the default warehouse. Required by the primary HTTP form. |
| `supplier_id` | Required only for `GOODS_RECEIPT`; when supplied it must exist and be active. |
| `transaction_type` | Required enum instance or valid enum string. |
| `quantity` | Required for fixed-direction types; greater than zero; maximum three decimals. |
| `physical_quantity` | Required for adjustment; zero or greater; maximum three decimals. |
| `unit` | Required; normalized comparison must equal the Product master unit. |
| `reference_type` | Optional except for adjustment. |
| `reference_number` | Optional except for adjustment. |
| `notes` | Optional except for adjustment. |

Caller-supplied values for transaction number, movement direction, creator, and reversal linkage are ignored because they are generated internally.

### 9.2 Processing sequence

```mermaid
sequenceDiagram
    participant C as Controller
    participant S as InventoryTransactionService
    participant DB as Database

    C->>S: create(validated data, actor, override)
    S->>DB: begin transaction
    S->>S: resolve type and evidence rules
    S->>DB: lock active product
    S->>S: verify product unit
    S->>DB: lock active warehouse
    S->>DB: lock supplier when provided
    S->>DB: lock or create stock projection
    S->>S: derive quantity and direction
    S->>DB: replay warehouse/product ledger if outbound
    S->>DB: insert immutable ledger row
    S->>DB: update stock projection
    S->>DB: commit
    S-->>C: hydrated transaction
```

### 9.3 Adjustment behavior

An adjustment represents a physical target quantity, not a caller-selected movement.

```text
difference = physical_quantity - current_projected_quantity
```

- Positive difference produces an inbound entry.
- Negative difference produces an outbound entry.
- Zero difference is rejected because no ledger movement is required.
- Stored transaction quantity is the absolute difference.
- Reference type, reference number, and notes are mandatory evidence.

Stock opname handles a zero difference outside the service by storing an opname record without creating a ledger adjustment.

### 9.4 Result

On success:

- one immutable ledger entry exists;
- the matching stock projection reflects the signed movement;
- both writes commit together; and
- the returned model includes product, warehouse, supplier, and creator.

---

## 10. `transfer()` Contract

### 10.1 Input

| Field | Requirement |
|---|---|
| `transfer_date` | Required; parseable; not in the future. |
| `source_warehouse_id` | Required positive ID; active; different from destination. |
| `destination_warehouse_id` | Required positive ID; active; different from source. |
| `product_id` | Required; product must exist and be active. |
| `quantity` | Required; greater than zero; maximum three decimals. |
| `unit` | Required; must match Product master unit. |
| `notes` | Required non-empty transfer reason. |

### 10.2 Atomic effects

```mermaid
sequenceDiagram
    participant S as InventoryTransactionService
    participant DB as Database

    S->>DB: begin transaction
    S->>DB: lock both active warehouses in ID order
    S->>DB: lock product
    S->>DB: lock/create source and destination stock
    S->>DB: validate source historical balance
    S->>DB: create transfer header
    S->>DB: create source STOCK_TRANSFER / OUT ledger row
    S->>DB: create destination STOCK_TRANSFER / IN ledger row
    S->>DB: decrement source projection
    S->>DB: increment destination projection
    S->>DB: commit
```

The operation cannot partially complete. Failure rolls back the header, both ledger entries, and both projection changes.

### 10.3 Balance rule

Only the source warehouse is checked for negative stock. The destination movement is inbound and therefore cannot reduce its balance.

The override flag applies to the source validation only and must be authorized before the service call.

---

## 11. `reverse()` Contract

### 11.1 Preconditions

- The original transaction must still exist.
- A `REVERSAL` transaction cannot itself be reversed.
- The original must not already have a reversal.
- The product and its warehouse stock projection are locked.
- An outbound reversal must satisfy historical negative-stock rules unless override is allowed.

### 11.2 Generated reversal

The service creates a new entry with:

- current server time as transaction date;
- the same product, warehouse, supplier, unit, and quantity;
- opposite movement direction;
- type `REVERSAL`;
- `reference_type = REVERSAL`;
- original transaction number as reference number;
- `reversal_of_id` pointing to the original;
- supplied notes or an automatically generated reason; and
- the current actor as creator.

The original row is not changed.

The database enforces a unique `reversal_of_id`, providing a second defense against duplicate reversal.

---

## 12. Quantity and Precision Model

Persistent quantities use:

```text
DECIMAL(15, 3)
```

The service converts all write-side quantities to integer milliunits:

```text
1.000 unit = 1000 milliunits
```

This avoids binary floating-point arithmetic for ledger and projection mutations.

Accepted input:

- integer, float, or numeric string;
- optional decimal component;
- at most three decimal places.

Ordinary movements must be greater than zero. Internal projection parsing may allow zero or negative values so legacy or explicitly overridden states can still be processed safely.

`currentStockForProduct()` returns a formatted three-decimal string. Its all-warehouse aggregation uses the database sum over the materialized projection.

---

## 13. Negative-Stock and Historical Validation

### 13.1 Default rule

An outbound entry is rejected if it would:

- make the current balance negative; or
- create a negative balance at any later point in the historical ledger.

### 13.2 Historical algorithm

For the selected product and warehouse:

1. Read ledger entries ordered by `transaction_date ASC, id ASC`.
2. Replay a running signed balance from zero.
3. Insert the proposed signed movement at its chronological position.
4. Reject immediately if the running balance becomes negative.
5. Validate the final balance when the proposed entry is the newest entry.

This rule prevents backdated issues or reversals from invalidating later historical stock.

### 13.3 Override

If `mayOverrideNegativeStock` is `true`, negative-stock replay is bypassed.

The service never decides who receives this power. The application boundary obtains the boolean from:

```text
inventory.override-negative
```

The default permission seed grants this capability to Administrator and Warehouse Manager. Runtime permission assignments remain database configurable.

---

## 14. Concurrency and Transaction Safety

### 14.1 Row locks

Write paths use `SELECT ... FOR UPDATE` through Eloquent `lockForUpdate()` for relevant rows:

- Product;
- Warehouse;
- Supplier where applicable;
- InventoryStock;
- original InventoryTransaction during reversal.

If a stock projection row does not exist, the service creates it while holding the Product lock, then reloads it under a stock-row lock.

### 14.2 Projection consistency

Ledger insertion and projection mutation occur inside the same database transaction. Either both commit or neither commits.

### 14.3 Retry policy

Write transactions use up to three attempts to recover from database deadlocks.

### 14.4 Lock-order note

The current paths use deterministic warehouse ordering in transfers, while the Product lock serializes same-product writes conservatively. Future decomposition of this service must define one global lock order before reducing or removing the Product lock.

---

## 15. Authorization Boundary

Authorization is intentionally outside the domain service.

| Operation | Permission |
|---|---|
| View inventory | `inventory.view` |
| Initial stock / goods receipt through inventory form | `inventory.stock-in` |
| Goods issue | `inventory.stock-out` |
| Transfer | `inventory.transfer` |
| Adjustment | `inventory.adjustment` |
| Stock opname | `inventory.opname` |
| Reverse | `inventory.reverse` |
| Bypass negative-stock rule | `inventory.override-negative` |
| PO goods receipt workflow | `purchasing.receipt` |

Controllers and route middleware authorize the operation. The service then enforces domain invariants regardless of role.

This separation makes the service reusable from HTTP controllers, seeders, commands, jobs, or tests without coupling it to the current role names.

---

## 16. Integration Contracts

### 16.1 Purchase-order goods receipt

`GoodsReceiptController`:

1. authorizes `purchasing.receipt`;
2. locks the selected Purchase Order;
3. verifies receipt quantity does not exceed remaining quantity;
4. calls `create()` with `GOODS_RECEIPT`;
5. uses the PO supplier, product, unit, and order number;
6. updates `received_quantity`; and
7. changes PO status to `PARTIALLY_RECEIVED` or `RECEIVED`.

The outer database transaction makes PO progress and inventory posting atomic.

### 16.2 Stock opname

`StockOpnameController`:

1. authorizes `inventory.opname`;
2. reads current projected stock for product and warehouse;
3. generates an `OPN-<ULID>` evidence number;
4. calls `create()` with `STOCK_ADJUSTMENT` only when a variance exists; and
5. stores system quantity, physical quantity, difference, notes, actor, and linked transaction.

A matching physical count is still stored as audit evidence but produces no ledger entry.

### 16.3 Seed data

Inventory seed data must call the service instead of inserting ledger or stock rows directly. This preserves the same production invariants during local setup.

---

## 17. Exception Contract

### 17.1 `InvalidInventoryTransaction`

Extends PHP `DomainException`.

Used for:

- invalid transaction type;
- direct reversal or transfer creation;
- inactive Product, Supplier, or Warehouse;
- invalid IDs;
- unit mismatch;
- invalid quantity precision or sign;
- missing adjustment evidence;
- matching adjustment quantity;
- invalid or future date;
- same transfer source and destination;
- missing transfer reason;
- reversal of a reversal; and
- duplicate reversal.

### 17.2 `InsufficientInventoryStock`

Extends `InvalidInventoryTransaction`.

Used when current or historical inventory would become negative without an authorized override.

### 17.3 Infrastructure exceptions

Missing Eloquent records may raise `ModelNotFoundException`. Database failures propagate as Laravel database exceptions after transaction retries are exhausted.

HTTP controllers convert domain exceptions into user-facing validation errors. They do not suppress infrastructure errors.

---

## 18. Audit Guarantees

Every ledger entry records:

- unique transaction number;
- effective transaction date;
- Product;
- Warehouse;
- optional Supplier;
- transaction type;
- derived movement direction;
- absolute quantity and unit;
- optional reference type and number;
- notes;
- actor through `created_by`;
- timestamps; and
- reversal linkage where applicable.

Transfers add:

- source and destination warehouse;
- shared transfer number;
- required reason;
- status `COMPLETED`; and
- creator.

Stock opname adds:

- system quantity;
- physical quantity;
- variance;
- evidence notes;
- linked adjustment when required; and
- creator.

---

## 19. Performance and Indexing

The schema indexes:

- transaction date;
- transaction type;
- movement direction;
- Product;
- Warehouse foreign key;
- Supplier;
- creator;
- reference type;
- unique transaction number;
- unique reversal target; and
- unique Product/Warehouse stock projection.

Historical negative-stock validation currently replays all ledger entries for one product and warehouse. This is correct and intentionally conservative. For very large ledgers, introduce tested balance checkpoints or snapshots without replacing the immutable ledger as source of truth.

Pagination uses eager loading to avoid N+1 queries in the transaction list.

---

## 20. Reconciliation and Recovery

The projection must always equal:

```sql
SUM(
    CASE
        WHEN movement_direction = 'IN' THEN quantity
        ELSE -quantity
    END
)
GROUP BY product_id, warehouse_id
```

Recommended recovery procedure:

1. Put the application into maintenance mode.
2. Back up the database.
3. Aggregate the immutable ledger per Product and Warehouse.
4. Compare it with `inventory_stocks`.
5. Repair only the projection rows inside a transaction.
6. Record the reconciliation operator, timestamp, and result.
7. Run inventory tests and remove maintenance mode.

No production reconciliation Artisan command exists yet. Until implemented and tested, recovery must be performed through a reviewed maintenance procedure.

---

## 21. Security Requirements

- Never accept `movement_direction`, `created_by`, transaction number, or reversal linkage from untrusted input.
- Never accept the negative-stock override directly from request data.
- Resolve override permission through Laravel Gate.
- Validate foreign IDs at the HTTP boundary and re-check domain status under lock.
- Do not expose stack traces or database exceptions in production.
- Keep `APP_DEBUG=false` in production.
- Do not log credentials or confidential supplier/purchase details.
- Apply rate limiting and session security at the application boundary.

---

## 22. Test and Acceptance Matrix

The implemented feature suite verifies:

| Scenario | Expected result |
|---|---|
| Goods receipt | Inbound ledger row and projection increase commit together. |
| Excess issue | `InsufficientInventoryStock` is thrown. |
| Backdated negative issue | Historical replay rejects the entry. |
| Physical adjustment below system stock | Outbound difference is derived and projection reaches physical quantity. |
| Reversal | Opposite linked entry is created; original remains unchanged. |
| Unit mismatch | `InvalidInventoryTransaction` is thrown. |
| Warehouse transfer | Paired OUT/IN rows are created and both projections are updated. |
| Manager access | Manager receives required inventory abilities from database-backed permissions. |

Minimum release checks:

```powershell
php artisan test
php artisan view:cache
npm.cmd run build
composer validate --strict --no-check-publish
composer audit --locked --no-interaction
```

Any new transaction type or write path must add tests for:

- direction derivation;
- quantity precision;
- authorization boundary;
- projection consistency;
- current negative balance;
- backdated historical balance;
- rollback on failure; and
- concurrency behavior where relevant.

---

## 23. Known Limitations

1. Inventory transactions post immediately; draft and approval documents are not implemented for the generic inventory form.
2. Immutability is enforced by application design rather than database triggers.
3. Projection reconciliation is documented but not automated by an Artisan command.
4. Historical replay cost grows with ledger size.
5. Product locking serializes concurrent writes for the same Product even across different warehouses.
6. No reservation, allocation, lot, serial, expiry, valuation, or landed-cost model exists.
7. Inventory movements do not automatically create accounting journals.
8. Returns are represented through available movement types and references; dedicated return document types are not implemented.
9. The service accepts an array DTO for compatibility with validated requests; typed command objects may replace it in a future major version.
10. No domain events or outbox messages are emitted yet.

---

## 24. Extension Rules

A new inventory movement type must:

1. be added to `InventoryTransactionType`;
2. define whether direction is fixed, derived, or orchestrated;
3. define Supplier and evidence requirements;
4. remain impossible to create through an unintended public method;
5. use the same fixed-point quantity rules;
6. pass negative-stock validation for outbound effects;
7. update ledger and projection atomically;
8. define reversal behavior;
9. receive a dedicated permission when its risk differs from existing operations;
10. include migration and backwards-compatibility analysis; and
11. add feature tests and update this specification.

Do not add a direct stock-update API.

---

## 25. Architecture Decisions

### INV-SVC-ADR-001 - Immutable ledger

All posted stock changes are append-only ledger entries. Corrections are linked reversals.

### INV-SVC-ADR-002 - Materialized projection

`inventory_stocks` is retained for fast reads and row-level locking, but the ledger remains authoritative.

### INV-SVC-ADR-003 - Fixed-point domain arithmetic

Write-side quantity calculations use integer milliunits instead of binary floating point.

### INV-SVC-ADR-004 - Authorization outside domain service

Permissions are resolved at application boundaries. The domain service receives the actor and trusted capability flags.

### INV-SVC-ADR-005 - Per-warehouse balance

Stock and historical validation are scoped by Product and Warehouse.

### INV-SVC-ADR-006 - Atomic transfer

A transfer is one transaction containing a header, paired ledger entries, and two projection changes.

### INV-SVC-ADR-007 - Historical negative validation

Backdated outbound movements replay the complete relevant ledger to preserve historical integrity.

### INV-SVC-ADR-008 - Immediate posting

The service represents the posting boundary. Any future draft/approval workflow must live before this service.

---

## 26. Revision History

| Version | Date | Status | Description |
|---|---|---|---|
| 1.0 | 22 July 2026 | Draft | Placeholder created; content was not completed. |
| 2.0 | 24 July 2026 | As Built | Completed from the Laravel 13 implementation, including projection, reversal, multi-warehouse transfer, opname, PO receipt, permissions, locking, and tests. |

---

## 27. Approval

| Role | Name | Status |
|---|---|---|
| Project Owner | As'ad Alisabeni | Pending review |
| Technical Architect | - | Pending |
| Lead Developer | - | Pending |
| Quality Assurance | - | Pending |

This specification must be updated whenever a change affects inventory invariants, public service contracts, transaction boundaries, persistence, permissions, or recovery behavior.

---

Inventory Intelligence Platform is available under the GNU AGPL-3.0-only community license or a separate commercial license. See the repository `LICENSE` and `COMMERCIAL-LICENSE.md`.
