# Inventory Intelligence Platform

A Laravel 13 operations platform with an immutable, warehouse-aware inventory ledger and integrated Purchasing, CRM, Accounting, HR, and role-based access control.

Copyright © 2026 As'ad Alisabeni.

## Included modules

- **Inventory:** stock in, stock out, transfers, adjustments, stock opname, products, warehouses, and reversals.
- **Purchasing:** purchase requests, purchase orders, goods receipts, and suppliers.
- **CRM:** customers, leads, and follow ups.
- **Accounting:** balanced journals, cash flow, general ledger, and trial balance.
- **HR:** employees, attendance, payroll, and leave.
- **User Management:** Admin, Warehouse Manager, Warehouse Staff, Viewer, and database-backed role permissions.

Role permissions can be changed from **User Management → Permissions**. Both Administrator and Warehouse Manager receive every permission by default; the permission matrix can be changed without editing source code.

## Architecture documentation

- [Inventory Service Design Specification](docs/architecture/Inventory_Service_Design_Specification.md) — as-built contracts, invariants, concurrency controls, integration flows, recovery procedures, and extension rules for the inventory domain service.

## Local setup (Laragon)

Requirements: PHP 8.3+, MySQL, Composer, Node.js, and npm.

1. Create a MySQL database named `inventory_intelegence`.
2. Copy `.env.example` to `.env`, then configure database and `INITIAL_ADMIN_*` values.
3. Install dependencies and initialize the application:

```powershell
composer install
npm.cmd install
php artisan key:generate
php artisan migrate --seed
npm.cmd run build
php artisan serve
```

Open `http://127.0.0.1:8000/login` and sign in with the initial administrator credentials configured in `.env`.

For an existing installation, preserve data with:

```powershell
php artisan migrate --force
php artisan db:seed --class=PermissionSeeder --force
php artisan db:seed --class=AccountSeeder --force
npm.cmd run build
```

## Domain and audit rules

- Inventory ledger rows are immutable; corrections create linked reversals.
- Transfers post paired outbound/inbound entries atomically.
- Current stock is materialized per product and warehouse in the same transaction as the ledger write.
- Historical and current negative stock are rejected unless the actor has the explicit override permission.
- Goods receipts cannot exceed the remaining purchase-order quantity.
- Stock opname stores system quantity, physical quantity, variance, evidence, and its linked adjustment.
- Journal entries are posted only when total debit equals total credit.
- Public business references use ULID-based numbers.

## Verification

```powershell
php artisan test
php artisan route:list --except-vendor
php artisan view:cache
npm.cmd run build
```

The automated suite covers authentication, permissions, inventory invariants, warehouse transfers, accounting balance enforcement, and smoke tests for every requested module.

## Licensing

Inventory Intelligence Platform uses a dual-license model:

- **Community use:** [GNU AGPL-3.0-only](LICENSE). Modified versions made available over a network must offer their corresponding source as required by the AGPL.
- **Proprietary/OEM use:** a separate paid commercial agreement is available for organizations that cannot or do not want to comply with the AGPL. See [COMMERCIAL-LICENSE.md](COMMERCIAL-LICENSE.md).

Contributions require acceptance of the [Contributor License Agreement](CLA.md); see [CONTRIBUTING.md](CONTRIBUTING.md). Project names and logos are governed by [TRADEMARKS.md](TRADEMARKS.md).

The software is provided without warranty under the applicable license.
