# MicroJob — Recommended Database Structure

> Design based on actual endpoints, models, policies, tests, and live schema. **No changes applied.** Approval required before any migration.

## 1. Classification of Existing Tables

| Table | Classification | Summary of recommendation |
|---|---|---|
| users | EXISTING BUT NEEDS MODIFICATION | Retire/ignore 4 legacy columns; add onboarding completion path; optional `last_login_at` write; keep account_type separate from role |
| worker_profiles | EXISTING BUT NEEDS MODIFICATION | Widen URL/photo columns to match validation (255→2048 or tighten validation) |
| employer_profiles | EXISTING BUT NEEDS MODIFICATION | Widen `company_website`/`company_logo` to 2048 or tighten validation |
| devices | EXISTING AND CORRECT | Optional unique on (user_id,type,model,os_version) |
| wallets | EXISTING BUT NEEDS MODIFICATION | Add non-negative CHECKs; separate escrow vs withdrawal-hold accounting (or derive) |
| ledger_entries | EXISTING AND CORRECT | Add index `(wallet_id, created_at)`; enforce immutability at app layer |
| projects | EXISTING BUT NEEDS MODIFICATION | Align `status` values with enum (add `rejected`); add index `(owner_id,status)`; optional category normalization |
| applications | EXISTING AND CORRECT | — |
| assignments | EXISTING AND CORRECT | Add index `(status, end_date)` for scheduler |
| assignment_days | EXISTING BUT NEEDS MODIFICATION | Add index `(assignment_id, status)`; align status values with frontend |
| bug_reports | EXISTING AND CORRECT | Align status default/UI (`open` vs `reported`) |
| payments | EXISTING AND CORRECT | Optional `(status, created_at)` index |
| withdrawals | EXISTING AND CORRECT | — |
| rewards | EXISTING BUT NEEDS MODIFICATION | Add CHECKs; `frozen` status value; commission ledger posting |
| disputes | EXISTING BUT NEEDS MODIFICATION | Add CHECKs; index `(project_id, freeze_reward, status)`; resolution must post ledger entries |
| reviews | EXISTING BUT NEEDS MODIFICATION | Remove over-broad `unique:reviews,assignment_id` request rule; add rating CHECK |
| audit_logs | EXISTING BUT NEEDS MODIFICATION | Optional nullable `target_id`, `ip_address`, `user_agent`; extend action coverage |
| notifications | EXISTING AND CORRECT | Generate notifications in app layer |
| webhook_events | EXISTING AND CORRECT | — |
| personal_access_tokens | EXISTING AND CORRECT | — |
| password_reset_tokens / sessions / cache / cache_locks / jobs / job_batches / failed_jobs / migrations | EXISTING AND CORRECT (framework) | — |
| legacy_* (8) + 22 legacy tables | LEGACY / UNUSED | Archive/drop via guarded migration after approval |
| platform commission | MISSING AND REQUIRED (business rule) | Post `commission` ledger entry to a system/platform wallet; no new table required |

**MISSING AND REQUIRED tables**: none strictly required to make existing endpoints work once enum constants and validation are fixed. Recommended optional tables are listed in §5.

## 2. Recommended Changes to Existing Tables

### 2.1 users

Keep structure. Changes:

| Change | Detail | Reason |
|---|---|---|
| Retire legacy columns | Stop relying on `phone`, `suspended_at`, `last_login_at`, `deleted_at`; optionally drop in a later guarded migration | No code references them |
| `avatar` width | `varchar(2048)` or validate `max:255` | Request allows 2048, column 255 |
| CHECK constraints | `account_type IN ('worker','employer','admin')`; `role IN ('user','admin','finance')`; `status IN ('active','suspended','banned')`; `onboarding_status IN ('incomplete','completed')` | DB-level integrity (MariaDB enforces) |
| Onboarding | Application must set `onboarding_status='completed'` when profile meets criteria (or on first profile save) | Field currently stuck at `incomplete` |
| `last_login_at` | Write on login if column retained | Currently dead legacy column |

