# MicroJob — Database Relationships

> Complete relationship map derived from live foreign keys (`information_schema.KEY_COLUMN_USAGE` + `REFERENTIAL_CONSTRAINTS`) and Eloquent relations. Read-only analysis.

## 1. Relationship Inventory (Laravel-managed tables)

| # | Parent | Child | FK column | Cardinality | ON DELETE | ON UPDATE | Index | Notes |
|---:|---|---|---|---|---|---|---|---|
| R1 | users | wallets | user_id | 1:1 | CASCADE | RESTRICT | UNIQUE | one wallet per user |
| R2 | users | worker_profiles | user_id | 1:1 | CASCADE | RESTRICT | UNIQUE | worker only |
| R3 | users | employer_profiles | user_id | 1:1 | CASCADE | RESTRICT | UNIQUE | employer only |
| R4 | users | devices | user_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R5 | users | projects | owner_id | 1:N | CASCADE | RESTRICT | INDEX | employer owns |
| R6 | users | projects | approved_by | 1:N (nullable) | SET NULL | RESTRICT | INDEX | admin approver |
| R7 | users | applications | tester_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R8 | users | assignments | tester_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R9 | users | assignment_days | reviewed_by | 1:N (nullable) | SET NULL | RESTRICT | INDEX | reviewer |
| R10 | users | bug_reports | tester_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R11 | users | bug_reports | reviewed_by | 1:N (nullable) | SET NULL | RESTRICT | INDEX | |
| R12 | users | payments | user_id | 1:N | CASCADE | RESTRICT | INDEX | payer |
| R13 | users | withdrawals | user_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R14 | users | withdrawals | processed_by | 1:N (nullable) | SET NULL | RESTRICT | INDEX | finance processor |
| R15 | users | rewards | user_id | 1:N | CASCADE | RESTRICT | INDEX | beneficiary |
| R16 | users | rewards | released_by | 1:N (nullable) | SET NULL | RESTRICT | INDEX | finance releaser |
| R17 | users | disputes | opened_by | 1:N | CASCADE | RESTRICT | INDEX | |
| R18 | users | disputes | resolved_by | 1:N (nullable) | SET NULL | RESTRICT | INDEX | admin resolver |
| R19 | users | reviews | reviewer_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R20 | users | reviews | reviewee_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R21 | users | audit_logs | actor_id | 1:N | RESTRICT | RESTRICT | INDEX | preserves audit |
| R22 | users | audit_logs | target_id | 1:N | RESTRICT | RESTRICT | INDEX | preserves audit |
| R23 | wallets | ledger_entries | wallet_id | 1:N | CASCADE | RESTRICT | INDEX | immutable |
| R24 | projects | applications | project_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R25 | projects | assignments | project_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R26 | projects | payments | project_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R27 | projects | disputes | project_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R28 | devices | applications | device_id | 1:N (nullable) | SET NULL | RESTRICT | INDEX | |
| R29 | applications | assignments | application_id | 1:1 / 1:N (nullable) | CASCADE | RESTRICT | INDEX | nullable after 071001 |
| R30 | assignments | assignment_days | assignment_id | 1:N | CASCADE | RESTRICT | UNIQUE(assignment_id,day_number) | 14 rows |
| R31 | assignments | bug_reports | assignment_id | 1:N | CASCADE | RESTRICT | INDEX | |
| R32 | assignments | rewards | assignment_id | 1:1 | CASCADE | RESTRICT | UNIQUE | one reward |
| R33 | assignments | disputes | assignment_id | 1:N (nullable) | SET NULL | RESTRICT | INDEX | |
| R34 | assignments | reviews | assignment_id | 1:N | CASCADE | RESTRICT | UNIQUE(assignment_id,reviewer_id) | app request limits to 1 |

**Polymorphic (no FK)**: `ledger_entries.reference_type/reference_id` → any model (Project, Payment, Reward, Withdrawal, Dispute); `notifications.notifiable_type/notifiable_id` → User (and potentially others).

## 2. Eloquent Relation Map

