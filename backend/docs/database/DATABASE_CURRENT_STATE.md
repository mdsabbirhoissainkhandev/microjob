# MicroJob — Current Database State

> Snapshot of the live `microjob` MySQL/MariaDB database (`10.4.32-MariaDB`), inspected read-only. Connection: `mysql` @ 127.0.0.1:3306, database `microjob`.

## 1. Environment

| Item | Value |
|---|---|
| Laravel | 13.43.0 |
| PHP | 8.4.24 |
| DB engine | MySQL driver / MariaDB 10.4.32 |
| DB name | `microjob` |
| Test DB | SQLite `:memory:` (`phpunit.xml`) |
| Migration state | 15 migrations, all `Ran` in batch 1 (`migrations` table exists) |
| Backup | `storage/app/private/backups/microjob_pre_reconcile_20261224_213707.sql` (pre-reconciliation, 43 KB) |
| `.env.example` | Stale: points to PostgreSQL/Supabase/Redis (`DB_CONNECTION=pgsql`) while live `.env` uses MySQL/file cache/file sessions |

## 2. Table Inventory (58 tables)

### 2.1 Laravel-managed application tables (20)

| Table | Rows | Purpose |
|---|---:|---|
| users | 2 | Identity, account_type, role, status, onboarding, skills JSON |
| worker_profiles | 1 | 1:1 worker profile |
| employer_profiles | 1 | 1:1 employer profile |
| devices | 0 | Tester devices |
| wallets | 2 | Per-user balances (poisha) |
| ledger_entries | 0 | Immutable double-entry ledger |
| projects | 1 | Employer testing projects |
| applications | 0 | Tester applications |
| assignments | 0 | Accepted tester engagements |
| assignment_days | 0 | 14-day schedule/submissions |
| bug_reports | 0 | Tester bug reports |
| payments | 1 | SSLCommerz funding records |
| withdrawals | 0 | Payout requests |
| rewards | 0 | Tester rewards / commission |
| disputes | 0 | Disputes and resolutions |
| reviews | 0 | Assignment reviews |
| audit_logs | 0 | Admin action audit |
| webhook_events | 0 | Gateway webhook idempotency |
| notifications | 0 | Laravel database notifications |
| personal_access_tokens | 1 | Sanctum tokens |

### 2.2 Framework tables (8)

`migrations` (15), `password_reset_tokens` (1), `sessions` (0), `cache` (0), `cache_locks` (0), `jobs` (0), `job_batches` (0), `failed_jobs` (0).

### 2.3 Legacy tables — renamed conflicts (8, all 0 rows)

| Table | Original | Notes |
|---|---|---:|
| legacy_jobs | jobs | Old freelancing job posts; FKs from contracts/conversations/proposals/saved_jobs |
| legacy_wallets | wallets | Old decimal wallets; FK from ledger_transactions |
| legacy_notifications | notifications | Old notification schema |
| legacy_audit_logs | audit_logs | Old audit schema |
| legacy_disputes | disputes | Old contract disputes; FK from dispute_messages |
| legacy_payments | payments | Old milestone payments |
| legacy_reviews | reviews | Old contract reviews |
| legacy_withdrawals | withdrawals | Old withdrawals |

### 2.4 Legacy tables — not conflicting (22, all 0 rows)

`attachments`, `categories`, `contracts`, `conversation_participants`, `conversations`, `dispute_messages`, `escrow_holds`, `job_questions`, `job_skills`, `ledger_transactions`, `messages`, `milestone_submissions`, `milestones`, `payout_methods`, `portfolio_items`, `profiles`, `proposals`, `reports`, `saved_jobs`, `skills`, `user_skills`, `verifications`.

## 3. Live Data Snapshot

| Table | Rows | Key values |
|---|---:|---|
| users | 2 | id 4 `sabbir@gmail.com` (employer, role user, active, onboarding incomplete); id 5 `sabbirses18@gmail.com` (worker, role user, active, skills `["tester"]`) |
| wallets | 2 | user 4 & 5: 0 available, 0 pending, BDT |
| employer_profiles | 1 | user 4, company `sabbirses` |
| worker_profiles | 1 | user 5, title `student`, completion 0 |
| projects | 1 | id 1, owner 4, title `test project`, reward 10000, max_testers 12, budget 120000, duration 14, status `draft` |
| payments | 1 | id 1, project 1, user 4, tran `MJ_PRJ_1_CV1ETCL88W`, amount 120000, status `pending` |
| personal_access_tokens | 1 | user 4, `web-session` |
| password_reset_tokens | 1 | `sabbir@gmail.com` |
| All legacy tables | 0 | Empty |

