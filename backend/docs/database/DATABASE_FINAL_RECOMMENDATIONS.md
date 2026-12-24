# MicroJob — Final Recommendations & Implementation Readiness Report

> Consolidated findings, classifications, priorities, and final deliverables. Read-only analysis; no code, migration, or database change applied. Awaiting explicit approval before implementation.

## 1. Executive Summary

- **110 routes** total: **65 API** (`/api/v1`), **40 web**, **5 framework**.
- **28 Laravel-managed/framework tables** + **30 legacy tables** (all legacy empty).
- Core marketplace, auth, applications, 14-day assignment workflow, wallet/ledger, withdrawals, and admin moderation are substantially implemented.
- **6 undefined enum constants** cause runtime 500s in project rejection, assignment completion/approval, dispute freeze/resolve, reviews, and the daily scheduler.
- **2 tests fail** (43/45) due to enum mismatches and a test/controller resolution value mismatch.
- **Critical security issue**: unauthenticated SSLCommerz webhook with sandbox validation bypass.
- **High issues**: missing account_type enforcement on API, missing DB CHECK constraints on MariaDB, dispute resolution lacks ledger movement, cascade deletes erase financial history, public project listing exposes owner PII.
- **Recommended database structure** keeps the existing Laravel schema, adds targeted constraints/indexes and fixes, and defers legacy table removal to a guarded archive plan.

## 2. Deliverable Counts

| Item | Count |
|---|---:|
| Total endpoints discovered | 110 (65 API + 40 web + 5 framework) |
| Application endpoints (excluding framework) | 105 |
| Total modules discovered | 30 |
| Existing tables (total) | 58 |
| Laravel-managed application tables | 20 |
| Framework tables | 8 |
| Legacy tables | 30 (8 `legacy_*` + 22 unconverted) |
| Existing tables classified EXISTING AND CORRECT | 14 (wallets* modified; see §4) |
| Existing tables needing modification | 12 |
| Missing and required tables | 0 strictly required; optional future tables 10+ |
| Tables recommended for removal (after archive) | 17 |
| Tables kept optional for future adoption | 13 |
| Undefined enum constants | 6 |
| Failing tests | 2 |
| Migration roadmap phases | 4 |

\* wallets counted as needing modification.

## 3. Complete Database Schema (recommended, summary)

See `DATABASE_RECOMMENDED_STRUCTURE.md` and `DATABASE_TABLE_DICTIONARY.md` for full column definitions. Summary:

- **Keep**: users, worker_profiles, employer_profiles, devices, wallets, ledger_entries, projects, applications, assignments, assignment_days, bug_reports, payments, withdrawals, rewards, disputes, reviews, audit_logs, notifications, webhook_events, personal_access_tokens, plus framework tables.
- **Modify**: enum values (app), CHECK constraints, indexes, URL column widths (or validation), optional wallet hold column, optional audit columns.
- **Remove (archive first)**: legacy_* (8) + 17 legacy tables.
- **Optional future**: project_status_history, dispute_evidence, dispute_events, notification_preferences, plus adoption of categories/skills/user_skills/attachments/payout_methods/portfolio_items/verifications/reports/saved_jobs/conversations/messages/dispute_messages.

## 4. Table Classification

