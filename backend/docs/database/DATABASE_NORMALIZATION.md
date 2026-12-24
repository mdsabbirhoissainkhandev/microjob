# MicroJob — Database Normalization Review

> Review of the existing and recommended schema against 1NF, 2NF, 3NF. Read-only analysis; no schema changes applied.

## 1. Verdict

The Laravel-managed schema is **largely normalized (3NF)** for its core entities. Identified issues are limited to a few JSON columns, free-text fields, derived aggregates stored as columns, and duplicated legacy structures. None are severe enough to block operation, but the following should be addressed as the product grows.

## 2. Normal Form Assessment

### 2.1 First Normal Form (1NF)

| Check | Result | Evidence |
|---|---|---|
| Atomic columns | Mostly yes | All scalar columns are single-valued |
| No repeating groups | Yes | 14 assignment days are rows, not columns |
| No multi-valued columns | **Partial** | `users.skills` JSON array; `withdrawals.account_details` JSON object; `payments.raw_payload`, `webhook_events.payload`, `audit_logs.metadata` JSON |
| Primary keys | Yes | Every table has PK |

**Findings**
- `users.skills` stores a list (`["Android","iOS"]`) in a JSON column → violates strict 1NF for relational querying/filtering. Currently no skill-based search endpoint, so acceptable short-term; normalize via `skills` + `user_skills` (legacy tables exist, empty) if skill filtering is added.
- `withdrawals.account_details` is a structured object (account_number, account_name, bank_name, branch_name) stored as JSON → acceptable for method-specific payloads, but prevents per-field indexing/validation at DB level. Legacy `payout_methods` table exists.
- `payments.raw_payload`, `webhook_events.payload`, `audit_logs.metadata` are audit payloads → JSON is appropriate (flexible, non-relational data).

### 2.2 Second Normal Form (2NF)

| Check | Result |
|---|---|
| No partial dependency on composite PK | **Yes** |
| Composite PKs | `conversation_participants(conversation_id,user_id)`, `user_skills(user_id,skill_id)`, `saved_jobs(user_id,job_id)`, `job_skills(job_id,skill_id)` (legacy) — all non-key attributes depend on the full key |
| Junction tables | Legacy tables are proper junctions; Laravel tables use surrogate `id` + unique composite |

**Finding**
- `applications`, `assignments`, `reviews` use surrogate `id` with UNIQUE composite — no 2NF violation.
- No partial-dependency issues found.

### 2.3 Third Normal Form (3NF)

| Check | Result | Evidence |
|---|---|---|
| No transitive dependency | **Mostly yes** | |
| Derived values stored | **Partial** | `projects.budget = reward_per_tester * max_testers`; `wallets.available_balance`/`pending_balance` are running totals derivable from `ledger_entries`; `rewards.net_amount = amount - platform_fee`; `assignments.end_date = start_date + 14 days` |
| Duplicated attributes | **Partial** | `rewards.amount` duplicates `projects.reward_per_tester` at completion time; `reviews.reviewee_id` derives from `assignments.tester_id`; `bug_reports.tester_id` derives from assignment; `assignment_days.reviewed_by` mirrors reviewer |
| Foreign-key redundancy | Acceptable | Denormalized actor IDs (`tester_id`, `opened_by`, `reviewed_by`) are intentional for query performance/audit and kept consistent by app code |

**Findings**
1. `projects.budget` — derived from `reward_per_tester × max_testers`. Stored for payment/escrow convenience. **Acceptable denormalization** if kept in sync (controller recomputes on create/update — verified). Risk: direct DB edits can desync. Recommendation: keep, add app invariant; optionally a generated column or CHECK.
2. `wallets.available_balance` / `pending_balance` — running balances derivable from `ledger_entries`. **Intentional and correct** for a ledger-backed wallet: balances are a materialized snapshot updated transactionally with `lockForUpdate`; ledger entries record `balance_after`. Keep; ensure every mutation goes through `LedgerService`.
3. `rewards.net_amount` — derived from `amount - platform_fee`. Stored at release. **Acceptable** for audit snapshot; ensure set in same transaction (currently done in `RewardController@release`).
4. `rewards.amount` copied from `projects.reward_per_tester` — **acceptable snapshot** (project reward could change later). Keep.
5. `reviews.reviewee_id`, `bug_reports.tester_id` — denormalized but bounded; could be derived via joins. **Acceptable**; useful for `idx(tester_id,created_at)` and `idx(reviewee_id,created_at)` queries. Ensure app sets from assignment (verified: ReviewController uses `$assignment->tester_id`; storeBug uses `$request->user()->id` which equals tester due to policy).
6. `assignments.end_date` — set `start_date + 14 days` in `AssignmentController@start`. Acceptable; scheduler uses it.
7. `projects.duration_days` — fixed at 14; **redundant constant** but harmless.