> No records in `applications`, `assignments`, `assignment_days`, `rewards`, `disputes`, `reviews`, `bug_reports`, `withdrawals`, `ledger_entries`, `audit_logs`, `notifications`, `webhook_events`, `devices`.

## 4. Column Definitions — Core Tables

### users

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | bigint unsigned | NO | auto | PK |
| name | varchar(255) | NO | | widened from legacy varchar(100) |
| email | varchar(255) | NO | | UNIQUE |
| email_verified_at | timestamp | YES | NULL | never set in code |
| password | varchar(255) | NO | | bcrypt |
| account_type | enum('worker','employer','admin') | NO | 'worker' | indexed |
| role | enum('user','admin','finance') | NO | 'user' | legacy enum normalized |
| country | varchar(100) | YES | NULL | widened from 80 |
| avatar | varchar(255) | YES | NULL | validated up to 2048 in request |
| bio | text | YES | NULL | |
| skills | longtext (JSON) | YES | NULL | Eloquent `array` cast |
| experience | varchar(255) | YES | NULL | |
| phone | varchar(30) | YES | NULL | **legacy, unused** |
| status | enum('active','suspended','banned') | NO | 'active' | indexed |
| onboarding_status | enum('incomplete','completed') | NO | 'incomplete' | never transitions |
| suspended_at | timestamp | YES | NULL | **legacy, unused** |
| last_login_at | timestamp | YES | NULL | **legacy, unused** |
| remember_token | varchar(100) | YES | NULL | |
| created_at, updated_at | timestamp | YES | NULL | |
| deleted_at | timestamp | YES | NULL | **legacy, unused; no SoftDeletes** |

### wallets

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | bigint unsigned | NO | auto | PK |
| user_id | bigint unsigned | NO | | UNIQUE, FK users.id CASCADE |
| available_balance | bigint unsigned | NO | 0 | poisha |
| pending_balance | bigint unsigned | NO | 0 | poisha |
| currency | varchar(3) | NO | 'BDT' | |
| created_at, updated_at | timestamp | YES | NULL | |

CHECK `wallets_balances_nonnegative` (only added for pgsql path; on MariaDB the constraint exists from migration `071800`? — verified: MariaDB shows no CHECK on wallets after reconcile; the legacy `chk_wallet_nonneg` moved with `legacy_wallets`). **Verify before relying on DB-level non-negativity.**

### ledger_entries

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| wallet_id | bigint unsigned | NO | FK wallets.id CASCADE |
| type | varchar(255) | NO | |
| amount | bigint unsigned | NO | |
| direction | varchar(255) | NO | |
| reference_type | varchar(255) | YES | NULL |
| reference_id | bigint unsigned | YES | NULL |
| idempotency_key | varchar(255) | NO | UNIQUE |
| balance_after | bigint unsigned | NO | |
| description | text | YES | NULL |
| created_at, updated_at | timestamp | YES | NULL |

### projects

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| owner_id | bigint unsigned | NO | FK users.id CASCADE |
| title | varchar(255) | NO | |
| description | text | NO | |
| category | varchar(255) | YES | NULL (free text) |
| requirements | text | YES | NULL |
| reward_per_tester | bigint unsigned | NO | 0 |
| max_testers | int unsigned | NO | 1 |
| budget | bigint unsigned | NO | 0 |
| duration_days | int unsigned | YES | NULL (set 14) |
| status | varchar(255) | NO | 'draft' |
| moderation_status | varchar(255) | YES | NULL |
| moderation_notes | text | YES | NULL |
| approved_by | bigint unsigned | YES | FK users.id SET NULL |
| approved_at, funded_at | timestamp | YES | NULL |
| created_at, updated_at | timestamp | YES | NULL |

### assignments

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| project_id | bigint unsigned | NO | FK projects CASCADE |
| tester_id | bigint unsigned | NO | FK users CASCADE |
| application_id | bigint unsigned | YES | FK applications CASCADE (nullable after migration `071001`) |
| status | varchar(255) | NO | 'accepted' |
| start_date, end_date, completed_at, approved_at | timestamp | YES | NULL |
| created_at, updated_at | timestamp | YES | NULL |
| UNIQUE(project_id, tester_id) | | | |

### assignment_days

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| assignment_id | bigint unsigned | NO | FK assignments CASCADE |
| day_number | tinyint unsigned | NO | |
| scheduled_date | date | YES | NULL |
| status | varchar(255) | NO | 'pending' |
| screenshot_path | varchar(255) | YES | NULL |
| feedback | text | YES | NULL |
| reviewed_by | bigint unsigned | YES | FK users SET NULL |
| reviewed_at, submitted_at | timestamp | YES | NULL |
| review_feedback | text | YES | NULL |
| created_at, updated_at | timestamp | YES | NULL |
| UNIQUE(assignment_id, day_number) | | | |

