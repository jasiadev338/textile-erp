# Textile ERP — Stage 1 (Foundation) + Stage 2 (Supply chain & Inventory)

Laravel 12 · Bootstrap 5 · MySQL 8 (SQLite for tests) · Node.js Socket.IO for live updates.

This is the first two stages of the blueprint as a complete Laravel 12 project: run `composer install` and you have the application.

## Install (standard `composer install`)

Requirements: PHP 8.2+ (8.3+ recommended) with `pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `fileinfo`; Composer 2; MySQL 8; Node 18+ (only for the optional real-time service).

```bash
composer install
cp .env.example .env
php artisan key:generate
# create the database, then set DB_* in .env:
#   CREATE DATABASE textile_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
php artisan migrate --seed
php artisan serve                          # http://localhost:8000
```

`composer setup` runs the copy-env, key, and migrate-and-seed steps in one go (after `composer install` and creating the database).
No Laravel scaffolding or `npm run build` is needed: Bootstrap and icons load from a CDN.

Optional live updates:

```bash
cd node-service && npm install
ERP_REALTIME_SECRET=<same value as in .env> npm start      # then set ERP_REALTIME_URL=http://localhost:3001 in .env
```

For production: set `APP_ENV=production`, `APP_DEBUG=false`, point the web server at `public/`, and run
`php artisan config:cache route:cache view:cache`. Demo users are not seeded in production, so create real ones in Administration → Users.

### Sign-in (seeded)

| Email | Role | Password |
|---|---|---|
| admin@erp.test | Super admin | `ChangeMe!2026` (or `ERP_ADMIN_PASSWORD`) |
| officer@erp.test | Purchase Officer | `Password!2026` |
| pmanager@erp.test | Purchase Manager | `Password!2026` |
| md@erp.test | Managing Director | `Password!2026` |
| store@erp.test | Store Manager | `Password!2026` |

Demo users and sample products/suppliers are seeded only outside `APP_ENV=production`.
**Change the admin password immediately.**

### Try the full chain

1. Sign in as **officer** → Purchase orders → New PO (e.g. 1000 kg × 600) → Submit.
2. Sign in as **pmanager** → Approvals → Approve. A PO ≥ 500,000 then waits for **md**; smaller ones are done.
3. Sign in as **store** → open the PO → Receive goods (enter some rejected qty; it never enters stock).
4. Stock balances / Stock ledger update; click a batch to see its trace page.
5. Inventory → Adjustments → count → submitted → **store** approves via Approvals → Post to stock.

## What's in it

| Blueprint area | Delivered |
|---|---|
| 1 System administration | Companies, factories, branches, departments, warehouses, users, roles, granular permissions (`module.action`), per-user grant/deny, factory restriction, login history, activity/audit trail, document numbering, period closing (inventory), units, currencies, tax rates |
| 2 Master data | Products (type, batch tracking, reorder level, barcode, std cost), categories, colors, sizes, specifications table, units |
| 3 Suppliers / customers | Supplier & customer masters (contacts and bank tables are in the schema) |
| 4 Procurement | Requisition → PO → approval → partial goods receipt (with rejects & over-receipt tolerance) |
| 5 Inventory | Immutable stock ledger, locked balances, weighted-average cost, batches, transfers, issues, counts/adjustments with approval, reversals, reconciliation check |
| 21 Approval engine | Data-driven steps, amount thresholds, role/user/delegation, reject/return with reason, segregation of duties |
| Batch genealogy | `batch_genealogy` table + `InventoryBatch::ancestry()` + trace screen (ready for Stage 3 to write into) |
| 24 / realtime | Laravel → Node `/events` → company-scoped Socket.IO rooms, HMAC-authenticated |

## Rules enforced in code (not just in the UI)

- Every stock change goes through `StockService`; nothing else writes `stock_movements` / `stock_balances`.
- Negative stock blocked unless the warehouse allows it; quarantined/rejected batches can't be issued.
- Closed inventory periods reject postings. Ledger rows can't be updated or deleted — only reversed.
- Over-receipt blocked beyond the PO's tolerance; the PO row is locked so concurrent receipts can't both pass.
- Nobody approves what they submitted (`ERP_ALLOW_SELF_APPROVAL=false`).
- "Approved", "received" and "posted" are separate statuses; adjustments must be approved *then* posted.
- Passwords and tokens are stripped from audit records.

## Tests

```bash
php artisan test            # PHPUnit: stock, purchase flow, approvals, access control, audit
cd node-service && npm test # socket auth
```
Laravel 12's default `phpunit.xml` uses in-memory SQLite — leave that as is.

## Extending to Stages 3–6

- New simple master → add an entry to `config/masters.php` + a model + a migration.
- New approvable document → use `HasDocumentStatus` + `ApprovableDocument`, register it in `config/erp.php` (`approvable`), add a `workflow_definitions` row.
- Production/dyeing/etc. must post material consumption and output through `StockService` and write parent/child rows to `batch_genealogy`.
- Accounting will subscribe to posted GRN / issue / sale events and write balanced journals (not in this stage).

## Known limits — please read

- **Not yet run against installed Laravel.** The environment this was written in had no package-install access, so
  `vendor/` was never built. `composer.json` validates, every PHP file passes `php -l`, namespaces match paths, every view and
  route name referenced exists, and the Node tests pass, but the PHPUnit suite and the Blade screens have not been executed.
  The Laravel skeleton files (config, bootstrap, `artisan`) were written by hand from the Laravel 11 skeleton, which Laravel 12 kept essentially unchanged.
  Expect to fix a small number of issues on first run; run `php artisan test` first, it is written to find them.
- Quantities/costs use PHP floats rounded to 6/4 decimals. For a high-volume plant, swap to `bcmath` in `StockService`.
- Adjustment/transfer batch pickers list only batches that currently hold stock.
- Stages 3–6 (production, spinning/weaving/dyeing/finishing, QC, sales/export, accounting, HR, maintenance, compliance) are **not built** yet.
  The purchasing-to-inventory chain they depend on is.
- No concurrent-load test; row locking relies on MySQL/InnoDB (`SELECT … FOR UPDATE`).