### 2.2 wallets

| Change | Detail | Reason |
|---|---|---|
| CHECK constraints | `available_balance >= 0`, `pending_balance >= 0` | No DB check exists on MariaDB today |
| Hold separation | Either (a) add `withdrawal_hold_balance bigint unsigned default 0` so `pending_balance` = escrow only, or (b) keep single `pending_balance` and compute escrow = pending − sum(active withdrawal holds) | Admin `total_escrow_held` currently includes withdrawal holds |
| Keep integer poisha | `bigint unsigned` | Avoid float; existing convention |

### 2.3 worker_profiles / employer_profiles

| Column | Current | Recommended |
|---|---|---|
| worker_profiles.profile_photo | varchar(255) | varchar(2048) or validation max:255 |
| worker_profiles.portfolio_url | varchar(255) | varchar(2048) or validation max:255 |
| employer_profiles.company_website | varchar(255) | varchar(2048) or validation max:255 |
| employer_profiles.company_logo | varchar(255) | varchar(2048) or validation max:255 |
| profile_completion | tinyint 0..100 CHECK | Recompute on profile update |

### 2.4 projects

| Change | Detail | Reason |
|---|---|---|
| Status values | App enum add `Rejected='rejected'`; optional CHECK `status IN (...)` | `AdminController.php:94` uses undefined `ProjectStatus::REJECTED` |
| Index | `(owner_id, status)` | `mine()` and policy filters |
| Index | `(status, category, reward_per_tester)` | Marketplace browse filters |
| Category | Keep varchar short-term; optionally FK to `categories` | `category` free text; legacy `categories` exists |
| Moderation audit | Optional `project_status_history` table (§5) | No history today |

### 2.5 assignments / assignment_days

| Change | Detail | Reason |
|---|---|---|
| Index | `assignments(status, end_date)` | Scheduler expiry query |
| Index | `assignment_days(assignment_id, status)` | Count approved days for completion |
| Status values | Enum add `CompletionRequested`, `Expired`, `Completed`; `reviewed` alignment | Undefined constants in 3 files |

### 2.6 reviews

| Change | Detail | Reason |
|---|---|---|
| Request rule | Replace `unique:reviews,assignment_id` with `Rule::unique('reviews')->where('assignment_id',$id)->where('reviewer_id',$uid)` | Current rule blocks owner + tester reviews |
| CHECK | `rating BETWEEN 1 AND 5` | DB integrity |

### 2.7 disputes / rewards / ledger

| Change | Detail | Reason |
|---|---|---|
| Dispute resolution accounting | On `release_to_tester`: debit owner pending, credit tester net, post `commission`; on `refund_to_owner`: pending→available for owner; on `split`: both | Resolve currently only updates status |
| Reward freeze | App enum add `Frozen='frozen'` (or use `disputes.freeze_reward` only) | `RewardStatus::FROZEN` undefined |
| Commission posting | Ledger entry `type='commission'` to system/platform wallet | Fee recorded on reward only, not ledger |
| Index | `disputes(project_id, freeze_reward, status)`; `disputes(assignment_id, freeze_reward, status)` | Reward release freeze check |
| Index | `ledger_entries(wallet_id, created_at)` | Transaction pagination |
| Checks | `rewards.amount >= 0`, `platform_fee >= 0`, `net_amount >= 0` | Integrity |
| `rewards.amount` vs assignment | `rewards.amount` copied from `projects.reward_per_tester` at completion; validate equality | Prevent drift |

### 2.8 audit_logs

| Change | Detail | Reason |
|---|---|---|
| Optional columns | `ip_address varchar(45)`, `user_agent varchar(255)` | Security events |
| `target_id` | Consider nullable for actions without a user target | Extensibility |
| Coverage | Add writes for project moderation, dispute resolution, reward release, withdrawal process, payment validation | Only suspend is audited today |

## 3. Recommended Table Definitions (Full)

Format: `column | type | null | default | constraints`.