| Table | Classification |
|---|---|
| users | EXISTING BUT NEEDS MODIFICATION |
| worker_profiles | EXISTING BUT NEEDS MODIFICATION |
| employer_profiles | EXISTING BUT NEEDS MODIFICATION |
| devices | EXISTING AND CORRECT |
| wallets | EXISTING BUT NEEDS MODIFICATION |
| ledger_entries | EXISTING BUT NEEDS MODIFICATION |
| projects | EXISTING BUT NEEDS MODIFICATION |
| applications | EXISTING AND CORRECT |
| assignments | EXISTING BUT NEEDS MODIFICATION |
| assignment_days | EXISTING BUT NEEDS MODIFICATION |
| bug_reports | EXISTING BUT NEEDS MODIFICATION |
| payments | EXISTING BUT NEEDS MODIFICATION (CHECK) |
| withdrawals | EXISTING BUT NEEDS MODIFICATION (CHECK) |
| rewards | EXISTING BUT NEEDS MODIFICATION |
| disputes | EXISTING BUT NEEDS MODIFICATION |
| reviews | EXISTING BUT NEEDS MODIFICATION |
| audit_logs | EXISTING BUT NEEDS MODIFICATION |
| notifications | EXISTING AND CORRECT |
| webhook_events | EXISTING AND CORRECT |
| personal_access_tokens | EXISTING AND CORRECT |
| password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, failed_jobs, migrations | EXISTING AND CORRECT (framework) |
| legacy_jobs, legacy_wallets, legacy_notifications, legacy_audit_logs, legacy_disputes, legacy_payments, legacy_reviews, legacy_withdrawals | LEGACY / UNUSED |
| contracts, escrow_holds, job_questions, job_skills, ledger_transactions, milestone_submissions, milestones, profiles, proposals | LEGACY / UNUSED (remove after archive) |
| categories, skills, user_skills, attachments, payout_methods, portfolio_items, verifications, reports, saved_jobs, conversations, conversation_participants, messages, dispute_messages | LEGACY / UNUSED (optional future adoption) |

## 5. Endpoint-to-Table Mapping (summary)

Full table in `ENDPOINT_DATABASE_MAPPING.md`. Highest-fan-in tables:

| Table | Endpoint count |
|---|---:|
| users | 24 |
| projects | 20 |
| assignments | 14 |
| wallets | 9 |
| applications | 8 |
| disputes | 7 |
| ledger_entries / payments / withdrawals / rewards | 4–5 each |
| assignment_days / devices / notifications / bug_reports / webhook_events | 4–5 each |

## 6. Complete ER Diagram

See `DATABASE_ER_DIAGRAM.md` for four Mermaid diagrams: Core Marketplace, Financial, Administrative, and Recommended Additions.

## 7. Foreign-Key Relationship Map

34 Laravel-managed FKs with ON UPDATE RESTRICT and ON DELETE CASCADE/SET NULL/RESTRICT as detailed in `DATABASE_RELATIONSHIPS.md` §1. Key rules:
- Financial: `wallets.user_id` UNIQUE CASCADE; `ledger_entries.wallet_id` CASCADE; `rewards.assignment_id` UNIQUE CASCADE; `disputes.project_id` CASCADE, `disputes.assignment_id` SET NULL.
- Identity: profiles/devices/wallet CASCADE; audit_logs actor/target RESTRICT; approver/reviewer/processor/resolver/releaser SET NULL.
- Legacy: 86 FKs across legacy tables (all empty).

## 8. Index Strategy (priority summary)

- **HIGH**: `assignments(status,end_date)`, `assignment_days(assignment_id,status)`, `disputes(project_id,freeze_reward,status)`, `disputes(assignment_id,freeze_reward,status)`.
- **MEDIUM**: `ledger_entries(wallet_id,created_at)`, `projects(owner_id,status)`, `applications(tester_id,created_at)`, `assignments(tester_id,created_at)`, `withdrawals(user_id,created_at)`, `rewards(status,created_at)`, `users(role)`.
- **LOW**: marketplace filter composites, FULLTEXT project search, `audit_logs(created_at)`, unread notifications composite, device uniqueness.
- Full detail in `DATABASE_INDEX_STRATEGY.md`.

## 9. Financial Architecture (summary)

- Integer poisha, append-only ledger, idempotency keys, transactions, row locks.
- Flows: deposit→escrow lock→reward release (10% fee)→tester credit; withdrawal hold→settle/refund.
- Gaps: dispute resolution no accounting; commission not ledgered; scheduler over-refund; pending_balance conflation; no DB CHECKs; webhook verification bypass.
- Full detail in `DATABASE_FINANCIAL_ARCHITECTURE.md`.

## 10. API/Database Inconsistencies (index)

