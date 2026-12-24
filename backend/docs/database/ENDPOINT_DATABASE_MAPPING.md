# MicroJob — Endpoint ↔ Database Mapping

> Derived from actual controller/model/request code and live MySQL schema inspection. Read-only analysis.

## 1. Master Mapping Table

`R`=SELECT, `I`=INSERT, `U`=UPDATE, `D`=DELETE, `T`=transaction, `COUNT`=aggregate.

| # | Endpoint | Controller@method | Models | Tables | Ops |
|---:|---|---|---|---|---|
| 1 | POST `/api/v1/auth/register` | Api\V1\AuthController@register | User, Wallet, WorkerProfile, PersonalAccessToken | users, worker_profiles, wallets, personal_access_tokens | I (T) |
| 2 | POST `/api/v1/auth/register/worker` | @registerWorker | same | same | I (T) |
| 3 | POST `/api/v1/auth/register/employer` | @registerEmployer | User, Wallet, EmployerProfile | users, employer_profiles, wallets, personal_access_tokens | I (T) |
| 4 | POST `/api/v1/auth/login` | @login | User, PersonalAccessToken | users, personal_access_tokens | R, I |
| 5 | POST `/api/v1/auth/login/worker` | @loginWorker | same | same | R, I |
| 6 | POST `/api/v1/auth/login/employer` | @loginEmployer | same | same | R, I |
| 7 | POST `/api/v1/auth/logout` | @logout | PersonalAccessToken | personal_access_tokens | D |
| 8 | POST `/api/v1/auth/forgot-password` | @forgotPassword | User, PasswordResetToken | users, password_reset_tokens | R, I/U |
| 9 | POST `/api/v1/auth/reset-password` | @resetPassword | User, PasswordResetToken | password_reset_tokens, users | R, D, U |
| 10 | GET `/api/v1/me` | ProfileController@me | User, Device, Wallet, WorkerProfile, EmployerProfile, Notification | users, devices, wallets, worker_profiles, employer_profiles, notifications | R, COUNT |
| 11 | PATCH `/api/v1/me` | @update | User, WorkerProfile, EmployerProfile | users, worker_profiles, employer_profiles | U, I |
| 12 | GET `/api/v1/me/devices` | DeviceController@index | Device | devices | R |
| 13 | POST `/api/v1/me/devices` | @store | Device | devices | I |
| 14 | DELETE `/api/v1/me/devices/{device}` | @destroy | Device | devices | R, D |
| 15 | GET `/api/v1/projects` | ProjectController@index | Project, User, Application, Assignment | projects, users, applications, assignments | R, COUNT |
| 16 | GET `/api/v1/projects/mine` | @mine | Project | projects | R |
| 17 | POST `/api/v1/projects` | @store | Project | projects | I |
| 18 | GET `/api/v1/projects/{project}` | @show | Project, User | projects, users | R |
| 19 | PATCH `/api/v1/projects/{project}` | @update | Project | projects | U |
| 20 | POST `/api/v1/projects/{project}/submit` | @submit | Project | projects | U |
| 21 | POST `/api/v1/projects/{project}/cancel` | @cancel | Project | projects | U |
| 22 | POST `/api/v1/projects/{project}/fund` | PaymentController@fund | Project, Payment | payments | I |
| 23 | GET `/api/v1/projects/{project}/applicants` | ProjectController@applicants | Project, Application, User, Device | applications, users, devices | R |
| 24 | POST `/api/v1/projects/{project}/apply` | ApplicationController@apply | Project, Application, Assignment | projects, applications, assignments | R, I |
| 25 | GET `/api/v1/applications/mine` | @mine | Application, Project, User, Device | applications, projects, users, devices | R |
| 26 | POST `/api/v1/applications/{application}/accept` | @accept | Application, Project, Assignment, AssignmentDay | projects, applications, assignments, assignment_days | R(T lock), U, I (T) |
| 27 | POST `/api/v1/applications/{application}/reject` | @reject | Application | applications | U |
| 28 | POST `/api/v1/applications/{application}/withdraw` | @withdraw | Application | applications | U |
| 29 | GET `/api/v1/assignments/mine` | AssignmentController@mine | Assignment, Project, User, AssignmentDay | assignments, projects, users, assignment_days | R |
| 30 | GET `/api/v1/assignments/{assignment}` | @show | Assignment, Project, User, AssignmentDay, BugReport | assignments, projects, users, assignment_days, bug_reports | R |
| 31 | POST `/api/v1/assignments/{assignment}/start` | @start | Assignment, AssignmentDay | assignments, assignment_days | U (T) |
| 32 | POST `/api/v1/assignments/{assignment}/days/{day}/submit` | @submitDay | Assignment, AssignmentDay | assignment_days | R, U |
| 33 | POST `/api/v1/assignments/{assignment}/days/{day}/review` | @reviewDay | Assignment, AssignmentDay | assignment_days | R, U |
| 34 | POST `/api/v1/assignments/{assignment}/complete` | @complete | Assignment, AssignmentDay, Reward, Project | assignments, assignment_days, rewards, projects | R, U, I (T) |
| 35 | POST `/api/v1/assignments/{assignment}/approve` | @approve | Assignment, Reward | assignments, rewards | U (T) |
| 36 | GET `/api/v1/assignments/{assignment}/bugs` | @bugs | Assignment, BugReport, User | bug_reports, users | R |
| 37 | POST `/api/v1/assignments/{assignment}/bugs` | @storeBug | Assignment, BugReport | bug_reports | I |
| 38 | POST `/api/v1/bugs/{bug}/review` | BugController@review | BugReport, Assignment, Project | bug_reports, assignments, projects | R, U |
| 39 | GET `/api/v1/wallet` | WalletController@show | Wallet, LedgerEntry | wallets, ledger_entries | R, I(firstOrCreate), SUM |
| 40 | GET `/api/v1/wallet/transactions` | @transactions | Wallet, LedgerEntry | wallets, ledger_entries | R |
| 41 | POST `/api/v1/withdrawals` | WithdrawalController@store | Wallet, Withdrawal, LedgerEntry | wallets, withdrawals, ledger_entries | R, I, U (T) |
| 42 | GET `/api/v1/withdrawals/mine` | @mine | Withdrawal | withdrawals | R |
| 43 | GET `/api/v1/notifications` | NotificationController@index | User (Notifiable) | notifications | R |
| 44 | PATCH `/api/v1/notifications/{id}/read` | @markAsRead | User | notifications | R, U |
| 45 | POST `/api/v1/notifications/read-all` | @markAllAsRead | User | notifications | U |
| 46 | POST `/api/v1/reviews` | ReviewController@store | Review, Assignment, Project | reviews, assignments, projects | R, I |
| 47 | POST `/api/v1/disputes` | DisputeController@store | Dispute, Project, Assignment, Reward | disputes, projects, assignments, rewards | R, I, U (T) |
| 48 | GET `/api/v1/disputes/mine` | @mine | Dispute, Project, Assignment | disputes, projects, assignments | R |
| 49 | GET `/api/v1/admin/stats` | Admin\AdminController@stats | User, Project, Dispute, Withdrawal, Wallet | users, projects, disputes, withdrawals, wallets | COUNT, SUM |
| 50 | GET `/api/v1/admin/projects` | @projects | Project, User | projects, users | R |
| 51 | POST `/api/v1/admin/projects/{project}/approve` | @approveProject | Project | projects | U |
| 52 | GET `/api/v1/admin/users` | @users | User, Wallet, Notification | users, wallets, notifications | R, COUNT |
| 53 | POST `/api/v1/admin/users/{user}/suspend` | @suspendUser | User, AuditLog, PersonalAccessToken | users, audit_logs, personal_access_tokens | U, I, D (T) |
| 54 | GET `/api/v1/admin/audit-logs` | @auditLogs | AuditLog, User | audit_logs, users | R |
| 55 | GET `/api/v1/admin/disputes` | Admin\DisputeController@index | Dispute, Project, Assignment, User | disputes, projects, assignments, users | R |
| 56 | POST `/api/v1/admin/disputes/{dispute}/resolve` | @resolve | Dispute, Reward | disputes, rewards | U (T) |
| 57 | GET `/api/v1/admin/rewards` | Admin\RewardController@index | Reward, User, Assignment, Project | rewards, users, assignments, projects | R |
| 58 | POST `/api/v1/admin/rewards/{reward}/release` | @release | Reward, Dispute, Wallet, LedgerEntry | rewards, disputes, wallets, ledger_entries | R, U, I (T) |
| 59 | GET `/api/v1/admin/withdrawals` | Admin\WithdrawalController@index | Withdrawal, User | withdrawals, users | R |
| 60 | POST `/api/v1/admin/withdrawals/{withdrawal}/process` | @process | Withdrawal, Wallet, LedgerEntry | withdrawals, wallets, ledger_entries | R, U, I (T) |
| 61 | POST `/api/v1/webhooks/sslcommerz` | PaymentController@webhookSuccess | Payment, WebhookEvent, Project, Wallet, LedgerEntry | webhook_events, payments, projects, wallets, ledger_entries | I, R(T lock), U, I (T) |
| 62 | GET\|POST `/api/v1/webhooks/sslcommerz/success` | @webhookSuccess | same | same | same |
| 63 | GET\|POST `/api/v1/webhooks/sslcommerz/fail` | @webhookFail | Payment, WebhookEvent | payments, webhook_events | I, U (T) |
| 64 | GET\|POST `/api/v1/webhooks/sslcommerz/cancel` | @webhookCancel | Payment, WebhookEvent | payments, webhook_events | I, U (T) |
| 65 | POST `/api/v1/webhooks/sslcommerz/ipn` | @webhookIpn | same as 61 | same | same |
| W3/W5/W7 | POST `/login*` (web) | Web\AuthController | User, PersonalAccessToken | users, personal_access_tokens | R, I |
| W9/W11/W13 | POST `/register*` (web) | Web\AuthController | User, Wallet, Worker/EmployerProfile | users, worker_profiles/employer_profiles, wallets, personal_access_tokens | I (T) |
| W15/W17 | POST `/forgot-password`, `/reset-password` | Web\PasswordResetController | User, PasswordResetToken | users, password_reset_tokens | R, I/U, D |
| W18 | POST `/logout` | Web\AuthController | PersonalAccessToken | personal_access_tokens | D |