### 3.1 users (existing, modified)

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | auto | PK |
| name | VARCHAR(255) | NO | | |
| email | VARCHAR(255) | NO | | UNIQUE |
| email_verified_at | TIMESTAMP | YES | NULL | |
| password | VARCHAR(255) | NO | | |
| account_type | ENUM('worker','employer','admin') | NO | 'worker' | INDEX, CHECK |
| role | ENUM('user','admin','finance') | NO | 'user' | CHECK |
| country | VARCHAR(100) | YES | NULL | |
| avatar | VARCHAR(2048) | YES | NULL | |
| bio | TEXT | YES | NULL | |
| skills | JSON | YES | NULL | app array cast |
| experience | VARCHAR(255) | YES | NULL | |
| status | ENUM('active','suspended','banned') | NO | 'active' | INDEX, CHECK |
| onboarding_status | ENUM('incomplete','completed') | NO | 'incomplete' | CHECK |
| remember_token | VARCHAR(100) | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| (legacy, to retire) phone, suspended_at, last_login_at, deleted_at | as-is | YES | NULL | no code usage |

### 3.2 wallets (existing, modified)

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | auto | PK |
| user_id | BIGINT UNSIGNED | NO | | UNIQUE, FK users(id) CASCADE |
| available_balance | BIGINT UNSIGNED | NO | 0 | CHECK >= 0 |
| pending_balance | BIGINT UNSIGNED | NO | 0 | CHECK >= 0 |
| withdrawal_hold_balance (proposed) | BIGINT UNSIGNED | NO | 0 | CHECK >= 0; alternative to overloaded pending |
| currency | VARCHAR(3) | NO | 'BDT' | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |

### 3.3 ledger_entries (existing, modified indexes)

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | auto | PK |
| wallet_id | BIGINT UNSIGNED | NO | | FK wallets(id) CASCADE, INDEX |
| type | VARCHAR(255) | NO | | app enum |
| amount | BIGINT UNSIGNED | NO | | CHECK >= 0 |
| direction | VARCHAR(255) | NO | | CHECK IN ('credit','debit') |
| reference_type | VARCHAR(255) | YES | NULL | |
| reference_id | BIGINT UNSIGNED | YES | NULL | INDEX(reference_type,reference_id) |
| idempotency_key | VARCHAR(255) | NO | | UNIQUE |
| balance_after | BIGINT UNSIGNED | NO | | |
| description | TEXT | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | INDEX(wallet_id, created_at) |

### 3.4 projects (existing, modified)

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | auto | PK |
| owner_id | BIGINT UNSIGNED | NO | | FK users(id) CASCADE, INDEX |
| title | VARCHAR(255) | NO | | |
| description | TEXT | NO | | |
| category | VARCHAR(255) | YES | NULL | optional FK categories |
| requirements | TEXT | YES | NULL | |
| reward_per_tester | BIGINT UNSIGNED | NO | 0 | CHECK >= 0 |
| max_testers | INT UNSIGNED | NO | 1 | CHECK >= 1 |
| budget | BIGINT UNSIGNED | NO | 0 | CHECK >= 0 |
| duration_days | INT UNSIGNED | YES | NULL | CHECK NULL OR >= 1 |
| status | VARCHAR(255) | NO | 'draft' | CHECK in enum values; INDEX(status,created_at) |
| moderation_status | VARCHAR(255) | YES | NULL | |
| moderation_notes | TEXT | YES | NULL | |
| approved_by | BIGINT UNSIGNED | YES | NULL | FK users(id) SET NULL |
| approved_at, funded_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | INDEX(owner_id,status), INDEX(status,category,reward_per_tester) |

### 3.5 applications (existing)

`id PK`, `project_id FK CASCADE`, `tester_id FK CASCADE`, `device_id FK SET NULL`, `message TEXT NULL`, `status VARCHAR(255) default 'pending'`, timestamps. UNIQUE(project_id,tester_id); INDEX(project_id,status), INDEX(tester_id), INDEX(device_id).

