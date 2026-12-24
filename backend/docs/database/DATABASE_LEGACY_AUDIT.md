# MicroJob — Legacy Database Audit

> Inspection of the 30 legacy tables (8 renamed `legacy_*` + 22 unconverted) in `microjob`. All are **0 rows**. No deletion performed; recommendations only. Read-only analysis.

## 1. Origin

The `microjob` database was imported from an unrelated legacy freelancing SQL dump (original `microjob.sql`) that used a job/proposal/contract/milestone model. The Laravel app uses a project/application/assignment/reward model. A reconciliation migration (`0000_01_01_000000_reconcile_legacy_microjob_schema.php`) renamed 8 conflicting tables to `legacy_*` and normalized `users`. The 22 non-conflicting legacy tables were left in place.

Backup before reconciliation: `storage/app/private/backups/microjob_pre_reconcile_20261224_213707.sql`.

## 2. Summary

| Metric | Count |
|---|---:|
| Legacy tables total | 30 |
| Renamed `legacy_*` | 8 |
| Unconverted legacy | 22 |
| Legacy rows total | 0 |
| Legacy FKs | 86 total (many between legacy tables) |
| Code references to legacy tables | **0** (verified by grep over app/routes/database seeders/tests/views/js; matches were unrelated words like "skills" JSON, "profiles" model) |
| Legacy models | **0** |
| Legacy endpoints | **0** |
| Legacy migrations | none (tables predate Laravel migrations) |

## 3. Table-by-Table Audit

### 3.1 Renamed conflict tables (`legacy_*`)

| Table | Rows | FK dependencies | Code refs | Historical value | Recommendation |
|---|---:|---|---:|---|---|
| legacy_jobs | 0 | FK client→users, category→categories; referenced by contracts, conversations, job_questions, job_skills, proposals, saved_jobs | 0 | Legacy job posts | **ARCHIVE then REMOVE** after backup |
| legacy_wallets | 0 | FK user→users; referenced by ledger_transactions | 0 | Legacy decimal wallets | **ARCHIVE then REMOVE** |
| legacy_notifications | 0 | none | 0 | Legacy notifications | **ARCHIVE then REMOVE** |
| legacy_audit_logs | 0 | FK user→users | 0 | Legacy audit | **ARCHIVE then REMOVE** |
| legacy_disputes | 0 | FK contract→contracts, milestone→milestones, users; referenced by dispute_messages | 0 | Legacy contract disputes | **ARCHIVE then REMOVE** |
| legacy_payments | 0 | FK user→users, milestone→milestones | 0 | Legacy milestone payments | **ARCHIVE then REMOVE** |
| legacy_reviews | 0 | FK contract→contracts, users | 0 | Legacy contract reviews | **ARCHIVE then REMOVE** |
| legacy_withdrawals | 0 | FK user→users, payout_methods | 0 | Legacy withdrawals | **ARCHIVE then REMOVE** |

### 3.2 Unconverted legacy tables