```
User
 ├─ hasOne  WorkerProfile        (worker_profiles.user_id)
 ├─ hasOne  EmployerProfile      (employer_profiles.user_id)
 ├─ hasOne  Wallet               (wallets.user_id)
 ├─ hasMany Device               (devices.user_id)
 ├─ hasMany Project (ownedProjects, owner_id)
 ├─ hasMany Application (tester_id)
 ├─ hasMany Assignment (tester_id)
 ├─ hasMany Withdrawal
 ├─ hasMany Dispute (opened_by)
 └─ Notifiable → DatabaseNotification (notifications)

Wallet
 ├─ belongsTo User
 └─ hasMany LedgerEntry (wallet_id)
      └─ belongsTo Wallet; morphTo reference

Project
 ├─ belongsTo User (owner, owner_id)
 ├─ belongsTo User (approver, approved_by)
 ├─ hasMany Application
 ├─ hasMany Assignment
 ├─ hasMany Payment
 └─ hasMany Dispute

Application
 ├─ belongsTo Project
 ├─ belongsTo User (tester, tester_id)
 ├─ belongsTo Device
 └─ hasOne Assignment

Assignment
 ├─ belongsTo Project
 ├─ belongsTo User (tester, tester_id)
 ├─ belongsTo Application
 ├─ hasMany AssignmentDay (days, order day_number)
 ├─ hasMany BugReport (bugs)
 ├─ hasOne Reward
 ├─ hasOne Review
 └─ hasMany Dispute

AssignmentDay
 ├─ belongsTo Assignment
 └─ belongsTo User (reviewer, reviewed_by)

BugReport
 ├─ belongsTo Assignment
 ├─ belongsTo User (tester, tester_id)
 └─ belongsTo User (reviewer, reviewed_by)

Reward
 ├─ belongsTo Assignment
 ├─ belongsTo User
 └─ belongsTo User (releaser, released_by)

Dispute
 ├─ belongsTo Project
 ├─ belongsTo Assignment
 ├─ belongsTo User (opener, opened_by)
 └─ belongsTo User (resolver, resolved_by)

Review
 ├─ belongsTo Assignment
 ├─ belongsTo User (reviewer, reviewer_id)
 └─ belongsTo User (reviewee, reviewee_id)

Payment
 ├─ belongsTo Project
 └─ belongsTo User

Withdrawal
 ├─ belongsTo User
 └─ belongsTo User (processor, processed_by)

AuditLog
 ├─ belongsTo User (actor, actor_id)
 └─ belongsTo User (target, target_id)

Device / WorkerProfile / EmployerProfile
 └─ belongsTo User
```

## 3. Missing / Recommended Relationships

| Gap | Detail | Recommendation |
|---|---|---|
| User → reviews given/received | No inverse relations | Add `reviewsGiven`, `reviewsReceived` (optional) |
| User → payments made | No inverse | Add `payments()` (optional) |
| User → processedWithdrawals / releasedRewards | No inverse | Add (optional) |
| User → reviewedDays / reviewedBugs | No inverse | Add (optional) |
| Project → rewards | No direct relation (via assignments) | Add `hasManyThrough(Reward, Assignment)` (optional) |
| Dispute → evidence files | Single `evidence_path` | Optional `dispute_evidence` table |
| Project → category | Free text | Optional FK `categories.id` |
| User → skills | JSON column | Optional normalized `skills`/`user_skills` |
| Withdrawal → payout method | JSON `account_details` | Optional FK `payout_methods.id` |

## 4. Delete-Behavior Analysis

| Delete action | Effect | Risk |
|---|---|---|
| Delete user | CASCADE: wallet, ledger_entries (via wallet), profiles, devices, projects→applications/assignments/days/bugs/rewards/reviews/disputes/payments, applications, assignments, withdrawals, disputes, reviews. RESTRICT: audit_logs (actor/target). | **High**: deleting a user erases financial history (`ledger_entries` via wallet CASCADE) and all project/assignment records. Users should be soft-deleted or suspended, never hard-deleted. |
| Delete wallet | CASCADE ledger_entries | **Critical**: financial history loss. Ledger entries should be immutable and wallets should not be deleted. |
| Delete project | CASCADE applications, assignments, assignment_days, bug_reports, rewards, reviews, disputes, payments | **High**: cascades through financial records. Prefer status `cancelled`. |
| Delete assignment | CASCADE days, bugs, rewards, reviews; SET NULL disputes | **High**: reward/review loss. Prefer status transitions. |
| Delete device | SET NULL on applications.device_id | Safe |
| Delete admin/finance user referenced by audit_logs | RESTRICT | Safe (blocks deletion) |
| Delete reviewer/approver | SET NULL on approved_by, reviewed_by, processed_by, resolved_by, released_by | Safe |

**Recommendation**: add `SoftDeletes` to `User` (using existing `deleted_at` column) and `Project`, or convert hard deletes to status updates. Never expose delete for `Wallet`/`LedgerEntry`.

## 5. Foreign-Key Integrity Observations

- All 34 Laravel-managed relationships have DB-level FKs with consistent `ON UPDATE RESTRICT`.
- Legacy tables hold **86 total FKs** in the database, many pointing to `users` and to legacy tables; because legacy tables are empty and unreferenced by code, they are candidates for archive/drop after approval.
- `assignments.application_id` is nullable (migration `2026_12_24_071001`) to allow direct assignments without an application; FK still CASCADE.
- `audit_logs` RESTRICT prevents deleting users with audit history (good).
- `users.deleted_at` exists but `SoftDeletes` is not applied; hard delete currently CASCADE-deletes money history.
