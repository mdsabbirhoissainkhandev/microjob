# MicroJob — Database Migration Plan

> Ordered, reversible migration roadmap to resolve findings from the audit. **No migrations created or executed in this task.** Approval required before implementation.

## 1. Guiding Rules

- Never `migrate:fresh`, `db:wipe`, or drop the `microjob` database.
- Never delete existing records; back up before each schema change.
- Preserve existing users (2 live users, 1 project, 1 payment, wallets, profiles).
- Each migration must be idempotent (guard with `Schema::hasColumn` / `hasTable` / `getIndexListing`) and have a safe `down()`.
- Fix application-level enum/validation issues before or alongside DB changes that depend on them.
- Prefer additive migrations (new columns/indexes/constraints) over destructive changes.
- Use `archive_*` rename instead of drop for legacy cleanup.

## 2. Pre-Migration Checklist

1. Full backup: `mysqldump --single-transaction microjob > storage/app/private/backups/microjob_pre_<date>.sql`.
2. Snapshot current schema (`php artisan migrate:status`, `information_schema` export).
3. Run test suite baseline: `php artisan test` → currently **43/45 pass** (2 known failures: `AdminModerationTest::test_admin_can_resolve_dispute`, `AssignmentWorkflowTest::test_completion_requires_all_14_days_approved`).
4. Confirm `.env` MySQL config; never print secrets.
5. Verify live data counts: users 2, projects 1, payments 1, wallets 2, employer_profiles 1, worker_profiles 1.

## 3. Migration Roadmap (ordered)

### Phase 1 — Code-first fixes (no DB schema change)

| Step | Change | Files | Reason |
|---|---|---|---|
| 1.1 | Add enum cases: `ProjectStatus::Rejected`, `AssignmentStatus::{CompletionRequested, Completed, Expired}`, `RewardStatus::Frozen`, `AssignmentDayStatus::ResubmitRequested` (or change UI to `rejected`), align `BugStatus`/UI (`reported` vs `open`) | `app/Enums/*.php` | Fix 6 undefined constants; unblock 2 failing tests |
| 1.2 | Fix `Admin\DisputeController` `DisputeResolution::RELEASE` → `ReleaseToTester`; align `AdminModerationTest` resolution value (`refund_to_owner`) | `Admin/DisputeController.php:59`, test | Fix 500 and test |
| 1.3 | Fix `ReviewController` `AssignmentStatus::COMPLETED` usage | `ReviewController.php:29` | Fix 500 |
| 1.4 | Tighten profile URL validation to 255 **or** plan widening (see Phase 2) | `UpdateProfileRequest.php:29-38` | Prevent truncation |
| 1.5 | Replace `unique:reviews,assignment_id` with per-reviewer unique | `StoreReviewRequest.php:17` | Allow owner+tester reviews |
| 1.6 | Add missing endpoints or remove frontend calls: `DELETE /projects/{id}` (or cancel), `rejectAssignment`, `submitReview` UI | routes/controllers/views/js | Frontend contract |
| 1.7 | Add account_type middleware/checks to project create/apply/fund | `routes/api.php` or controllers | Authorization |
| 1.8 | Harden webhook: signature verification, remove sandbox auto-accept in production | `SSLCommerzPaymentGateway.php`, `PaymentService.php` | Critical security |
| 1.9 | Implement dispute resolution ledger postings; commission ledger entry | `Admin/DisputeController.php`, `Admin/RewardController.php`, `LedgerService` | Financial integrity |
| 1.10 | Fix scheduler: scope refund to project escrow; register schedule | `MarketplaceDailyScheduler.php`, `routes/console.php` | Financial bug |
| 1.11 | Public `PublicUserResource` for project listings | `ProjectResource`, `UserResource`, `ProjectController@index` | PII exposure |
| 1.12 | Seed `account_type` in `DatabaseSeeder` | `DatabaseSeeder.php` | Admin/owner/testers currently default worker |

### Phase 2 — Additive schema migration(s)

New migration: `add_audit_integrity_and_index_improvements` (or split logically).

**2A. Widen URL/photo columns (optional; choose vs tightening validation)**