---

## 2. Tables Used by Multiple Endpoints (fan-in)

| Table | Endpoint count | Endpoints (sample) | Risk |
|---|---:|---|---|
| `users` | 24 | auth, profile, projects, applications, assignments, reviews, disputes, admin, web auth | High — central identity |
| `wallets` | 9 | registration, wallet, withdrawal, reward release, payment webhook, admin stats | High — money |
| `ledger_entries` | 5 | wallet, withdrawal, reward release, withdrawal process, payment webhook | High — immutable finance |
| `projects` | 20 | project CRUD, funding, apply, applicants, disputes, admin | High |
| `assignments` | 14 | accept, assignment workflow, bugs, reviews, disputes, rewards | High |
| `assignment_days` | 5 | accept, start, submit, review, complete | Medium |
| `applications` | 8 | apply, mine, accept/reject/withdraw, applicants | Medium |
| `rewards` | 5 | complete, approve, release, admin list, dispute freeze | High — money |
| `disputes` | 7 | open, mine, admin index/resolve, reward freeze check | High |
| `payments` | 4 | fund, webhook success/fail/cancel/ipn | High — money |
| `withdrawals` | 5 | store, mine, admin index/process, stats | High — money |
| `notifications` | 4 | index, read, read-all, me (count), admin users (count) | Low |
| `devices` | 5 | device CRUD, apply validation, applicants, me | Low |
| `bug_reports` | 4 | bugs list/store, review, assignment show | Low |
| `audit_logs` | 2 | suspend, audit list | Medium |
| `webhook_events` | 4 | all webhooks | Medium |
| `worker_profiles`/`employer_profiles` | 3 each | registration, profile, me | Low |