| Table | Rows | Key columns | FK dependencies | Code refs | Potential adoption | Recommendation |
|---|---:|---|---|---:|---|---|
| attachments | 0 | uploaded_by, attachable_type/id, path, original_name, mime_type, size_bytes | FK uploaded_by→users | 0 | Polymorphic attachments (current app stores path columns) | **KEEP (optional)** — reusable if multi-file attachments needed; otherwise ARCHIVE/REMOVE |
| categories | 0 | parent_id, name, slug, is_active | FK parent→categories | 0 | Project categories (currently free text) | **KEEP (optional)** — adopt if category management planned |
| contracts | 0 | job_id, proposal_id, client_id, freelancer_id, total_amount, platform_fee_percent, status | FK legacy_jobs, proposals, users | 0 | Replaced by `assignments` | **ARCHIVE then REMOVE** |
| conversation_participants | 0 | conversation_id, user_id, last_read_at | FK conversations, users | 0 | Messaging (not implemented) | **KEEP (optional)** if messaging planned; else ARCHIVE/REMOVE |
| conversations | 0 | job_id, contract_id, last_message_at | FK legacy_jobs, contracts | 0 | Messaging | **KEEP (optional)** if messaging planned |
| dispute_messages | 0 | dispute_id, user_id, body, is_internal | FK legacy_disputes, users | 0 | Dispute thread (current disputes single description) | **KEEP (optional)** if dispute chat planned |
| escrow_holds | 0 | milestone_id, contract_id, amount, fee_amount, status, released_at | FK milestones, contracts | 0 | Replaced by wallet pending/ledger | **ARCHIVE then REMOVE** |
| job_questions | 0 | job_id, question | FK legacy_jobs | 0 | Not applicable | **ARCHIVE then REMOVE** |
| job_skills | 0 | job_id, skill_id | FK legacy_jobs, skills | 0 | Project skills (not implemented) | **ARCHIVE then REMOVE** |
| ledger_transactions | 0 | wallet_id, type, direction, amount, balance_after, reference_type/id, idempotency_key, description | FK legacy_wallets | 0 | Replaced by `ledger_entries` | **ARCHIVE then REMOVE** |
| messages | 0 | conversation_id, sender_id, body | FK conversations, users | 0 | Messaging | **KEEP (optional)** if messaging planned |
| milestone_submissions | 0 | milestone_id, submitted_by, message, status, review_note, reviewed_at | FK milestones, users | 0 | Replaced by assignment_days | **ARCHIVE then REMOVE** |
| milestones | 0 | contract_id, position, title, description, amount, due_date, status, funded/approved/released_at | FK contracts | 0 | Replaced by assignment_days/rewards | **ARCHIVE then REMOVE** |
| payout_methods | 0 | user_id, type, account_name, account_number, bank_name, is_default | FK users | 0 | Saved payout methods (current withdrawals store JSON) | **KEEP (optional)** if saved methods planned |
| portfolio_items | 0 | user_id, title, description, url, image_path | FK users | 0 | Worker portfolio (not implemented) | **KEEP (optional)** if portfolio planned |
| profiles | 0 | user_id PK, headline, bio, avatar, hourly_rate, availability, experience_years, company_name, rating_avg, rating_count, completed_contracts | FK users | 0 | Replaced by worker_profiles/employer_profiles | **ARCHIVE then REMOVE** |
| proposals | 0 | job_id, freelancer_id, cover_letter, bid_amount, estimated_days, status, answers | FK legacy_jobs, users | 0 | Replaced by `applications` | **ARCHIVE then REMOVE** |
| reports | 0 | reporter_id, target_type, target_id, reason, status | FK users | 0 | Moderation reports (not implemented) | **KEEP (optional)** if user reporting planned |
| saved_jobs | 0 | user_id, job_id, created_at | FK users, legacy_jobs | 0 | Saved/bookmarked projects (not implemented) | **KEEP (optional)** if bookmarks planned |
| skills | 0 | name, slug | none | 0 | Skills catalog (currently JSON) | **KEEP (optional)** if skills normalized |
| user_skills | 0 | user_id, skill_id, level | FK users, skills | 0 | Skills normalization | **KEEP (optional)** with skills |
| verifications | 0 | user_id, type, document_path, status, reviewed_by, reviewed_at, note | FK users | 0 | KYC/verification (not implemented) | **KEEP (optional)** if KYC planned |

## 4. Dependency Graph (legacy)

```
categories ──< legacy_jobs ──< proposals ──< contracts ──< milestones ──< escrow_holds
                  │                            │  │            │
                  ├──< job_questions           │  │            └──< milestone_submissions
                  ├──< job_skills >── skills   │  └──< legacy_disputes ──< dispute_messages
                  ├──< conversations            │            │
                  │      └──< messages          │            └──< legacy_payments
                  └──< saved_jobs               └──< legacy_reviews
users ──< legacy_wallets ──< ledger_transactions
users ──< legacy_withdrawals >── payout_methods
users ──< attachments, profiles, portfolio_items, reports, verifications, user_skills
```

## 5. Safe Cleanup Plan (not executed; requires approval)

### Phase 0 — Verification (read-only)
1. Confirm all legacy tables have 0 rows.
2. Confirm no code/route/model references (grep).
3. Re-run backup: `mysqldump` full database to `storage/app/private/backups/`.