| ID | Severity | Summary |
|---|---|---|
| AC-01 | CRITICAL | `ProjectStatus::REJECTED` undefined → 500 on project reject |
| AC-02 | CRITICAL | `DisputeResolution::RELEASE` undefined → 500 on resolve |
| AC-03 | CRITICAL | `AssignmentStatus::COMPLETED` undefined → 500 on review |
| AC-04 | CRITICAL | `AssignmentStatus::COMPLETION_REQUESTED` undefined → 500 on complete |
| AC-05 | HIGH | Policy references undefined completion constant → 403 approve/submitBug |
| AC-06 | CRITICAL | `RewardStatus::FROZEN` undefined → 500 on dispute freeze |
| AC-07 | HIGH | `AssignmentStatus::EXPIRED` undefined → scheduler crash |
| AC-08 | HIGH | Test posts `refund`; enum expects `refund_to_owner` |
| AC-09..13 | HIGH | URL/photo validated to 2048 but stored VARCHAR(255) |
| AC-19 | MEDIUM | `unique:reviews,assignment_id` blocks dual reviews |
| AC-21 | MEDIUM | Frontend `DELETE /projects/{id}` missing |
| AC-22 | MEDIUM | Frontend `rejectAssignment` missing |
| AC-24..25 | LOW | Freelancer/services placeholder pages without endpoints |
| AC-26 | MEDIUM | No notifications generated |
| AC-28..31 | HIGH | API lacks account_type enforcement |
| AC-32 | HIGH | Public project listing exposes owner email/wallet |
| AC-47 | LOW | N+1 unread notification counts |
| AC-50 | MEDIUM | Webhook error echoes payload |

Full list with file:line in `DATABASE_API_CONTRACT_AUDIT.md`.

## 11. Security Findings (index)

| ID | Severity | Finding |
|---|---|---|
| SEC-06 | CRITICAL | Unauthenticated webhook; sandbox validation bypass |
| SEC-03 | HIGH | No account_type enforcement on API project/apply/fund |
| SEC-07 | HIGH | Missing DB CHECK constraints on MariaDB |
| SEC-08 | HIGH | Dispute resolution lacks fund movement |
| SEC-13 | HIGH | Cascade deletes erase financial history |
| SEC-14 | HIGH | Public project listing exposes owner PII/wallet |
| SEC-01 | MEDIUM | Bearer token in localStorage, no expiry |
| SEC-04 | MEDIUM | Any disputant can freeze reward |
| SEC-05 | MEDIUM | Moderation no status precondition |
| SEC-09 | MEDIUM | Scheduler over-refunds pending balance |
| SEC-10 | MEDIUM | Dispute evidence any MIME on public disk |
| SEC-12 | MEDIUM | Incomplete audit logging |
| SEC-02 | LOW | No token expiry |
| SEC-11 | LOW | No throttle on business writes |
| SEC-15 | LOW | `deleted_at` unused |
| SEC-16 | INFO | `APP_DEBUG=true` local |

Full detail in `DATABASE_SECURITY_AUDIT.md`.

## 12. Migration Roadmap (summary)

| Phase | Scope | Outcome |
|---|---|---|
| 1 | Code fixes: enums, controllers, validation, authorization, webhook, ledger, scheduler, seeder, resources | 45/45 tests green; security/financial gaps closed |
| 2 | Additive schema migration: CHECK constraints, indexes, optional column widths/audit columns | DB integrity + performance |
| 3 | Legacy cleanup via guarded `archive_*` rename (reversible) | Clean schema, data retained |
| 4 | Optional future modules/tables | Only with product approval |

Full detail in `DATABASE_MIGRATION_PLAN.md`.

## 13. Implementation Readiness Report — Findings

Each finding: ID, severity, affected endpoint/file/table, current vs expected, root cause, solution, migration required, data-loss risk, testing requirement.

