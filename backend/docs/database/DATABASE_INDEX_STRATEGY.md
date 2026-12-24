# MicroJob — Database Index Strategy

> Index recommendations derived from actual query patterns in controllers/services. Current indexes verified against `information_schema.STATISTICS`. Read-only analysis.

## 1. Current Index Inventory (Laravel-managed tables)

| Table | Indexes present |
|---|---|
| users | PK(id), UNIQUE(email), idx(account_type), idx(status) |
| wallets | PK(id), UNIQUE(user_id) |
| ledger_entries | PK(id), UNIQUE(idempotency_key), idx(wallet_id), idx(reference_type,reference_id) |
| projects | PK(id), idx(owner_id), idx(approved_by), idx(status,created_at), idx(category,status) |
| applications | PK(id), UNIQUE(project_id,tester_id), idx(project_id,status), idx(tester_id), idx(device_id) |
| assignments | PK(id), UNIQUE(project_id,tester_id), idx(project_id,status), idx(tester_id), idx(application_id) |
| assignment_days | PK(id), UNIQUE(assignment_id,day_number), idx(reviewed_by) |
| bug_reports | PK(id), idx(assignment_id,status), idx(tester_id,created_at), idx(reviewed_by) |
| payments | PK(id), UNIQUE(tran_id), idx(project_id), idx(user_id) |
| withdrawals | PK(id), idx(user_id,status), idx(status,created_at), idx(processed_by) |
| rewards | PK(id), UNIQUE(assignment_id), idx(user_id,status), idx(released_by) |
| disputes | PK(id), idx(project_id), idx(opened_by), idx(resolved_by), idx(assignment_id,status), idx(status,created_at) |
| reviews | PK(id), UNIQUE(assignment_id,reviewer_id), idx(reviewee_id,created_at), idx(reviewer_id) |
| audit_logs | PK(id), idx(actor_id,created_at), idx(target_id,created_at), idx(action,created_at) |
| webhook_events | PK(id), UNIQUE(event_id), idx(gateway,status), idx(created_at,status) |
| notifications | PK(id), idx(notifiable_type,notifiable_id) |
| devices | PK(id), idx(user_id) |
| worker_profiles / employer_profiles | PK(id), UNIQUE(user_id) |
| personal_access_tokens | PK(id), UNIQUE(token), idx(tokenable_type,tokenable_id), idx(expires_at) |

## 2. Query-Pattern → Index Mapping

### 2.1 users

| Query | Source | Index | Verdict |
|---|---|---|---|
| `where email = ?` | login, forgot/reset, registration unique | UNIQUE(email) | Present ✓ |
| `where account_type = ?` | AdminController@users | idx(account_type) | Present ✓ |
| `where status = ?` | AdminController@users | idx(status) | Present ✓ |
| `where role = ?` | AdminController@users | none | **Recommend idx(role)** if admin user filtering used |
| `where email like` | none | none | — |
| `order by created_at desc` (admin list) | AdminController@users | none | Optional idx(created_at) for large tables |

### 2.2 projects

| Query | Source | Index | Verdict |
|---|---|---|---|
| `where status='active' order by created_at desc` (paginate) | ProjectController@index | idx(status,created_at) | Present ✓ |
| `where status='active' and category=?` | ProjectController@index | idx(category,status) | Present ✓ (column order suboptimal; status first better) |
| `where title/description like` | ProjectController@index | none | FULLTEXT optional; LIKE `%term%` cannot use B-tree |
| `where status='active' and reward_per_tester >= / <=` | ProjectController@index | none | Optional idx(status,reward_per_tester) |
| `where status='active' and duration_days = ?` | ProjectController@index | none | Optional idx(status,duration_days) |
| `where owner_id=? order by created_at` | ProjectController@mine | idx(owner_id) | **Recommend idx(owner_id,created_at)** or (owner_id,status) |
| `where owner_id=? and status in (draft,pending_funding)` | ProjectPolicy@update | idx(owner_id) | acceptable |
| admin `where status=? order by created_at` | AdminController@projects | idx(status,created_at) | Present ✓ |

### 2.3 applications / assignments