### applications

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| project_id | bigint unsigned | NO | FK projects CASCADE |
| tester_id | bigint unsigned | NO | FK users CASCADE |
| device_id | bigint unsigned | YES | FK devices SET NULL |
| message | text | YES | NULL |
| status | varchar(255) | NO | 'pending' |
| created_at, updated_at | timestamp | YES | NULL |
| UNIQUE(project_id, tester_id) | | | |

### rewards

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| assignment_id | bigint unsigned | NO | UNIQUE, FK assignments CASCADE |
| user_id | bigint unsigned | NO | FK users CASCADE |
| amount | bigint unsigned | NO | |
| status | varchar(255) | NO | 'pending' |
| platform_fee | bigint unsigned | YES | NULL |
| net_amount | bigint unsigned | YES | NULL |
| released_by | bigint unsigned | YES | FK users SET NULL |
| released_at | timestamp | YES | NULL |
| created_at, updated_at | timestamp | YES | NULL |

### disputes

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| project_id | bigint unsigned | NO | FK projects CASCADE |
| assignment_id | bigint unsigned | YES | FK assignments SET NULL |
| opened_by | bigint unsigned | NO | FK users CASCADE |
| reason | varchar(255) | NO | |
| description | text | NO | |
| evidence_path | varchar(255) | YES | NULL |
| status | varchar(255) | NO | 'open' |
| freeze_reward | tinyint(1) | NO | 0 |
| resolution | varchar(255) | YES | NULL |
| resolution_notes | text | YES | NULL |
| resolved_by | bigint unsigned | YES | FK users SET NULL |
| resolved_at | timestamp | YES | NULL |
| created_at, updated_at | timestamp | YES | NULL |

### payments

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| project_id | bigint unsigned | NO | FK projects CASCADE |
| user_id | bigint unsigned | NO | FK users CASCADE |
| tran_id | varchar(255) | NO | UNIQUE |
| val_id | varchar(255) | YES | NULL |
| amount | bigint unsigned | NO | |
| currency | varchar(3) | NO | 'BDT' |
| status | varchar(255) | NO | 'pending' |
| raw_payload | longtext JSON | YES | NULL |
| bank_tran_id, card_type, card_brand | varchar(255) | YES | NULL |
| error_message | text | YES | NULL |
| validated_at | timestamp | YES | NULL |
| created_at, updated_at | timestamp | YES | NULL |

### withdrawals

| Column | Type | Null | Default |
|---|---|---|---|
| id | bigint unsigned PK | NO | |
| user_id | bigint unsigned | NO | FK users CASCADE |
| amount | bigint unsigned | NO | |
| payout_method | varchar(255) | NO | |
| account_details | longtext JSON | NO | |
| status | varchar(255) | NO | 'requested' |
| txn_reference | varchar(255) | YES | NULL |
| processed_by | bigint unsigned | YES | FK users SET NULL |
| processed_at | timestamp | YES | NULL |
| rejection_reason | text | YES | NULL |
| created_at, updated_at | timestamp | YES | NULL |

### reviews / bug_reports / audit_logs / webhook_events / devices / profiles

- `reviews`: id, assignment_id FK CASCADE, reviewer_id FK users, reviewee_id FK users, rating tinyint, comment text, timestamps, UNIQUE(assignment_id, reviewer_id).
- `bug_reports`: id, assignment_id FK CASCADE, tester_id FK users, title, description, severity default 'low', steps_to_reproduce, evidence_path, status default 'open', reviewed_by FK users SET NULL, reviewed_at, review_comment, timestamps.
- `audit_logs`: id, actor_id FK users RESTRICT, target_id FK users RESTRICT, action, metadata JSON, timestamps.
- `webhook_events`: id, event_id UNIQUE, gateway, event_type, payload JSON, status default 'received', error_message, processed_at, timestamps.
- `devices`: id, user_id FK users CASCADE, type, model, os_version, timestamps.
- `worker_profiles`: id, user_id UNIQUE FK users CASCADE, professional_title, bio, country(100), profile_photo(255), experience_level, portfolio_url(255), profile_completion tinyint default 0, timestamps.
- `employer_profiles`: id, user_id UNIQUE FK users CASCADE, company_name, company_website(255), company_description, industry, country(100), company_logo(255), timestamps.
- `notifications`: id char(36) PK, type, notifiable_type, notifiable_id, data text, read_at, timestamps.