### 3.6 assignments (existing, modified)

`id PK`, `project_id FK CASCADE`, `tester_id FK CASCADE`, `application_id FK CASCADE NULL`, `status VARCHAR(255) default 'accepted'`, `start_date/end_date/completed_at/approved_at TIMESTAMP NULL`, timestamps. UNIQUE(project_id,tester_id); INDEX(project_id,status), INDEX(tester_id), INDEX(application_id), **INDEX(status,end_date)**.

### 3.7 assignment_days (existing, modified)

`id PK`, `assignment_id FK CASCADE`, `day_number TINYINT UNSIGNED`, `scheduled_date DATE NULL`, `status VARCHAR(255) default 'pending'`, `screenshot_path VARCHAR(255) NULL`, `feedback TEXT NULL`, `reviewed_by FK users SET NULL`, `reviewed_at TIMESTAMP NULL`, `review_feedback TEXT NULL`, `submitted_at TIMESTAMP NULL`, timestamps. UNIQUE(assignment_id,day_number); **INDEX(assignment_id,status)**.

### 3.8 bug_reports (existing)

`id PK`, `assignment_id FK CASCADE`, `tester_id FK users CASCADE`, `title VARCHAR(255)`, `description TEXT`, `severity VARCHAR(255) default 'low'`, `steps_to_reproduce TEXT NULL`, `evidence_path VARCHAR(255) NULL`, `status VARCHAR(255) default 'open'`, `reviewed_by FK users SET NULL`, `reviewed_at TIMESTAMP NULL`, `review_comment TEXT NULL`, timestamps. INDEX(assignment_id,status), INDEX(tester_id,created_at), INDEX(reviewed_by).

### 3.9 payments (existing)

`id PK`, `project_id FK CASCADE`, `user_id FK users CASCADE`, `tran_id VARCHAR(255) UNIQUE`, `val_id VARCHAR(255) NULL`, `amount BIGINT UNSIGNED`, `currency VARCHAR(3) default 'BDT'`, `status VARCHAR(255) default 'pending'`, `raw_payload JSON NULL`, `bank_tran_id/card_type/card_brand VARCHAR(255) NULL`, `error_message TEXT NULL`, `validated_at TIMESTAMP NULL`, timestamps. INDEX(project_id), INDEX(user_id), optional INDEX(status,created_at).

### 3.10 withdrawals (existing)

`id PK`, `user_id FK users CASCADE`, `amount BIGINT UNSIGNED`, `payout_method VARCHAR(255)`, `account_details JSON`, `status VARCHAR(255) default 'requested'`, `txn_reference VARCHAR(255) NULL`, `processed_by FK users SET NULL`, `processed_at TIMESTAMP NULL`, `rejection_reason TEXT NULL`, timestamps. INDEX(user_id,status), INDEX(status,created_at), INDEX(processed_by).

### 3.11 rewards (existing, modified)

`id PK`, `assignment_id BIGINT UNSIGNED UNIQUE FK assignments CASCADE`, `user_id FK users CASCADE`, `amount BIGINT UNSIGNED CHECK >= 0`, `status VARCHAR(255) default 'pending'`, `platform_fee BIGINT UNSIGNED NULL CHECK >= 0`, `net_amount BIGINT UNSIGNED NULL CHECK >= 0`, `released_by FK users SET NULL`, `released_at TIMESTAMP NULL`, timestamps. INDEX(user_id,status), INDEX(released_by).

### 3.12 disputes (existing, modified)

`id PK`, `project_id FK projects CASCADE`, `assignment_id FK assignments SET NULL NULL`, `opened_by FK users CASCADE`, `reason VARCHAR(255)`, `description TEXT`, `evidence_path VARCHAR(255) NULL`, `status VARCHAR(255) default 'open'`, `freeze_reward TINYINT(1) default 0`, `resolution VARCHAR(255) NULL`, `resolution_notes TEXT NULL`, `resolved_by FK users SET NULL`, `resolved_at TIMESTAMP NULL`, timestamps. INDEX(project_id), INDEX(opened_by), INDEX(resolved_by), INDEX(assignment_id,status), INDEX(status,created_at), **INDEX(project_id,freeze_reward,status)**, **INDEX(assignment_id,freeze_reward,status)**.