| Query | Source | Index | Verdict |
|---|---|---|---|
| `where project_id=? and tester_id=?` (duplicate check + unique) | ApplicationController@apply, accept | UNIQUE(project_id,tester_id) | Present ✓ |
| `where tester_id=? order by created_at` | ApplicationController@mine | idx(tester_id) | **Recommend idx(tester_id,created_at)** |
| `where project_id=?` (applicants) | ProjectController@applicants | idx(project_id,status) | Present ✓ (project_id prefix usable) |
| `where project_id=? and status in (accepted,active)` count | ApplicationController@apply/accept | idx(project_id,status) | Present ✓ |
| `where tester_id=? order by created_at` | AssignmentController@mine | idx(tester_id) | **Recommend idx(tester_id,created_at)** |
| `where project_id=? and status in (...)` | ApplicationController@accept | idx(project_id,status) | Present ✓ |
| scheduler: `where status='active' and end_date < now()` | MarketplaceDailyScheduler | none | **Recommend idx(status,end_date)** |
| `where assignment_id=? and status='approved'` count | AssignmentController@complete | UNIQUE(assignment_id,day_number) | usable but **recommend idx(assignment_id,status)** |
| `where assignment_id=? order by day_number` | Assignment::days() | UNIQUE(assignment_id,day_number) | Present ✓ (covers order) |
| `where assignment_id=? order by created_at` (bugs) | AssignmentController@bugs | idx(assignment_id,status) | usable |

### 2.4 wallets / ledger_entries

| Query | Source | Index | Verdict |
|---|---|---|---|
| `where user_id=?` (wallet lookup) | WalletController, WithdrawalController, LedgerService | UNIQUE(user_id) | Present ✓ |
| `where wallet_id=? order by created_at desc` | WalletController@transactions | idx(wallet_id) | **Recommend idx(wallet_id,created_at)** |
| `where wallet_id=? and type=? sum(amount)` | WalletController@show | idx(wallet_id) | acceptable (type filter small set) |
| `where id=? for update` | LedgerService | PK | Present ✓ |
| `where idempotency_key=?` | LedgerService | UNIQUE(idempotency_key) | Present ✓ |
| `where reference_type=? and reference_id=?` | morph queries | idx(reference_type,reference_id) | Present ✓ |

### 2.5 payments / withdrawals / rewards

| Query | Source | Index | Verdict |
|---|---|---|---|
| `where tran_id=? for update` | PaymentService | UNIQUE(tran_id) | Present ✓ |
| `where project_id=?` | Project::payments | idx(project_id) | Present ✓ |
| `where user_id=?` | Payment::user | idx(user_id) | Present ✓ |
| `where user_id=? order by created_at` | WithdrawalController@mine | idx(user_id,status) | usable; **recommend idx(user_id,created_at)** |
| `where status=? order by created_at` | Admin\WithdrawalController@index | idx(status,created_at) | Present ✓ |
| `where user_id=? and status=?` | Rewards admin | idx(user_id,status) | Present ✓ |
| `where status=?` | Rewards admin | none standalone | idx(user_id,status) not usable for status alone → **recommend idx(status,created_at)** |
| `where assignment_id=?` | Reward by assignment | UNIQUE(assignment_id) | Present ✓ |
| `where assignment_id=? and freeze_reward=true and status in (open,under_review)` | Admin\RewardController@release | idx(assignment_id,status) | usable; **recommend idx(assignment_id,freeze_reward,status)** |
| same for `project_id` branch | Admin\RewardController@release | idx(project_id) | **recommend idx(project_id,freeze_reward,status)** |
| `where status in (open,under_review)` count | AdminController@stats | idx(status,created_at) | usable |
| admin disputes `where status=? order by created_at` | Admin\DisputeController@index | idx(status,created_at) | Present ✓ |
| `where opened_by=? or project.owner_id or assignment.tester_id` | DisputeController@mine | idx(opened_by), idx(project_id), idx(tester_id) | Present ✓ (OR across joins) |

### 2.6 reviews / bug_reports / audit_logs / webhook_events / notifications