| ID | Sev | Endpoint | File | Table | Current | Expected | Root cause | Solution | Migration? | Data-loss risk | Test req |
|---|---|---|---|---|---|---|---|---|---|---|---|
| F-01 | CRITICAL | POST /admin/projects/{id}/approve (reject) | AdminController.php:94 | projects | 500 undefined constant | Sets status rejected | Missing enum case | Add `ProjectStatus::Rejected='rejected'`; guard status precondition | No | None | Feature test reject path |
| F-02 | CRITICAL | POST /admin/disputes/{id}/resolve | Admin/DisputeController.php:59 | disputes, rewards | 500 undefined constant | Resolves and posts accounting | Missing/incorrect enum reference | Use `ReleaseToTester`; implement ledger for outcomes | No (code) | None | Tests for release/refund/split |
| F-03 | CRITICAL | POST /reviews | ReviewController.php:29 | reviews, assignments | 500 undefined constant | Review created | Missing enum case | Add `AssignmentStatus::Completed` or use `Approved` | No | None | Review feature test |
| F-04 | CRITICAL | POST /assignments/{id}/complete | AssignmentController.php:163 | assignments, rewards | 500 undefined constant | status completion_requested; reward pending | Missing enum case | Add `CompletionRequested`; fix policy | No | None | Existing failing test passes |
| F-05 | CRITICAL | POST /disputes | DisputeController.php:63 | disputes, rewards | 500 undefined constant | Freeze reward | Missing `RewardStatus::Frozen` | Add enum case or rely on dispute flag | No | None | Dispute freeze test |
| F-06 | CRITICAL | Webhooks | PaymentController.php, SSLCommerzPaymentGateway.php:112 | payments, ledger_entries, projects | Unauthenticated; sandbox accepts any val_id | Verified signed webhook only | No signature verification; permissive sandbox | Verify hash/signature; gate test mode by env; rate-limit | No | None | Webhook auth tests |
| F-07 | HIGH | POST /projects, /apply, /fund | ProjectController@store, ApplicationController@apply, PaymentController@fund | projects, applications | Any account_type allowed | Employer creates/funds; Worker applies | No account_type enforcement | Add middleware/checks | No | None | Authorization tests |
| F-08 | HIGH | Multiple | migration 071800 | wallets, reviews, rewards, etc. | No DB CHECK on MariaDB | Non-negative/range checks | pgsql-only constraint code | Add MariaDB-compatible CHECKs | Yes | None (empty tables; validate first) | Migration + data guard tests |
| F-09 | HIGH | Admin resolve dispute | Admin/DisputeController | disputes, wallets, ledger_entries | No fund movement | Refund/release/split accounting | Unimplemented | Implement ledger postings + commission | No | None | Financial tests |
| F-10 | HIGH | User/Project delete (any path) | FKs | users, wallets, ledger_entries, projects | CASCADE deletes financial history | Preserve history | FK cascade design | SoftDeletes/status; restrict delete | Maybe | **Yes if deleted** | Deletion safety test |
| F-11 | HIGH | GET /projects (public) | ProjectController@index, UserResource | users, wallets | Owner email/wallet/role exposed | Public-safe fields only | Reuses full UserResource | Add PublicUserResource | No | None | Response contract test |
| F-12 | HIGH | Scheduler | MarketplaceDailyScheduler | wallets, ledger_entries, projects | Refunds entire pending; undefined EXPIRED | Scoped refund; scheduled | Unimplemented/buggy | Add `Expired`; scope escrow; register schedule | No | None | Scheduler unit test |
| F-13 | HIGH | Profile update | UpdateProfileRequest:29-38 | users, worker_profiles, employer_profiles | Validation allows 2048; DB 255 | Consistent | Mismatch | Tighten validation to 255 or widen columns | Optional | None (widening) / truncation if narrowing | Validation/DB test |
| F-14 | HIGH | Test/controller dispute resolution | AdminModerationTest:146 | disputes | 422 on 'refund' | Valid resolution | Test value mismatch | Align test to `refund_to_owner` | No | None | Test passes |
| F-15 | MEDIUM | Frontend project delete | api.js:79, projects/index.blade.php:77 | projects | DELETE missing → 404 | Endpoint exists or UI removed | Missing endpoint | Add delete/cancel route or remove button | No | None | Frontend/API test |
| F-16 | MEDIUM | Frontend assignment reject | assignments/show.blade.php:122 | assignments | JS method missing | Endpoint or remove UI | Missing feature | Implement reject or remove | No | None | — |
| F-17 | MEDIUM | Day review UI | assignments/show.blade.php:119 | assignment_days | sends resubmit_requested → 422 | Accepted status | Enum missing value | Add `ResubmitRequested` or change UI | No | None | Day review test |
| F-18 | MEDIUM | Bug review UI | assignments/show.blade.php:98 | bug_reports | checks 'reported' vs default 'open' | UI shows actions | Mismatch | Align UI to 'open' or add value | No | None | UI/contract test |
| F-19 | MEDIUM | POST /reviews | StoreReviewRequest:17 | reviews | unique assignment blocks dual | Per-reviewer unique | Over-broad rule | Replace with per-reviewer rule | No | None | Review test |
| F-20 | MEDIUM | Notifications | NotificationController | notifications | No producers | Notifications created on events | Unimplemented | Add notification dispatch | No | None | Notification tests |
| F-21 | MEDIUM | Reward release | Admin/RewardController | rewards, ledger_entries | Reward row not locked; fee not ledgered | Locked; commission entry | Implementation gap | Lock row; post commission entry | No | None | Concurrency/financial test |
| F-22 | MEDIUM | Withdrawal process | Admin/WithdrawalController | withdrawals | Row not locked | Locked | Implementation gap | lockForUpdate | No | None | Concurrency test |
| F-23 | MEDIUM | Apply slot check | ApplicationController@apply | applications, projects | Count then insert race | Lock project | Missing lock | Lock project row | No | None | Concurrency test |
| F-24 | MEDIUM | Dispute evidence upload | StoreDisputeRequest:22 | disputes | Any MIME, public disk | Restricted, private | Validation gap | Restrict MIME; private storage | No | None | Upload validation test |
| F-25 | MEDIUM | Audit logging | multiple controllers | audit_logs | Only suspend audited | All admin/finance actions audited | Incomplete | Add AuditLog writes + ip/user_agent | Optional | None | Audit tests |
| F-26 | MEDIUM | Wallet holds | LedgerService/withdrawals | wallets | pending conflates escrow+holds | Separate buckets | Design simplification | Add `withdrawal_hold_balance` + refactor | Yes | None | Financial tests |
| F-27 | MEDIUM | Migration rollback | 071800 down() | wallets | Rollback fails (1553) | Safe rollback | Drops FK-needed index | Fix down() | Yes | None | Rollback test |
| F-28 | MEDIUM | Seeder | DatabaseSeeder | users | admin/owner/testers default worker | Correct account_type | Missing fields | Set account_type explicitly | No | None | Seeder test |
| F-29 | LOW | Webhook error echo | PaymentController:74,92 | — | Echoes payload | Generic error | Implementation | Return generic message | No | None | Response test |
| F-30 | LOW | Token storage | api.js, layouts/base | personal_access_tokens | localStorage, no expiry | HttpOnly/expiry | Design | Sanctum SPA mode + TTL | No | None | — |
| F-31 | LOW | Devices type | StoreDeviceRequest:20 | devices | Any string | Enum values | Validation | Restrict type | No | None | Validation test |
| F-32 | LOW | Onboarding/profile completion | RegistrationService/ProfileController | users, worker_profiles | Never updated | Computed | Unimplemented | Implement update logic | No | None | Tests |
| F-33 | LOW | Legacy tables | schema | 30 tables | Present, empty | Archived/removed | Legacy import | Guarded archive rename | Yes | **Yes if dropped** (backup) | Migration guard test |
| F-34 | LOW | Unused user columns | users | phone/suspended_at/last_login_at/deleted_at | Present | Retired or used | Legacy residue | Keep or drop guarded | Optional | **Yes if dropped** | — |
| F-35 | LOW | N+1 notifications | UserResource:34 | notifications | Per-user count query | withCount | Implementation | Use withCount | No | None | Query count test |
| F-36 | INFO | `.env.example` stale | .env.example | — | pgsql/supabase/redis | MySQL local | Not updated | Update example (no secrets) | No | None | — |
| F-37 | INFO | Scheduler unregistered | routes/console.php | — | Command not scheduled | Daily schedule | Missing | Add schedule | No | None | — |