## 3. Duplicate / Competing Structures

| Concept | Laravel structure | Legacy structure | Recommendation |
|---|---|---|---|
| Skills | `users.skills` JSON | `skills`, `user_skills` | Choose one; if skill filtering needed, adopt normalized tables and migrate JSON |
| Categories | `projects.category` VARCHAR | `categories` | Adopt `categories` if category management needed |
| Profiles | `worker_profiles`/`employer_profiles` | `profiles` (single) | Keep Laravel split profiles; drop legacy `profiles` |
| Wallets | `wallets` (integer poisha) | `legacy_wallets` (decimal) | Keep Laravel `wallets`; archive legacy |
| Ledger | `ledger_entries` (morph) | `ledger_transactions` (decimal) | Keep `ledger_entries`; archive legacy |
| Disputes | `disputes` (project/assignment) | `legacy_disputes` + `dispute_messages` | Keep Laravel `disputes`; optionally adopt `dispute_messages` for threaded disputes |
| Reviews | `reviews` (assignment) | `legacy_reviews` (contract) | Keep Laravel |
| Withdrawals | `withdrawals` (JSON details) | `legacy_withdrawals` + `payout_methods` | Keep Laravel; optionally adopt `payout_methods` |
| Jobs/Projects | `projects` | `legacy_jobs` + `proposals` + `contracts` + `milestones` + `escrow_holds` | Keep `projects`; archive legacy freelancing model |
| Notifications | Laravel `notifications` | `legacy_notifications` | Keep Laravel |
| Audit | `audit_logs` (actor/target) | `legacy_audit_logs` (user/subject) | Keep Laravel |
| Attachments | file path columns | `attachments` (polymorphic) | Optional adopt `attachments` for multi-file support |
| Conversations | none | `conversations`, `messages`, `conversation_participants` | Not implemented; keep legacy tables until messaging is built or archive |

## 4. JSON Usage Audit

| Column | JSON? | Appropriate? | Note |
|---|---|---|---|
| `users.skills` | Yes (array) | **Borderline** | Relational list; normalize if filtered/joined |
| `withdrawals.account_details` | Yes (object) | Acceptable | Method-specific fields; validated in request |
| `payments.raw_payload` | Yes | **Appropriate** | External gateway audit payload |
| `webhook_events.payload` | Yes | **Appropriate** | External webhook body |
| `audit_logs.metadata` | Yes | **Appropriate** | Flexible audit context |
| `projects.category` | No (VARCHAR) | Acceptable short-term | Normalize to `categories` if managed |
| `assignments`/`projects` statuses | No (VARCHAR) | Acceptable | App enums; DB CHECK recommended |

## 5. Update / Delete Anomaly Risks

| Risk | Scenario | Mitigation |
|---|---|---|
| Budget desync | `projects.reward_per_tester`/`max_testers` changed outside controller | Recompute in controller (done); optional DB trigger/CHECK or generated column |
| Balance drift | Wallet mutated outside `LedgerService` | Enforce service-only mutation; add CHECKs `>= 0`; optional reconciliation query |
| Commission inconsistency | `rewards.platform_fee`/`net_amount` edited independently | Set atomically in release transaction (done) |
| Review reviewee mismatch | Wrong `reviewee_id` written | Set from assignment tester (done); add FK already |
| Cascade delete financial loss | Deleting user/project cascades ledger/assignments | Use soft delete / status; restrict destructive operations |
| Orphaned `rewards.amount` | Project reward changes after completion | Snapshot semantics intentional; document |
| `freeze_reward` flag vs `rewards.status` | Dispute freeze sets undefined `frozen` status | Fix enum or rely on dispute query only |

## 6. Recommendations Summary

| Priority | Recommendation |
|---|---|
| HIGH | Fix enum constants (not strictly normalization, but prevents invalid status writes) |
| HIGH | Add DB CHECK constraints for money non-negativity and rating range |
| MEDIUM | Decide skills strategy (JSON vs normalized); migrate if filtering needed |
| MEDIUM | Normalize project categories if category management is planned |
| MEDIUM | Separate withdrawal holds from escrow in `wallets` (single `pending_balance` currently conflates two liabilities) |
| LOW | Consider soft deletes to protect financial history from cascade deletes |
| LOW | Adopt `attachments`/`dispute_messages` if multi-file/threaded features are planned |
| INFO | JSON columns for external payloads and audit metadata are appropriate; keep |