## 5. Indexes and Foreign Keys (Laravel tables)

| Table | Indexes | FKs (ON DELETE) |
|---|---|---|
| users | PK, UNIQUE email, users_account_type_index, users_status_index | — |
| wallets | PK, UNIQUE user_id | user_id → users CASCADE |
| ledger_entries | PK, UNIQUE idempotency_key, idx(wallet_id), idx(reference_type,reference_id) | wallet_id → wallets CASCADE |
| projects | PK, idx(owner_id), idx(approved_by), idx(status,created_at), idx(category,status) | owner_id → users CASCADE; approved_by → users SET NULL |
| applications | PK, UNIQUE(project_id,tester_id), idx(project_id,status), idx(tester_id), idx(device_id) | project_id → projects CASCADE; tester_id → users CASCADE; device_id → devices SET NULL |
| assignments | PK, UNIQUE(project_id,tester_id), idx(project_id,status), idx(tester_id), idx(application_id) | project_id → projects CASCADE; tester_id → users CASCADE; application_id → applications CASCADE |
| assignment_days | PK, UNIQUE(assignment_id,day_number), idx(reviewed_by) | assignment_id → assignments CASCADE; reviewed_by → users SET NULL |
| rewards | PK, UNIQUE assignment_id, idx(user_id,status), idx(released_by) | assignment_id → assignments CASCADE; user_id → users CASCADE; released_by → users SET NULL |
| disputes | PK, idx(project_id), idx(opened_by), idx(resolved_by), idx(assignment_id,status), idx(status,created_at) | project_id → projects CASCADE; assignment_id → assignments SET NULL; opened_by → users CASCADE; resolved_by → users SET NULL |
| reviews | PK, UNIQUE(assignment_id,reviewer_id), idx(reviewee_id,created_at), idx(reviewer_id) | assignment_id → assignments CASCADE; reviewer_id/reviewee_id → users CASCADE |
| bug_reports | PK, idx(assignment_id,status), idx(tester_id,created_at), idx(reviewed_by) | assignment_id → assignments CASCADE; tester_id → users CASCADE; reviewed_by → users SET NULL |
| payments | PK, UNIQUE tran_id, idx(project_id), idx(user_id) | project_id → projects CASCADE; user_id → users CASCADE |
| withdrawals | PK, idx(user_id,status), idx(status,created_at), idx(processed_by) | user_id → users CASCADE; processed_by → users SET NULL |
| audit_logs | PK, idx(actor_id,created_at), idx(target_id,created_at), idx(action,created_at) | actor_id/target_id → users RESTRICT |
| webhook_events | PK, UNIQUE event_id, idx(gateway,status), idx(created_at,status) | — |
| notifications | PK(id), idx(notifiable_type,notifiable_id) | — |
| devices | PK, idx(user_id) | user_id → users CASCADE |
| worker_profiles / employer_profiles | PK, UNIQUE user_id | user_id → users CASCADE |
| personal_access_tokens | PK, UNIQUE token, idx(tokenable_type,tokenable_id), idx(expires_at) | — |
| password_reset_tokens | PK(email) | — |

**Missing FKs (candidate)**: `notifications.notifiable_id` (polymorphic, expected); `ledger_entries.reference_id` (polymorphic, expected). All other relations have FKs.

## 6. Known Schema/Runtime Problems Observed

1. 6 undefined enum constants in code (detailed in API contract audit).
2. `ProjectStatus` lacks `rejected`; `AssignmentStatus` lacks `completion_requested`, `expired`, `completed`; `RewardStatus` lacks `frozen`; `DisputeResolution` lacks `release` alias.
3. Legacy residue: 30 legacy tables, 4 unused user columns (`phone`, `suspended_at`, `last_login_at`, `deleted_at`).
4. `projects.status`, `assignments.status`, `rewards.status`, etc. are unconstrained VARCHAR (no DB enum/check) — acceptable if enums are fixed in app.
5. `.env.example` mismatched with actual MySQL setup.
6. Migration `071800` `down()` fails (cannot drop `wallets_user_id_unique` needed by FK) — rollback safety issue.
7. Migration `0000_..._reconcile_legacy_microjob_schema` is a reconciliation artifact that should remain until legacy tables are formally archived; it renames legacy tables and normalizes users enums.
8. No `onboarding_status` transition path; `profile_completion` never recomputed.
9. No `reviews` dual-role capability (unique assignment_id in request + unique assignment_id,reviewer_id in DB).
10. `pending_balance` in `wallets` serves both escrow and withdrawal holds, so admin `total_escrow_held` includes holds (metric inaccuracy).
