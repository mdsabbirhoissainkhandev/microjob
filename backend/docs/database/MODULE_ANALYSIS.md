# MicroJob — Module Analysis

> Classification of every application module based on actual code, routes, migrations, tests, and frontend wiring. Read-only analysis.

## Status Legend

| Status | Meaning |
|---|---|
| **Fully implemented** | Backend + frontend + tests working |
| **Partially implemented** | Core path works; gaps or broken branches |
| **Backend only** | API exists; no UI consumes it |
| **Frontend only** | UI exists; backend missing |
| **Broken/inconsistent** | Runtime errors or contract mismatches |
| **Not implemented** | No code beyond schema/placeholder |

## Module Matrix

| # | Module | Status | Backend | Frontend | Tests | Evidence |
|---:|---|---|---|---|---|---|
| 1 | Authentication & Registration (worker/employer) | **Fully implemented** | API + Web, Sanctum, password reset, throttling | Blade forms, JS login/register | 21 auth tests pass | `AuthController` (Api/Web), `RegistrationService`, `SeparateAccountAuthTest`, `AuthTest` |
| 2 | Account types (worker/employer/admin) | **Partially implemented** | `account_type` enum + portal logins + web dashboard gate | Account-type registration/login views | Cross-account dashboard test passes | API routes do **not** gate by account_type (any user can create projects/apply) |
| 3 | Roles (user/admin/finance) | **Partially implemented** | `role` enum, `EnsureAdmin`, `EnsureFinance` | Admin page `/admin` | Admin tests pass | No permission table; admin/finance via role column; `support` removed |
| 4 | Profile management | **Partially implemented** | PATCH `/me`, worker/employer profiles | `/profile` view | `test_user_can_update_profile` | URL fields validated 2048 vs DB 255; `onboarding_status` never transitions to `completed`; `profile_completion` always 0 |
| 5 | Devices | **Fully implemented** | CRUD `/me/devices` | Profile view | `test_user_can_manage_devices` | |
| 6 | Project creation & editing | **Partially implemented** | POST/PATCH/submit/cancel, policy | Create/edit forms | Project tests pass | Frontend `DELETE` missing; API doesn't restrict to employer account_type; no category/skills tables |
| 7 | Project moderation (admin approve/reject) | **Broken/inconsistent** | Approve works; **reject crashes** (`ProjectStatus::REJECTED` undefined) | Admin UI calls both | Approve test passes | `AdminController.php:94`; no status precondition on approve; cancel/reject does not refund escrow |
| 8 | Project funding (SSLCommerz) | **Partially implemented** | `POST /projects/{id}/fund`, webhook pipeline, escrow lock ledger | Fund button | Payment/ledger tests pass | Webhook unauthenticated & no signature; sandbox validator accepts any `val_id`; gateway fallback simulator URL |
| 9 | Marketplace browse/search | **Fully implemented** | GET `/projects` public filters | Marketplace index + home preview | — | Owner contact exposed via `UserResource` in public listing |
| 10 | Applications | **Fully implemented** | apply/mine/accept/reject/withdraw + policy | Applicants view, my-applications | Application tests pass | Accept transaction creates assignment + 14 days |
| 11 | 14-day assignment workflow | **Broken/inconsistent** | start/submit/review work; **complete/approve crash** (`COMPLETION_REQUESTED` undefined); `ReviewController` uses undefined `COMPLETED` | Assignment detail UI | `test_owner_can_start...` passes; `test_completion...` fails | `AssignmentController.php:163`, `AssignmentPolicy.php:44,50`, `ReviewController.php:29` |
| 12 | Daily submissions & reviews | **Partially implemented** | submit screenshot + feedback, review day | Assignment UI | Workflow test passes | Frontend sends `resubmit_requested` → 422; no `screenshot` disk retention policy |
| 13 | Bug reporting | **Partially implemented** | store/list/review bugs | Assignment sidebar | — | Frontend checks `reported` but default is `open`; owner-only review |
| 14 | Wallet & ledger | **Fully implemented** | `/wallet`, `/wallet/transactions`, `LedgerService` double-entry, idempotency, `lockForUpdate` | Wallet view | Ledger/withdrawal tests pass | Money in integer poisha; immutable entries (no update/delete paths) |
| 15 | Withdrawals | **Fully implemented** | request hold, mine, admin approve/reject/complete with refund/settle | Wallet view, admin UI | Withdrawal tests pass | `payout_methods` legacy table unused (details in JSON) |
| 16 | Rewards & commission | **Partially implemented** | reward created at completion, approved at assignment approve, released by finance with 10% fee | Admin rewards UI | `test_finance_admin_can_release_approved_reward` passes | `RewardStatus::FROZEN` undefined (dispute freeze crashes); commission fee not ledgered; `rewards` has no `project_id`/`owner` denormalized (derived via assignment) |
| 17 | Disputes | **Broken/inconsistent** | open/mine/admin list work; **freeze crashes** (`RewardStatus::FROZEN`); **resolve crashes** (`DisputeResolution::RELEASE`); no refund/split fund movement | Disputes view, admin resolve modal | `test_admin_can_resolve_dispute` fails (422) | `DisputeController.php:63`, `Admin/DisputeController.php:59`; resolve only updates status, no ledger entries |
| 18 | Reviews & ratings | **Broken/inconsistent** | POST `/reviews` exists | No UI | — | `AssignmentStatus::COMPLETED` undefined → 500; request `unique:reviews,assignment_id` blocks owner+tester dual reviews |
| 19 | Notifications | **Backend only / incomplete** | list/read/read-all, DB table | Notifications view | — | **No code creates notifications**; all lists empty |
| 20 | Messaging / conversations | **Not implemented** | Legacy tables only (`conversations`, `messages`, `conversation_participants`) | None | — | No models/controllers/routes |
| 21 | Skills / categories | **Not implemented (normalized)** | Category free-text on projects; skills JSON on users; legacy `skills`,`user_skills`,`categories` tables empty/unused | Static category select | — | No CRUD endpoints |
| 22 | Portfolio / verification / reports | **Not implemented** | Legacy tables only | None | — | No models/controllers |
| 23 | Freelancer directory / services | **Frontend only (placeholder)** | No endpoint | Placeholder views | — | `marketplace/freelancers.blade.php`, `services.blade.php` |
| 24 | Admin dashboard & stats | **Fully implemented** | 14 admin endpoints | `/admin` view tabs | Admin tests pass | `pending_balance` includes withdrawal holds in escrow metric |
| 25 | Audit logging | **Partially implemented** | Only account suspend/ban/reinstate writes `audit_logs` | Admin audit tab | Tests pass | Project moderation, dispute resolution, reward release, withdrawal processing not audited |
| 26 | Daily scheduler command | **Broken/inconsistent** | `marketplace:daily-scheduler` defined | — | — | `AssignmentStatus::EXPIRED` undefined; not registered in `routes/console.php`; refunds **entire** owner pending balance (includes unrelated escrow) |
| 27 | Email verification | **Not implemented (intentionally disabled)** | Routes absent | — | `test_email_verification_routes_are_disabled` passes | `email_verified_at` nullable, never set except seeder |
| 28 | Onboarding flow | **Not implemented** | `onboarding_status` set to `incomplete` at registration | — | — | No endpoint/UI to complete onboarding; always `incomplete` |
| 29 | Soft deletes | **Not implemented** | `users.deleted_at` legacy column only | — | — | No `SoftDeletes` trait; models hard-delete (devices) |
| 30 | File storage | **Partially implemented** | public disk for day screenshots, bug evidence, dispute evidence | Upload widgets | Workflow test fakes storage | No cleanup/retention; `storage/{path}` route exposed; no MIME re-validation on read |

