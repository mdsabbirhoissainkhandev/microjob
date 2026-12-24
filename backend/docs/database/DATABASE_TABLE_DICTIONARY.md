# MicroJob — Database Table Dictionary

> Complete column-level dictionary for all 58 tables in `microjob`, grouped by classification. Types verified against live `information_schema` via Laravel `Schema::getColumns()`. Read-only analysis.

## 1. Application Tables (Laravel-managed)

### 1.1 users

Purpose: identity, authentication, account type, authorization role, account status, onboarding, profile summary.

| Column | Type | Null | Default | Constraints / Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK |
| name | VARCHAR(255) | NO | — | |
| email | VARCHAR(255) | NO | — | UNIQUE |
| email_verified_at | TIMESTAMP | YES | NULL | never set by code |
| password | VARCHAR(255) | NO | — | bcrypt hash |
| account_type | ENUM('worker','employer','admin') | NO | 'worker' | INDEX |
| role | ENUM('user','admin','finance') | NO | 'user' | authorization role |
| country | VARCHAR(100) | YES | NULL | |
| avatar | VARCHAR(255) | YES | NULL | request validates max 2048 |
| bio | TEXT | YES | NULL | |
| skills | LONGTEXT (JSON) | YES | NULL | Eloquent array cast |
| experience | VARCHAR(255) | YES | NULL | |
| phone | VARCHAR(30) | YES | NULL | **legacy, unused** |
| status | ENUM('active','suspended','banned') | NO | 'active' | INDEX |
| onboarding_status | ENUM('incomplete','completed') | NO | 'incomplete' | never transitions |
| suspended_at | TIMESTAMP | YES | NULL | **legacy, unused** |
| last_login_at | TIMESTAMP | YES | NULL | **legacy, unused** |
| remember_token | VARCHAR(100) | YES | NULL | |
| created_at | TIMESTAMP | YES | NULL | |
| updated_at | TIMESTAMP | YES | NULL | |
| deleted_at | TIMESTAMP | YES | NULL | **legacy, unused; no SoftDeletes** |

### 1.2 worker_profiles

Purpose: worker-specific profile data (1:1 with users).

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| user_id | BIGINT UNSIGNED | NO | — | UNIQUE, FK users(id) ON DELETE CASCADE |
| professional_title | VARCHAR(255) | YES | NULL | |
| bio | TEXT | YES | NULL | |
| country | VARCHAR(100) | YES | NULL | |
| profile_photo | VARCHAR(255) | YES | NULL | request max 2048 |
| experience_level | VARCHAR(255) | YES | NULL | |
| portfolio_url | VARCHAR(255) | YES | NULL | request max 2048 |
| profile_completion | TINYINT UNSIGNED | NO | 0 | never recomputed |
| created_at, updated_at | TIMESTAMP | YES | NULL | |

### 1.3 employer_profiles

Purpose: employer-specific profile data (1:1 with users).

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| user_id | BIGINT UNSIGNED | NO | — | UNIQUE, FK users(id) CASCADE |
| company_name | VARCHAR(255) | YES | NULL | |
| company_website | VARCHAR(255) | YES | NULL | request max 2048 |
| company_description | TEXT | YES | NULL | |
| industry | VARCHAR(255) | YES | NULL | |
| country | VARCHAR(100) | YES | NULL | |
| company_logo | VARCHAR(255) | YES | NULL | request max 2048 |
| created_at, updated_at | TIMESTAMP | YES | NULL | |

### 1.4 devices

Purpose: tester devices used for applications.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| user_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE, INDEX |
| type | VARCHAR(255) | NO | — | android/ios/desktop/tablet (unvalidated enum) |
| model | VARCHAR(255) | NO | — | |
| os_version | VARCHAR(255) | NO | — | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |

### 1.5 wallets

Purpose: per-user balances in integer poisha.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| user_id | BIGINT UNSIGNED | NO | — | UNIQUE, FK users(id) CASCADE |
| available_balance | BIGINT UNSIGNED | NO | 0 | poisha; no DB CHECK on MariaDB |
| pending_balance | BIGINT UNSIGNED | NO | 0 | escrow + withdrawal holds combined |
| currency | VARCHAR(3) | NO | 'BDT' | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |

### 1.6 ledger_entries

Purpose: immutable double-entry ledger of every balance movement.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| wallet_id | BIGINT UNSIGNED | NO | — | FK wallets(id) CASCADE, INDEX |
| type | VARCHAR(255) | NO | — | LedgerEntryType enum |
| amount | BIGINT UNSIGNED | NO | — | poisha |
| direction | VARCHAR(255) | NO | — | credit/debit |
| reference_type | VARCHAR(255) | YES | NULL | morph |
| reference_id | BIGINT UNSIGNED | YES | NULL | morph |
| idempotency_key | VARCHAR(255) | NO | — | UNIQUE |
| balance_after | BIGINT UNSIGNED | NO | — | balance after operation |
| description | TEXT | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(reference_type,reference_id) |

### 1.7 projects

Purpose: employer-created testing projects.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| owner_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE, INDEX |
| title | VARCHAR(255) | NO | — | |
| description | TEXT | NO | — | |
| category | VARCHAR(255) | YES | NULL | free text |
| requirements | TEXT | YES | NULL | |
| reward_per_tester | BIGINT UNSIGNED | NO | 0 | poisha |
| max_testers | INT UNSIGNED | NO | 1 | |
| budget | BIGINT UNSIGNED | NO | 0 | poisha = reward*max_testers |
| duration_days | INT UNSIGNED | YES | NULL | forced 14 on create |
| status | VARCHAR(255) | NO | 'draft' | ProjectStatus enum |
| moderation_status | VARCHAR(255) | YES | NULL | approved/rejected |
| moderation_notes | TEXT | YES | NULL | |
| approved_by | BIGINT UNSIGNED | YES | NULL | FK users(id) SET NULL |
| approved_at | TIMESTAMP | YES | NULL | |
| funded_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(status,created_at), INDEX(category,status) |

### 1.8 applications

Purpose: tester applications to active projects.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| project_id | BIGINT UNSIGNED | NO | — | FK projects(id) CASCADE, INDEX |
| tester_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE, INDEX |
| device_id | BIGINT UNSIGNED | YES | NULL | FK devices(id) SET NULL, INDEX |
| message | TEXT | YES | NULL | |
| status | VARCHAR(255) | NO | 'pending' | ApplicationStatus enum |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | UNIQUE(project_id,tester_id), INDEX(project_id,status) |

### 1.9 assignments

Purpose: accepted tester engagements (14-day testing).

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| project_id | BIGINT UNSIGNED | NO | — | FK projects(id) CASCADE |
| tester_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE |
| application_id | BIGINT UNSIGNED | YES | NULL | FK applications(id) CASCADE |
| status | VARCHAR(255) | NO | 'accepted' | AssignmentStatus enum |
| start_date | TIMESTAMP | YES | NULL | |
| end_date | TIMESTAMP | YES | NULL | |
| completed_at | TIMESTAMP | YES | NULL | |
| approved_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | UNIQUE(project_id,tester_id), INDEX(project_id,status), INDEX(tester_id), INDEX(application_id) |

### 1.10 assignment_days

Purpose: 14 daily submission/review rows per assignment.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| assignment_id | BIGINT UNSIGNED | NO | — | FK assignments(id) CASCADE |
| day_number | TINYINT UNSIGNED | NO | — | 1..14 (app-enforced) |
| scheduled_date | DATE | YES | NULL | |
| status | VARCHAR(255) | NO | 'pending' | AssignmentDayStatus enum |
| screenshot_path | VARCHAR(255) | YES | NULL | public disk path |
| feedback | TEXT | YES | NULL | |
| reviewed_by | BIGINT UNSIGNED | YES | NULL | FK users(id) SET NULL |
| reviewed_at | TIMESTAMP | YES | NULL | |
| review_feedback | TEXT | YES | NULL | |
| submitted_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | UNIQUE(assignment_id,day_number) |

### 1.11 bug_reports