| Table | Column | From | To |
|---|---|---|---|
| users | avatar | varchar(255) | varchar(2048) |
| worker_profiles | profile_photo | varchar(255) | varchar(2048) |
| worker_profiles | portfolio_url | varchar(255) | varchar(2048) |
| employer_profiles | company_website | varchar(255) | varchar(2048) |
| employer_profiles | company_logo | varchar(255) | varchar(2048) |

Down: truncate/restore 255 only if no row exceeds 255 (guard and throw otherwise). **Alternative**: tighten validation to 255 (no migration). Recommend tightening validation unless long URLs are required.

**2B. CHECK constraints (MariaDB-compatible)**

| Table | Constraint |
|---|---|
| wallets | `CHECK (available_balance >= 0 AND pending_balance >= 0)` |
| ledger_entries | `CHECK (amount >= 0)`; optional `CHECK (direction IN ('credit','debit'))` |
| reviews | `CHECK (rating BETWEEN 1 AND 5)` |
| rewards | `CHECK (amount >= 0 AND (platform_fee IS NULL OR platform_fee >= 0) AND (net_amount IS NULL OR net_amount >= 0))` |
| assignment_days | `CHECK (day_number BETWEEN 1 AND 14)` |
| projects | `CHECK (reward_per_tester >= 0 AND budget >= 0 AND max_testers >= 1)` |
| payments | `CHECK (amount >= 0)` |
| withdrawals | `CHECK (amount > 0)` |

Implementation: guard existing data first (throw if violations); `DB::statement('ALTER TABLE ... ADD CONSTRAINT ... CHECK (...)')` for mysql/mariadb and pgsql. Down drops constraints (MariaDB 10.4 supports `ALTER TABLE ... DROP CONSTRAINT` for CHECKs added by name; verify).

**2C. Indexes (additive, non-destructive)**

| Table | Index |
|---|---|
| assignments | `(status, end_date)` |
| assignment_days | `(assignment_id, status)` |
| disputes | `(project_id, freeze_reward, status)`, `(assignment_id, freeze_reward, status)` |
| ledger_entries | `(wallet_id, created_at)` |
| projects | `(owner_id, status)` |
| applications | `(tester_id, created_at)` |
| assignments | `(tester_id, created_at)` |
| withdrawals | `(user_id, created_at)` |
| rewards | `(status, created_at)` |
| users | `(role)` |
| audit_logs | `(created_at)` |
| notifications | `(notifiable_type, notifiable_id, read_at)` (optional) |
| projects | FULLTEXT(title, description) (optional; mysql/mariadb only) |

Guard each with `Schema::hasIndex` / `getIndexListing`. Down drops only added indexes.

**2D. Optional `wallets.withdrawal_hold_balance`**

- Add `bigint unsigned default 0` after `pending_balance` with CHECK >= 0.
- Backfill from open withdrawal holds if any exist (currently 0 rows in withdrawals).
- Refactor `WithdrawalController`/`Admin\WithdrawalController`/`LedgerService` to use the new bucket; `pending_balance` becomes escrow-only.
- This is a **code + data** change; defer until approved and after ledger refactor design.

**2E. Audit columns (optional)**

- `audit_logs.ip_address varchar(45) nullable`, `audit_logs.user_agent varchar(255) nullable`.
- Make `target_id` nullable if non-user audit targets are needed.

**2F. Migration rollback bug fix**

- Fix `2026_12_24_071800_add_marketplace_data_integrity_constraints.php::down()`: it drops `wallets_user_id_unique`, which the `user_id` FK needs (MariaDB error 1553). Change `down()` to keep the unique index (since the FK depends on it) or recreate FK after dropping. No schema change required for `up()`.

### Phase 3 — Legacy cleanup (only after approval + backup)

**Preferred reversible approach**: guarded migration renaming legacy tables to `archive_<table>` (data retained, out of app namespace), with `down()` renaming back. Later, after a confirmation window, a separate migration drops `archive_*` tables after verifying 0 rows.

Order (children before parents; drop FKs or use rename which auto-updates FK references on MariaDB):