---

## Cross-Cutting Observations

### Authentication architecture
- Dual auth: web session (`web` guard) + Sanctum personal access tokens for `/api/v1`.
- Web login creates a `web-session` token and injects it into the Blade page via `session('api_token')`, then JS copies it to `localStorage` (`layouts/base.blade.php`). API calls use `Authorization: Bearer <token>`.
- Login response includes the user object; `UserResource` never exposes `password` (hidden on model).

### Authorization architecture
- Policies registered implicitly via Laravel discovery: `ProjectPolicy`, `ApplicationPolicy`, `AssignmentPolicy`. `BugController` and `ReviewController` do manual ownership checks.
- **Gap:** API project creation, application, and withdrawal/earning endpoints do not check `account_type`. An `account_type=worker` account can create projects and fund them; an `account_type=employer` can apply as tester. Web dashboards do gate by account type.
- **Gap:** `ReviewController` allows owner review only; no tester→owner review.

### Financial architecture
- Single-currency BDT, integer poisha (`bigint unsigned`) for wallet/ledger/reward/payment/withdrawal amounts.
- `LedgerService` provides `credit`, `debit`, `transferAvailableToPending`, `transferPendingToAvailable`; all use `DB::transaction`, `lockForUpdate`, and idempotency keys unique in `ledger_entries`.
- Money flow: deposit → available; escrow lock → available→pending; reward release → debit owner pending (`escrow_release`), credit tester available net (`reward_credit`); withdrawal hold → available→pending; settle → debit pending; reject → pending→available refund.
- Commission fee (`marketplace.commission_percentage`, default 10) computed at release and stored on `rewards.platform_fee`, **not** posted as a ledger entry (no platform revenue account).
- Dispute resolution does **not** move funds for refund/split outcomes.

### Data model observations
- 58 tables total: 28 Laravel-managed/framework + 30 legacy (22 unconverted + 8 `legacy_*`).
- `users.skills` JSON (Laravel cast `array`) vs legacy `skills`/`user_skills` (normalized, unused).
- `projects.category` free-text vs legacy `categories`.
- `users` retains `phone`, `suspended_at`, `last_login_at`, `deleted_at` unused.
- No `permissions`/`roles` tables; authorization is enum columns + middleware.
- Notifications table is Laravel's standard UUID schema.

### Frontend integration
- `resources/js/api.js` and `public/js/api.js` are identical copies (manual sync, no build step).
- Views use inline scripts calling `api.*`; no SPA framework.
- Frontend/backend mismatches listed in `DATABASE_API_CONTRACT_AUDIT.md`.