Purpose: bugs reported by testers during assignment.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| assignment_id | BIGINT UNSIGNED | NO | — | FK assignments(id) CASCADE |
| tester_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE |
| title | VARCHAR(255) | NO | — | |
| description | TEXT | NO | — | |
| severity | VARCHAR(255) | NO | 'low' | BugSeverity enum |
| steps_to_reproduce | TEXT | YES | NULL | |
| evidence_path | VARCHAR(255) | YES | NULL | |
| status | VARCHAR(255) | NO | 'open' | BugStatus enum; frontend expects 'reported' |
| reviewed_by | BIGINT UNSIGNED | YES | NULL | FK users(id) SET NULL |
| reviewed_at | TIMESTAMP | YES | NULL | |
| review_comment | TEXT | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(assignment_id,status), INDEX(tester_id,created_at), INDEX(reviewed_by) |

### 1.12 payments

Purpose: SSLCommerz project-funding payment records.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| project_id | BIGINT UNSIGNED | NO | — | FK projects(id) CASCADE |
| user_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE |
| tran_id | VARCHAR(255) | NO | — | UNIQUE |
| val_id | VARCHAR(255) | YES | NULL | |
| amount | BIGINT UNSIGNED | NO | — | poisha |
| currency | VARCHAR(3) | NO | 'BDT' | |
| status | VARCHAR(255) | NO | 'pending' | PaymentStatus enum |
| raw_payload | LONGTEXT (JSON) | YES | NULL | |
| bank_tran_id | VARCHAR(255) | YES | NULL | |
| card_type | VARCHAR(255) | YES | NULL | |
| card_brand | VARCHAR(255) | YES | NULL | |
| error_message | TEXT | YES | NULL | |
| validated_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(project_id), INDEX(user_id) |

### 1.13 withdrawals

Purpose: user payout requests.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| user_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE |
| amount | BIGINT UNSIGNED | NO | — | poisha, min 50000 in validation |
| payout_method | VARCHAR(255) | NO | — | WithdrawalMethod enum |
| account_details | LONGTEXT (JSON) | NO | — | object |
| status | VARCHAR(255) | NO | 'requested' | WithdrawalStatus enum |
| txn_reference | VARCHAR(255) | YES | NULL | |
| processed_by | BIGINT UNSIGNED | YES | NULL | FK users(id) SET NULL |
| processed_at | TIMESTAMP | YES | NULL | |
| rejection_reason | TEXT | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(user_id,status), INDEX(status,created_at), INDEX(processed_by) |

### 1.14 rewards

Purpose: tester reward per assignment with commission split.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| assignment_id | BIGINT UNSIGNED | NO | — | UNIQUE, FK assignments(id) CASCADE |
| user_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE |
| amount | BIGINT UNSIGNED | NO | — | poisha |
| status | VARCHAR(255) | NO | 'pending' | RewardStatus enum |
| platform_fee | BIGINT UNSIGNED | YES | NULL | poisha |
| net_amount | BIGINT UNSIGNED | YES | NULL | poisha |
| released_by | BIGINT UNSIGNED | YES | NULL | FK users(id) SET NULL |
| released_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(user_id,status), INDEX(released_by) |

### 1.15 disputes

Purpose: dispute records and admin resolutions.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| project_id | BIGINT UNSIGNED | NO | — | FK projects(id) CASCADE |
| assignment_id | BIGINT UNSIGNED | YES | NULL | FK assignments(id) SET NULL |
| opened_by | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE |
| reason | VARCHAR(255) | NO | — | |
| description | TEXT | NO | — | |
| evidence_path | VARCHAR(255) | YES | NULL | |
| status | VARCHAR(255) | NO | 'open' | DisputeStatus enum |
| freeze_reward | TINYINT(1) | NO | 0 | |
| resolution | VARCHAR(255) | YES | NULL | DisputeResolution enum |
| resolution_notes | TEXT | YES | NULL | |
| resolved_by | BIGINT UNSIGNED | YES | NULL | FK users(id) SET NULL |
| resolved_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(project_id), INDEX(opened_by), INDEX(resolved_by), INDEX(assignment_id,status), INDEX(status,created_at) |

### 1.16 reviews