### Phase 1 — Archive
1. Export legacy tables to SQL archive (`--tables legacy_* contracts milestones ...`) stored outside the live DB.
2. Record archive location and checksum in a docs note.

### Phase 2 — Drop with guarded migration (reversible via backup/archive)
1. Create a new migration that:
   - For each legacy table: checks `Schema::hasTable()` and `DB::table($t)->count() === 0`, otherwise throws `RuntimeException` and aborts.
   - Drops in dependency order (children first):
     - Batch A (renamed conflicts): `dispute_messages`, `legacy_disputes`, `legacy_reviews`, `legacy_payments`, `legacy_withdrawals`, `ledger_transactions`, `escrow_holds`, `milestone_submissions`, `milestones`, `contracts`, `conversations`, `conversation_participants`, `messages`, `proposals`, `job_questions`, `job_skills`, `saved_jobs`, `conversations`, `legacy_jobs`, `legacy_wallets`, `legacy_notifications`, `legacy_audit_logs`, `attachments`, `categories`, `profiles`, `payout_methods`, `portfolio_items`, `reports`, `skills`, `user_skills`, `verifications`.
     - For optional-keep tables (`attachments`, `categories`, `conversation_participants`, `conversations`, `dispute_messages`, `messages`, `payout_methods`, `portfolio_items`, `reports`, `saved_jobs`, `skills`, `user_skills`, `verifications`), drop only if the product decides not to adopt them.
   - `down()` cannot restore dropped tables; therefore rely on the pre-migration backup. Alternatively, rename to `archive_<table>` instead of dropping (safer, reversible, no data loss).
2. **Preferred reversible approach**: `Schema::rename($table, 'archive_'.$table)` in a guarded migration; `down()` renames back. Data stays in DB but is clearly out of the app namespace. Later a separate confirmed migration drops `archive_*`.

### Phase 3 — Legacy user columns
- `users.phone`, `suspended_at`, `last_login_at`, `deleted_at` are unused. Options:
  - **KEEP** `deleted_at` if implementing `SoftDeletes` (recommended).
  - **DROP** `phone`, `suspended_at`, `last_login_at` in a guarded migration only after confirming no external integration uses them. Or leave them (harmless, nullable).
- Recommendation: keep columns; they are nullable and cost little. Only drop if schema hygiene is required.

### Phase 4 — Drop `legacy_*` FKs before rename/drop
- Because `legacy_*` tables reference `users` and other legacy tables, dropping child-first with `SET FOREIGN_KEY_CHECKS=0` is one option but discouraged; instead drop tables in dependency order or drop FKs first via `ALTER TABLE ... DROP FOREIGN KEY`.

## 6. Risks of Cleanup

| Risk | Mitigation |
|---|---|
| Dropping a table still referenced by a legacy FK | Drop child tables first / drop FKs; verify with `information_schema.KEY_COLUMN_USAGE` |
| Hidden external tooling using legacy tables | Confirm with product; grep shows no in-repo usage; backup first |
| Re-running migrations after rename | Migration must be idempotent (`hasTable` checks) |
| Rollback after drop | Impossible without backup; prefer rename-to-archive |
| `legacy_jobs` FK from `contracts` etc. | Dependency order or drop FKs first |

## 7. Recommendation Summary

| Disposition | Tables |
|---|---|
| **REMOVE (archive→rename→later drop)** | legacy_jobs, legacy_wallets, legacy_notifications, legacy_audit_logs, legacy_disputes, legacy_payments, legacy_reviews, legacy_withdrawals, contracts, escrow_holds, job_questions, job_skills, ledger_transactions, milestone_submissions, milestones, profiles, proposals |
| **KEEP (optional future adoption)** | categories, skills, user_skills, attachments, payout_methods, portfolio_items, verifications, reports, saved_jobs, conversations, conversation_participants, messages, dispute_messages |
| **KEEP columns** | users.deleted_at (for SoftDeletes); optionally keep phone/suspended_at/last_login_at |
| **No action now** | Do not delete anything until explicit approval and fresh backup |