## 14. Implementation Priorities

### Priority 1 — Immediate (blocking correctness/security)
1. Add missing enum cases (F-01..F-05) and fix controller/test references (F-02, F-14).
2. Fix `AssignmentPolicy` completion references (F-04).
3. Harden webhook verification (F-06).
4. Fix scheduler enum + scope refund (F-12).
5. Add account_type enforcement (F-07).
6. Fix profile validation/column mismatch (F-13).

### Priority 2 — High (integrity/security)
7. Add DB CHECK constraints on MariaDB (F-08).
8. Implement dispute resolution accounting + commission ledger (F-09, F-21).
9. Public-safe user resource for project listings (F-11).
10. Protect financial history from cascade deletes (F-10).
11. Fix rollback migration (F-27).
12. Add missing frontend/backend contracts (F-15..F-19).

### Priority 3 — Medium (quality/performance)
13. Add recommended indexes (see index strategy).
14. Row locking for reward/withdrawal/apply (F-21..F-23).
15. Restrict dispute evidence uploads (F-24).
16. Expand audit logging (F-25).
17. Notification dispatch (F-20).
18. Wallet hold separation (F-26).
19. Seeder account_type fix (F-28).

### Priority 4 — Low / Future
20. Legacy archive plan (F-33, F-34).
21. Onboarding/profile completion (F-32).
22. Token storage/expiry (F-30).
23. `.env.example` update (F-36), scheduler registration (F-37).
24. Optional future tables and normalized skills/categories.