Purpose: owner reviews of tester after assignment approval.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| assignment_id | BIGINT UNSIGNED | NO | — | FK assignments(id) CASCADE |
| reviewer_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE |
| reviewee_id | BIGINT UNSIGNED | NO | — | FK users(id) CASCADE |
| rating | TINYINT UNSIGNED | NO | — | 1..5 (app) |
| comment | TEXT | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | UNIQUE(assignment_id,reviewer_id), INDEX(reviewee_id,created_at), INDEX(reviewer_id) |

### 1.17 audit_logs

Purpose: admin action audit trail.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| actor_id | BIGINT UNSIGNED | NO | — | FK users(id) RESTRICT |
| target_id | BIGINT UNSIGNED | NO | — | FK users(id) RESTRICT |
| action | VARCHAR(255) | NO | — | e.g. account.suspend |
| metadata | LONGTEXT (JSON) | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(actor_id,created_at), INDEX(target_id,created_at), INDEX(action,created_at) |

### 1.18 webhook_events

Purpose: gateway webhook deduplication/audit.

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| event_id | VARCHAR(255) | NO | — | UNIQUE |
| gateway | VARCHAR(255) | NO | — | sslcommerz |
| event_type | VARCHAR(255) | NO | — | ipn/success_callback/etc |
| payload | LONGTEXT (JSON) | NO | — | |
| status | VARCHAR(255) | NO | 'received' | |
| error_message | TEXT | YES | NULL | |
| processed_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(gateway,status), INDEX(created_at,status) |

### 1.19 notifications

Purpose: Laravel database notifications (UUID).

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | CHAR(36) | NO | — | PK |
| type | VARCHAR(255) | NO | — | |
| notifiable_type | VARCHAR(255) | NO | — | morph |
| notifiable_id | BIGINT UNSIGNED | NO | — | morph |
| data | TEXT | NO | — | JSON string |
| read_at | TIMESTAMP | YES | NULL | |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(notifiable_type,notifiable_id) |

### 1.20 personal_access_tokens (Sanctum)

| Column | Type | Null | Default | Constraints |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | NO | AUTO | PK |
| tokenable_type | VARCHAR(255) | NO | — | |
| tokenable_id | BIGINT UNSIGNED | NO | — | |
| name | TEXT | NO | — | auth_token / web-session |
| token | VARCHAR(64) | NO | — | UNIQUE (hashed) |
| abilities | TEXT | YES | NULL | ["*"] |
| last_used_at | TIMESTAMP | YES | NULL | |
| expires_at | TIMESTAMP | YES | NULL | INDEX |
| created_at, updated_at | TIMESTAMP | YES | NULL | |
| — | — | — | — | INDEX(tokenable_type,tokenable_id) |

## 2. Framework Tables

| Table | Key columns | Purpose |
|---|---|---|
| migrations | id, migration, batch | Laravel migration state (15 rows) |
| password_reset_tokens | email PK, token, created_at | Password reset broker (1 row) |
| sessions | id PK, user_id, ip_address, user_agent, payload, last_activity | Session driver (0 rows; file driver active) |
| cache | key PK, value, expiration | Cache store (0 rows; file store active) |
| cache_locks | key PK, owner, expiration | Cache locks |
| jobs | id, queue, payload, attempts, reserved_at, available_at, created_at | Queue (sync active) |
| job_batches | id PK, name, total_jobs, pending_jobs, failed_jobs, failed_job_ids, options, cancelled_at, created_at, finished_at | Batches |
| failed_jobs | id, uuid UNIQUE, connection, queue, payload, exception, failed_at | Failed jobs |

## 3. Legacy Tables (30, all 0 rows)

### 3.1 Renamed conflict tables (`legacy_*`)