---

## 3. Tables With No Application Endpoint Usage

All are legacy tables (see `DATABASE_LEGACY_AUDIT.md`): `attachments`, `categories`, `contracts`, `conversation_participants`, `conversations`, `dispute_messages`, `escrow_holds`, `job_questions`, `job_skills`, `ledger_transactions`, `messages`, `milestone_submissions`, `milestones`, `payout_methods`, `portfolio_items`, `profiles`, `proposals`, `reports`, `saved_jobs`, `skills`, `user_skills`, `verifications`, and the 8 `legacy_*` tables.

Framework tables with no direct controller usage: `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `migrations`. `password_reset_tokens` is used indirectly by the Laravel password broker. `personal_access_tokens` is used by Sanctum.

---

## 4. Columns Referenced in Code but Not in Schema / Mismatched

| Location | Reference | Schema reality | Impact |
|---|---|---|---|
| `AdminController.php:94` | `ProjectStatus::REJECTED` | `ProjectStatus` enum has no `Rejected`; `projects.status` is VARCHAR(255) | Fatal error when admin rejects a project (500) |
| `Admin\DisputeController.php:59` | `DisputeResolution::RELEASE` | Enum has `ReleaseToTester` | Fatal error on resolve (currently test 422 earlier) |
| `ReviewController.php:29` | `AssignmentStatus::COMPLETED` | Enum has no `Completed` | Fatal error whenever a review is submitted |
| `AssignmentController.php:163`, `AssignmentPolicy.php:44,50` | `AssignmentStatus::COMPLETION_REQUESTED` | Enum lacks it | Fatal error on completion request; policy always false |
| `DisputeController.php:63` | `RewardStatus::FROZEN` | Enum lacks it; `rewards.status` VARCHAR | Fatal error when freeze requested on existing reward |
| `MarketplaceDailyScheduler.php:29` | `AssignmentStatus::EXPIRED` | Enum lacks it | Fatal error when scheduler runs |
| `assignments/show.blade.php:119` | sends day status `resubmit_requested` | `AssignmentDayStatus` has pending/submitted/approved/rejected | 422 on "Request Resubmit" |
| `assignments/show.blade.php:98` | checks bug `status==='reported'` | Backend default is `open` | Accept/Reject buttons never render |
| `projects/index.blade.php:77` | `DELETE /projects/{id}` | No route/method | 404 |
| `assignments/show.blade.php:122` | `api.rejectAssignment` | Not in `api.js`, no route | JS TypeError |
| `ProfileController::update` | validates `bio` max1000 | `users.bio` TEXT (fine) | — |
| `UpdateProfileRequest` | `portfolio_url`, `company_website`, `avatar` max2048 | `worker_profiles.portfolio_url` VARCHAR(255), `employer_profiles.company_website` VARCHAR(255), `users.avatar` VARCHAR(255) | **Data truncation / 500** for URLs >255 chars |
| `UpdateProfileRequest` | `company_logo`, `profile_photo` max2048 | VARCHAR(255) | Same truncation risk |
| `WalletController::show` | computes total_earned/total_spent from ledger | `wallets` has no total columns (good, derived) | Fine |
| `UserResource` | `unreadNotifications()->count()` | notifications table exists | N+1 query per user in lists |

---

## 5. Models ↔ Tables ↔ Relationships

All 18 models map by Laravel convention (no custom `$table`):

| Model | Table | Relations |
|---|---|---|
| User | users | workerProfile hasOne, employerProfile hasOne, devices hasMany, wallet hasOne, ownedProjects hasMany(owner_id), applications hasMany(tester_id), assignments hasMany(tester_id), withdrawals hasMany, disputes hasMany(opened_by), Notifiable |
| WorkerProfile | worker_profiles | user belongsTo |
| EmployerProfile | employer_profiles | user belongsTo |
| Device | devices | user belongsTo |
| Wallet | wallets | user belongsTo, ledgerEntries hasMany |
| Project | projects | owner belongsTo(owner_id), approver belongsTo(approved_by), applications hasMany, assignments hasMany, payments hasMany, disputes hasMany |
| Application | applications | project belongsTo, tester belongsTo(tester_id), device belongsTo, assignment hasOne |
| Assignment | assignments | project belongsTo, tester belongsTo(tester_id), application belongsTo, days hasMany, bugs hasMany, reward hasOne, review hasOne, disputes hasMany |
| AssignmentDay | assignment_days | assignment belongsTo, reviewer belongsTo(reviewed_by) |
| BugReport | bug_reports | assignment belongsTo, tester belongsTo(tester_id), reviewer belongsTo(reviewed_by) |
| LedgerEntry | ledger_entries | wallet belongsTo, reference morphTo |
| Payment | payments | project belongsTo, user belongsTo |
| Withdrawal | withdrawals | user belongsTo, processor belongsTo(processed_by) |
| Reward | rewards | assignment belongsTo, user belongsTo, releaser belongsTo(released_by) |
| Dispute | disputes | project belongsTo, assignment belongsTo, opener belongsTo(opened_by), resolver belongsTo(resolved_by) |
| Review | reviews | assignment belongsTo, reviewer belongsTo(reviewer_id), reviewee belongsTo(reviewee_id) |
| AuditLog | audit_logs | actor belongsTo(actor_id), target belongsTo(target_id) |
| WebhookEvent | webhook_events | none |

**Unused models**: none of the 18 are completely unused. `AuditLog` used only by suspend; `WebhookEvent` only by PaymentService; `Notification` has no model (uses Laravel's built-in `DatabaseNotification` via `Notifiable`).

**Missing relationships** (inverse): `User` lacks `reviewsGiven`/`reviewsReceived`, `payments` (as payer), `processedWithdrawals`, `releasedRewards`, `reviewedDays`, `reviewedBugs`, `notifications` explicit; `Project` lacks `rewards` (through assignments); `Assignment` lacks `disputes` inverse already present. Not blocking.

---

## 6. Inconsistent API/DB Contracts (summary)

1. Undefined enum constants → 500s (6 sites, see §4).
2. Frontend status strings (`resubmit_requested`, `reported`, `completion_requested`) not represented in enums/defaults.
3. Frontend calls to non-existent endpoints/methods (`DELETE /projects/{id}`, `rejectAssignment`).
4. Profile URL fields validated to 2048 chars but stored in VARCHAR(255).
5. `reviews` has unique `(assignment_id, reviewer_id)` in DB and `unique:reviews,assignment_id` in request — consistent, but only one review per assignment total (blocks owner + tester reviews).
6. `applications`/`assignments` unique `(project_id, tester_id)` matches duplicate-application check.
7. `projects.category` is a free-text VARCHAR; `worker skills` is JSON on `users` while legacy `skills`/`user_skills` tables exist unused.
8. `users` retains legacy columns `phone`, `suspended_at`, `last_login_at`, `deleted_at` not written by any code.
9. `payments` webhook accepts unauthenticated payloads and no signature verification.
10. No `rejected` status in `ProjectStatus`; no `expired`/`completed` in `AssignmentStatus`; no `frozen` in `RewardStatus`.