| Query | Source | Index | Verdict |
|---|---|---|---|
| `where assignment_id=? and reviewer_id=?` | unique review | UNIQUE(assignment_id,reviewer_id) | Present ✓ |
| `where reviewee_id=? order by created_at` | Review::reviewee | idx(reviewee_id,created_at) | Present ✓ |
| `where assignment_id=? order by created_at` | AssignmentController@bugs | idx(assignment_id,status) | usable |
| `where tester_id=? order by created_at` | BugReport::tester | idx(tester_id,created_at) | Present ✓ |
| admin audit `order by created_at` | AdminController@auditLogs | idx(actor_id,created_at) not usable | **Recommend idx(created_at)** |
| webhook `where event_id=?` | PaymentService firstOrCreate | UNIQUE(event_id) | Present ✓ |
| notifications `where notifiable_type/id` | Notifiable | idx(notifiable_type,notifiable_id) | Present ✓; unread filter uses read_at → optional idx(notifiable_type,notifiable_id,read_at) |
| `where user_id=?` devices | DeviceController | idx(user_id) | Present ✓ |
| devices `where id=? and user_id=?` | apply validation exists | PK + idx(user_id) | acceptable; optional UNIQUE(user_id,type,model,os_version) |

## 3. Recommended New Indexes (prioritized)

| Priority | Table | Index | Justification |
|---|---|---|---|
| HIGH | assignments | `(status, end_date)` | Scheduler expiry scan |
| HIGH | assignment_days | `(assignment_id, status)` | Completion count (14-day approval check) |
| HIGH | disputes | `(project_id, freeze_reward, status)` | Reward release freeze check (project branch) |
| HIGH | disputes | `(assignment_id, freeze_reward, status)` | Reward release freeze check (assignment branch) |
| MEDIUM | ledger_entries | `(wallet_id, created_at)` | Wallet transaction history pagination |
| MEDIUM | projects | `(owner_id, status)` | "My projects" + policy checks |
| MEDIUM | applications | `(tester_id, created_at)` | My applications ordering |
| MEDIUM | assignments | `(tester_id, created_at)` | My assignments ordering |
| MEDIUM | withdrawals | `(user_id, created_at)` | My withdrawals ordering |
| MEDIUM | rewards | `(status, created_at)` | Finance reward queue |
| MEDIUM | users | `(role)` | Admin user role filter |
| LOW | projects | `(status, reward_per_tester)` | Marketplace reward range filter |
| LOW | projects | `(status, duration_days)` | Marketplace duration filter |
| LOW | projects | FULLTEXT(title, description) | Marketplace search (replaces `%like%`) |
| LOW | audit_logs | `(created_at)` | Audit log listing order |
| LOW | notifications | `(notifiable_type, notifiable_id, read_at)` | Unread notification count/list |
| LOW | devices | UNIQUE `(user_id, type, model, os_version)` | Prevent duplicate device registration |

## 4. Indexes to Avoid / Review

| Index | Concern |
|---|---|
| `projects (category, status)` | Leading column `category` not used alone in queries; `(status, category)` better matches `where status=active and category=?`. Consider replacing. |
| `notifications (notifiable_type, notifiable_id)` | Sufficient for base; add read_at only if unread queries dominate. |
| Any index on `payments.status` alone | Status cardinality low; composite with `created_at` only if admin payment listing added (not present). |
| Duplicate single-column indexes | None found; FK indexes are auto-created by Laravel (`*_foreign`). |

## 5. Composite Index Column-Order Rule Used

All recommendations follow equality-columns-first, then range/order column: `(filter_col, ..., order_col)`. E.g. `(status, end_date)` supports `status = 'active' AND end_date < now()`; `(wallet_id, created_at)` supports `wallet_id = ? ORDER BY created_at DESC`.

## 6. Index Maintenance Notes

- MariaDB 10.4 InnoDB supports descending indexes and online DDL for secondary indexes; new indexes are non-destructive (`CREATE INDEX`), safe to add without data loss.
- Adding UNIQUE `(user_id, type, model, os_version)` on `devices` must first check for existing duplicates (currently 0 rows).
- Fulltext index on `projects` is optional and only useful if search is expected to scale; current dataset is tiny (1 project).
- No index changes are applied in this task (read-only analysis).