## 15. Tests

- Current: **43/45 pass** (2 failing).
- Failing: `AdminModerationTest::test_admin_can_resolve_dispute` (422), `AssignmentWorkflowTest::test_completion_requires_all_14_days_approved` (500 undefined constant).
- After Priority 1 fixes, both should pass; add new tests for webhook auth, account_type authorization, dispute accounting, scheduler scoping, and DB constraints.

## 16. Remaining Issues / Open Questions

1. Should API enforce single-role participation (employer creates, worker applies) or allow dual-role? Affects F-07.
2. Should `pending_balance` be split into escrow vs withdrawal hold, or derived? Affects F-26.
3. Should commission be tracked in a system/platform wallet? Affects F-09/F-21.
4. Should dispute freeze be admin-controlled rather than self-service? Affects SEC-04.
5. Should legacy optional tables (skills, categories, messaging, payout methods) be adopted or archived? Affects F-33.
6. Should soft deletes be enabled on users/projects? Affects F-10.
7. What is the intended review model (owner→tester only, or bidirectional)? Affects F-19.
8. Should project deletion exist or only cancellation? Affects F-15.

## 17. Documentation Index

| # | Document |
|---|---|
| 1 | `PROJECT_ENDPOINT_INVENTORY.md` |
| 2 | `ENDPOINT_DATABASE_MAPPING.md` |
| 3 | `MODULE_ANALYSIS.md` |
| 4 | `DATABASE_CURRENT_STATE.md` |
| 5 | `DATABASE_RECOMMENDED_STRUCTURE.md` |
| 6 | `DATABASE_TABLE_DICTIONARY.md` |
| 7 | `DATABASE_RELATIONSHIPS.md` |
| 8 | `DATABASE_ER_DIAGRAM.md` |
| 9 | `DATABASE_INDEX_STRATEGY.md` |
| 10 | `DATABASE_NORMALIZATION.md` |
| 11 | `DATABASE_API_CONTRACT_AUDIT.md` |
| 12 | `DATABASE_SECURITY_AUDIT.md` |
| 13 | `DATABASE_FINANCIAL_ARCHITECTURE.md` |
| 14 | `DATABASE_LEGACY_AUDIT.md` |
| 15 | `DATABASE_MIGRATION_PLAN.md` |
| 16 | `DATABASE_FINAL_RECOMMENDATIONS.md` |

---

**STOP — analysis and database design complete. No application code, migration, or database changes were made. Awaiting explicit approval before implementing migrations or modifying the database.**