### 3.13 reviews (existing, modified)

`id PK`, `assignment_id FK assignments CASCADE`, `reviewer_id FK users CASCADE`, `reviewee_id FK users CASCADE`, `rating TINYINT UNSIGNED CHECK 1..5`, `comment TEXT NULL`, timestamps. UNIQUE(assignment_id,reviewer_id), INDEX(reviewee_id,created_at), INDEX(reviewer_id).

### 3.14 audit_logs (existing, optional extension)

`id PK`, `actor_id FK users RESTRICT`, `target_id FK users RESTRICT` (optional nullable), `action VARCHAR(255)`, `metadata JSON NULL`, optional `ip_address VARCHAR(45) NULL`, optional `user_agent VARCHAR(255) NULL`, timestamps. INDEX(actor_id,created_at), INDEX(target_id,created_at), INDEX(action,created_at).

### 3.15 webhook_events / notifications / devices / profiles

Unchanged from current state except URL column widths in profiles and optional unique on devices.

## 4. Recommended Enum Values (app-level; DB columns remain VARCHAR)

| Enum | Current | Add |
|---|---|---|
| AccountType | worker, employer, admin | — |
| UserRole | user, admin, finance | — |
| UserStatus | active, suspended, banned | — |
| OnboardingStatus | incomplete, completed | — |
| ProjectStatus | draft, pending_funding, pending_approval, active, completed, cancelled | **rejected** |
| ApplicationStatus | pending, accepted, rejected, withdrawn | — |
| AssignmentStatus | accepted, active, submitted, approved, rejected | **completion_requested, completed, expired** |
| AssignmentDayStatus | pending, submitted, approved, rejected | **resubmit_requested** (if UI behavior retained) |
| BugStatus | open, accepted, rejected, fixed | **reported** alias or change default/UI to `open` |
| BugSeverity | low, medium, high, critical | — |
| PaymentStatus | pending, verified, validated, failed, cancelled | — |
| WithdrawalStatus | requested, approved, rejected, completed | — |
| WithdrawalMethod | bkash, nagad, bank | — |
| RewardStatus | pending, approved, released | **frozen** |
| DisputeStatus | open, under_review, resolved, resolved_release, resolved_refund, resolved_split | — |
| DisputeResolution | release_to_tester, refund_to_owner, split | — (fix controller `RELEASE` reference) |
| LedgerEntryType | deposit, escrow_lock, escrow_release, commission, withdrawal_request, withdrawal_complete, withdrawal_reject, withdrawal_hold, withdrawal_refund, withdrawal_settle, refund, dispute_resolution, reward_credit | — |

## 5. Optional Future Tables (not required now)

| Table | Purpose | Justification |
|---|---|---|
| project_status_history | Track status/moderation transitions | Moderation audit; optional |
| dispute_events / dispute_history | Track dispute state changes | Resolution audit; optional |
| dispute_evidence | Multiple evidence files per dispute | Currently single `evidence_path` |
| notification_preferences | Per-user notification settings | No current UI |
| platform_wallets or system user wallet | Commission accounting | Can reuse `wallets` for a seeded system user; no new table needed |
| categories (adopt legacy) | Normalize project categories | `projects.category` free text; legacy `categories` exists empty |
| skills / user_skills (adopt legacy) | Normalize user skills | `users.skills` JSON; no skill filtering endpoint today |
| payout_methods (adopt legacy) | Stored payout methods | `withdrawals.account_details` JSON; legacy exists |
| conversations / messages / conversation_participants (adopt legacy) | Messaging | No endpoints today |
| portfolio_items / verifications (adopt legacy) | Portfolio & KYC | No endpoints today |
| attachments (adopt legacy) | Polymorphic attachments | Current paths stored as columns |