1. Verify each table has 0 rows (`DB::table($t)->count() === 0`) else abort.
2. Rename `dispute_messages`, `messages`, `conversation_participants`, `conversations`, `milestone_submissions`, `escrow_holds`, `milestones`, `contracts`, `legacy_disputes`, `legacy_reviews`, `legacy_payments`, `legacy_withdrawals`, `ledger_transactions`, `proposals`, `job_questions`, `job_skills`, `saved_jobs`, `legacy_jobs`, `legacy_wallets`, `legacy_notifications`, `legacy_audit_logs`, `profiles`, `attachments`, `categories`, `payout_methods`, `portfolio_items`, `reports`, `skills`, `user_skills`, `verifications`.
3. Keep optional tables (`categories`, `skills`, `user_skills`, `attachments`, `payout_methods`, `portfolio_items`, `verifications`, `reports`, `saved_jobs`, `conversations`, `conversation_participants`, `messages`, `dispute_messages`) in place if adoption is planned.

**Legacy user columns**: keep `deleted_at` for future SoftDeletes; optionally drop `phone`, `suspended_at`, `last_login_at` only after confirming no external usage (low priority; harmless nullable columns).

**Note on existing reconciliation migration**: `0000_01_01_000000_reconcile_legacy_microjob_schema.php` is already applied. Do not modify it retroactively; future cleanup must be a new migration.

### Phase 4 — Optional future schema (not required now)

- `project_status_history`, `dispute_evidence`, `dispute_events`, `notification_preferences` if features are built.
- Adopt `categories`/`skills`/`user_skills` normalized tables and migrate JSON if filtering is required.
- SoftDeletes on `users`/`projects` (uses existing `deleted_at`).

## 4. Migration Safety Patterns

```php
// Guarded column/index additions
$columns = Schema::getColumnListing('users');
if (! in_array('x', $columns, true)) {
    Schema::table('users', fn (Blueprint $t) => $t->string('x')->nullable());
}
$indexes = Schema::getIndexListing('projects');
if (! in_array('projects_owner_id_status_index', $indexes, true)) {
    Schema::table('projects', fn (Blueprint $t) => $t->index(['owner_id','status']));
}
// Guarded data validation before CHECK
if (DB::table('reviews')->where('rating','<',1)->orWhere('rating','>',5)->exists()) {
    throw new RuntimeException('Fix invalid ratings before adding constraint.');
}
```

## 5. Verification After Each Phase

| Command | Expected |
|---|---|
| `php artisan optimize:clear` | caches cleared |
| `php artisan migrate:status` | new migrations Ran |
| `php artisan migrate --pretend` | SQL review (no changes) |
| `php artisan migrate` | success, no data loss |
| `php artisan test` | 45/45 pass after Phase 1 fixes |
| Row-count diff | users 2, projects 1, payments 1, wallets 2 preserved |
| `SHOW CREATE TABLE` / `information_schema` | constraints/indexes present |

## 6. Risk Register

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Data truncation when widening/narrowing | Low | Medium | Guard existing max length; prefer widening |
| CHECK fails on existing data | Low (tables empty except users/projects/payments) | Medium | Pre-validate and abort with clear message |
| Legacy table FK conflicts on rename/drop | Medium | Medium | Rename in dependency order; MariaDB updates FKs on rename; verify |
| Rollback failure (`071800` down) | High (already observed) | Low | Fix down() as separate task |
| Enum change affects stored values | Low | Low | New values only; existing rows use valid values |
| Scheduler/ledger refactor regressions | Medium | High | Add tests; run in scratch DB first |
| Webhook hardening breaks sandbox testing | Medium | Low | Keep explicit test mode gated by env, not permissive default |

## 7. Ordering Summary

1. **Phase 1** app fixes (enums, controllers, validation, authorization, webhook, ledger) → gets 45/45 tests green.
2. **Phase 2** additive schema migration (checks, indexes, optional column widths/audit columns) → dry-run on scratch copy → apply.
3. **Phase 3** legacy archive (guarded renames) → optional later drop.
4. **Phase 4** future modules (only with product decision).

**Awaiting explicit approval before creating any migration or modifying the database.**