| Table | Origin | Key columns | Dependencies |
|---|---|---|---|
| legacy_jobs | jobs | client_id, category_id, title, description, budget_type, budget_min, budget_max, experience_level, duration, visibility, status, published_at, expires_at, proposals_count | FK client→users; category→categories; referenced by contracts, conversations, job_questions, job_skills, proposals, saved_jobs |
| legacy_wallets | wallets | user_id UNIQUE, currency, available, pending, total_earned, total_spent | FK user→users; referenced by ledger_transactions |
| legacy_notifications | notifications | id char(36), notifiable_type/id, data, read_at | idx idx_notif_owner |
| legacy_audit_logs | audit_logs | user_id, action, subject_type, subject_id, meta, ip_address | FK user→users |
| legacy_disputes | disputes | contract_id, milestone_id, opened_by, against_user_id, reason, freeze_escrow, status, resolution, resolution_note, client_share | FK contract→contracts, milestone→milestones, users; referenced by dispute_messages |
| legacy_payments | payments | user_id, purpose, milestone_id, tran_id UNIQUE, val_id, amount decimal, status, gateway_payload, paid_at | FK user→users, milestone→milestones |
| legacy_reviews | reviews | contract_id, reviewer_id, reviewee_id, rating, comment | FK contract→contracts, users; UNIQUE(contract_id,reviewer_id) |
| legacy_withdrawals | withdrawals | user_id, payout_method_id, amount decimal, status, txn_reference, admin_note, processed_by | FK user→users, payout_methods |

### 3.2 Unconverted legacy tables

| Table | Key columns | Notes |
|---|---|---|
| attachments | uploaded_by, attachable_type/id, path, original_name, mime_type, size_bytes | FK uploaded_by→users; polymorphic attachments |
| categories | parent_id, name, slug UNIQUE, is_active | FK parent→categories |
| contracts | job_id, proposal_id UNIQUE, client_id, freelancer_id, title, total_amount decimal, platform_fee_percent, status, start/end/completed | FK job→legacy_jobs, proposal→proposals, users |
| conversation_participants | conversation_id, user_id (PK), last_read_at | FK conversations, users |
| conversations | job_id, contract_id, last_message_at | FK legacy_jobs, contracts |
| dispute_messages | dispute_id, user_id, body, is_internal | FK legacy_disputes, users |
| escrow_holds | milestone_id UNIQUE, contract_id, amount, fee_amount, status, released_at | FK milestones, contracts |
| job_questions | job_id, question | FK legacy_jobs |
| job_skills | job_id, skill_id (PK), skill_id FK | FK legacy_jobs, skills |
| ledger_transactions | wallet_id, type, direction, amount decimal, balance_after, reference_type/id, idempotency_key UNIQUE, description | FK legacy_wallets |
| messages | conversation_id, sender_id, body | FK conversations, users |
| milestone_submissions | milestone_id, submitted_by, message, status, review_note, reviewed_at | FK milestones, users |
| milestones | contract_id, position, title, description, amount decimal, due_date, status, funded/approved/released_at | FK contracts; UNIQUE(contract_id,position) |
| payout_methods | user_id, type, account_name, account_number, bank_name, is_default | FK users |
| portfolio_items | user_id, title, description, url, image_path | FK users |
| profiles | user_id PK, headline, bio, avatar, hourly_rate, availability, experience_years, company_name, rating_avg, rating_count, completed_contracts | FK users |
| proposals | job_id, freelancer_id, cover_letter, bid_amount, estimated_days, status, answers | FK legacy_jobs, users; UNIQUE(job_id,freelancer_id) |
| reports | reporter_id, target_type, target_id, reason, status | FK users; polymorphic target |
| saved_jobs | user_id, job_id (PK), created_at | FK users, legacy_jobs |
| skills | name UNIQUE, slug UNIQUE | |
| user_skills | user_id, skill_id (PK), level | FK users, skills |
| verifications | user_id, type, document_path, status, reviewed_by, reviewed_at, note | FK users |

## 4. Column Naming Conventions Observed

- Money: integer `bigint unsigned` in poisha (1 BDT = 100 poisha); legacy decimal(14,2)/(12,2) in `legacy_*`.
- Status columns: VARCHAR(255) in Laravel tables (app enum casts), ENUM in legacy tables.
- Timestamps: nullable `created_at`/`updated_at` (Laravel standard).
- Foreign keys: `<entity>_id` with `*_foreign` constraints.
- Polymorphic: `reference_type`/`reference_id` (ledger_entries), `notifiable_type`/`notifiable_id` (notifications).
- JSON: stored as `longtext` with JSON check on MariaDB (`users.skills`, `payments.raw_payload`, `withdrawals.account_details`, `audit_logs.metadata`, `webhook_events.payload`).
