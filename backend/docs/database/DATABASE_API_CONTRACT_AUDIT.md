# MicroJob — API ↔ Database Contract Audit

> Comparison of endpoint validation, controller logic, frontend expectations, and database constraints. Every mismatch cites file:line. Read-only analysis; no changes applied.

## 1. Critical Contract Failures (runtime 500 / broken flows)

| ID | Location | Problem | Actual schema/enum | Expected | Impact |
|---|---|---|---|---|---|
| AC-01 | `app/Http/Controllers/Api/V1/Admin/AdminController.php:94` | Uses `ProjectStatus::REJECTED` | `ProjectStatus` enum has Draft, PendingApproval, Active, Completed, Cancelled, PendingFunding | Define `Rejected = 'rejected'` | Admin rejecting a project throws `Error: Undefined constant` → 500 |
| AC-02 | `app/Http/Controllers/Api/V1/Admin/DisputeController.php:59` | Uses `DisputeResolution::RELEASE` | Enum has `ReleaseToTester`, `RefundToOwner`, `Split` | Use `ReleaseToTester` (and compare `->value`) | Resolve action throws 500 when resolution matches branch |
| AC-03 | `app/Http/Controllers/Api/V1/ReviewController.php:29` | Uses `AssignmentStatus::COMPLETED` | Enum has Accepted, Active, Submitted, Approved, Rejected | Add `Completed` or use `Approved` | Every `POST /reviews` throws 500 |
| AC-04 | `app/Http/Controllers/Api/V1/AssignmentController.php:163` | Uses `AssignmentStatus::COMPLETION_REQUESTED` | Enum lacks it | Add `CompletionRequested = 'completion_requested'` | `POST /assignments/{id}/complete` 500 (failing test) |
| AC-05 | `app/Policies/AssignmentPolicy.php:44,50` | Uses `AssignmentStatus::COMPLETION_REQUESTED` | Enum lacks it | Same as AC-04 | `approve` and `submitBug` always 403 |
| AC-06 | `app/Http/Controllers/Api/V1/DisputeController.php:63` | Uses `RewardStatus::FROZEN` | Enum has Pending, Approved, Released | Add `Frozen = 'frozen'` or drop status mutation | Opening dispute with freeze on existing reward → 500 |
| AC-07 | `app/Console/Commands/MarketplaceDailyScheduler.php:29` | Uses `AssignmentStatus::EXPIRED` | Enum lacks it | Add `Expired = 'expired'` | Scheduler crashes |
| AC-08 | `tests/Feature/AdminModerationTest.php:146` | Posts `resolution: 'refund'` and asserts `data.resolution = 'refund'` | `DisputeResolution` values are `release_to_tester`, `refund_to_owner`, `split` | Align test to `refund_to_owner` or change enum | Failing test (422) |

## 2. Validation vs Database Mismatches

| ID | Field | Validation | DB column | Mismatch | Impact |
|---|---|---|---|---|---|
| AC-09 | `avatar` | `UpdateProfileRequest.php:29` max:2048 | `users.avatar` varchar(255) | Allows 2048 chars, column 255 | DB error / truncation (strict mode 1406) |
| AC-10 | `portfolio_url` | `UpdateProfileRequest.php:32` url max:2048 | `worker_profiles.portfolio_url` varchar(255) | Same | Same |
| AC-11 | `profile_photo` | `UpdateProfileRequest.php:33` max:2048 | `worker_profiles.profile_photo` varchar(255) | Same | Same |
| AC-12 | `company_website` | `UpdateProfileRequest.php:35` url max:2048 | `employer_profiles.company_website` varchar(255) | Same | Same |
| AC-13 | `company_logo` | `UpdateProfileRequest.php:38` max:2048 | `employer_profiles.company_logo` varchar(255) | Same | Same |
| AC-14 | `withdrawals.account_details` | `StoreWithdrawalRequest.php:21-26` only 4 keys, extra keys allowed | JSON column | Extra keys persisted unchecked | Minor; restrict keys |
| AC-15 | `disputes.evidence` | `StoreDisputeRequest.php:22` `file, max:5120` (any MIME) | varchar(255) path | Allows arbitrary file types (vs bug image-only) | Security: upload any file |
| AC-16 | `devices.type` | `StoreDeviceRequest.php:20` any string max:50 | varchar(255) | No enum validation | Inconsistent data |
| AC-17 | `projects.category` | `StoreProjectRequest.php:17` any string max:100 | varchar(255) | No category validation | Free text |
| AC-18 | `users.skills` | `WorkerRegistrationRequest.php:23-24` array strings max:50 | JSON | Stored as JSON; no skill table | Acceptable short-term |
| AC-19 | `reviews.assignment_id` | `StoreReviewRequest.php:17` `unique:reviews,assignment_id` | DB UNIQUE(assignment_id, reviewer_id) | Request blocks second reviewer on same assignment (owner vs tester) | Prevents dual reviews |
| AC-20 | `payments` webhook | No validation; `PaymentController` reads `$request->all()` | `payments.raw_payload` JSON | Any payload accepted | Spoofable (see security) |

## 3. Enum Value Mismatches (App ↔ Frontend ↔ DB)

| Concept | Backend enum | DB default | Frontend value | Status |
|---|---|---|---|---|
| Project rejected | missing | — | admin UI sends action `reject` → backend crashes | **Broken** |
| Assignment completion | missing `completion_requested` | `accepted` | UI checks `a.status==='completion_requested'` | **Broken** |
| Assignment expired | missing `expired` | — | — | **Broken (scheduler)** |
| Assignment completed | missing `completed` | — | — | **Broken (reviews)** |
| Day resubmit | `AssignmentDayStatus` has no `resubmit_requested` | `pending` | UI sends `resubmit_requested` (`assignments/show.blade.php:119`) | **422** |
| Bug reported | `BugStatus::Open='open'` | `open` | UI checks `b.status==='reported'` (`assignments/show.blade.php:98`) | **UI buttons never show** |
| Reward frozen | missing `frozen` | — | — | **Broken (dispute freeze)** |
| Withdrawal statuses | requested, approved, rejected, completed | `requested` | UI badges | OK |
| Application statuses | pending, accepted, rejected, withdrawn | `pending` | UI | OK |
| Payment statuses | pending, verified, validated, failed, cancelled | `pending` | — | OK |
| Dispute resolutions | release_to_tester, refund_to_owner, split | — | admin UI select (check values) | Verify UI options |

## 4. Frontend → Backend Missing Contracts

| ID | Frontend | Backend | Evidence |
|---|---|---|---|
| AC-21 | `api.deleteProject(id)` → `DELETE /projects/{id}` | No route, no `ProjectController@destroy` | `resources/js/api.js:79`, `resources/views/projects/index.blade.php:77` |
| AC-22 | `api.rejectAssignment(id, reason)` | Not in `api.js`, no route/controller | `resources/views/assignments/show.blade.php:122` |
| AC-23 | `api.submitReview` | Route exists, no UI calls it | `resources/js/api.js:115` (backend only) |
| AC-24 | Freelancer directory page | No endpoint | `resources/views/marketplace/freelancers.blade.php` |
| AC-25 | Services page | No endpoint | `resources/views/marketplace/services.blade.php` |
| AC-26 | Notifications UI | Endpoints exist; nothing creates notifications | `NotificationController` only reads |
| AC-27 | Admin resolve dispute select values | Must match `release_to_tester`, `refund_to_owner`, `split` | `resources/views/admin/index.blade.php` resolve modal — verify `<option>` values |

## 5. Missing Transaction Boundaries

| Endpoint | Operation | Tx? | Risk |
|---|---|---|---|
| `POST /projects/{id}/apply` | Reads slots count, inserts application (no lock) | No | Race: two testers can both pass slot check (accept path locks project; apply does not) |
| `POST /applications/{id}/reject`, `/withdraw` | Single update | No (fine) | — |
| `POST /assignments/{id}/days/{day}/review` | Single update | No (fine) | — |
| `POST /assignments/{id}/bugs` | File store + insert | No | Orphan file if insert fails |
| `POST /reviews` | Single insert | No (fine) | — |
| `POST /admin/projects/{id}/approve` | Single update | No | Fine; no ledger effect |
| `POST /projects/{id}/cancel` | Single update | No | **Escrow not refunded** |
| `POST /admin/disputes/{id}/resolve` | Dispute update only | Yes but no ledger | **No fund movement** |
| `POST /auth/forgot-password` | Broker token | internal | — |
| Webhook callbacks | Payment + project + ledger | Yes | Good |

## 6. Race Conditions

| Location | Race | Mitigation status |
|---|---|---|
| `ApplicationController@apply` slot check | Count then insert without lock | **Unprotected** (accept path uses `lockForUpdate` on project) |
| `ApplicationController@accept` duplicate accept | `ApplicationPolicy` checks status pending; no lock on application row | Partially protected (unique assignment prevents double assignment, but second call may error) |
| `Admin\RewardController@release` | Two concurrent releases | Transaction + status check, but reward not locked (`lockForUpdate` absent on reward) → possible double ledger attempt; idempotency keys `escrow_rel_{id}` / `reward_cred_{id}` prevent duplicate ledger entries, but status update race remains |
| `Admin\WithdrawalController@process` | Concurrent approve/complete | Transaction, but withdrawal not locked; idempotency keys mitigate ledger duplication |
| `WithdrawalController@store` | Concurrent withdrawals exceeding balance | `LedgerService` locks wallet inside transaction → protected |
| `PaymentService@handlePaymentCallback` | Duplicate webhook | `lockForUpdate` payment + idempotent ledger keys → protected |
| `AssignmentController@complete` | Concurrent completion | Reward `firstOrCreate` + unique assignment_id → protected |
| `AssignmentController@approve` | Concurrent approve | No lock; low risk |

## 7. Unauthorized Database Operations (authorization gaps)

| ID | Endpoint | Gap | Evidence |
|---|---|---|---|
| AC-28 | `POST /projects` | Any authenticated user (including `account_type=worker`) can create projects | `ProjectController@store` has no account_type check |
| AC-29 | `POST /projects/{id}/apply` | Any authenticated user (including `account_type=employer`) can apply as tester | `ApplicationController@apply` no account_type check |
| AC-30 | `POST /projects/{id}/fund` | Owner check only; no account_type check | `PaymentController@fund` |
| AC-31 | `POST /projects/{id}/apply` | Worker with employer account type mismatch not blocked | same as AC-29 |
| AC-32 | `GET /projects` public | Exposes owner `UserResource` including email, wallet balances, unread count | `ProjectController@index` `with('owner')` → `ProjectResource` → `UserResource` |
| AC-33 | `GET /projects/{project}/applicants` | Owner sees tester `UserResource` (email) — expected for hiring; acceptable | — |
| AC-34 | `POST /disputes` | Allows any user to set `freeze_reward=true` on their own dispute | `DisputeController@store` — business rule question; no admin gating |
| AC-35 | `POST /admin/disputes/{id}/resolve` | `ResolveDisputeRequest::authorize` checks `isAdmin`; route also `admin` middleware — consistent | — |
| AC-36 | `POST /admin/rewards/{id}/release` | `finance` middleware allows admin or finance | Consistent |

## 8. Database Constraint Gaps

| ID | Gap | Recommendation |
|---|---|---|
| AC-37 | No CHECK on `wallets` balances (on MariaDB) | Add `CHECK (available_balance >= 0 AND pending_balance >= 0)` |
| AC-38 | No CHECK on `reviews.rating` | Add `CHECK (rating BETWEEN 1 AND 5)` |
| AC-39 | No CHECK on `rewards` amounts | Add non-negative checks |
| AC-40 | No CHECK on `assignment_days.day_number` | Add `CHECK (day_number BETWEEN 1 AND 14)` |
| AC-41 | Status columns are unconstrained VARCHAR | App enums + optional DB CHECK |
| AC-42 | `ledger_entries` no CHECK amount >= 0 / direction | Add |
| AC-43 | `notifications` no FK (polymorphic, expected) | Leave |
| AC-44 | `users.deleted_at` exists but no SoftDeletes | Either implement SoftDeletes or drop column |
| AC-45 | `onboarding_status` never updated | Implement completion trigger |
| AC-46 | `profile_completion` never recomputed | Compute on profile update |

## 9. Response/Resource Contract Issues

| ID | Issue | Evidence |
|---|---|---|
| AC-47 | `UserResource` issues `unreadNotifications()->count()` per user → N+1 in admin users list and project owner embed | `UserResource.php:34` |
| AC-48 | `GET /projects` public includes owner `UserResource` with email/wallet | `ProjectController@index` + `ProjectResource` |
| AC-49 | `AdminController@auditLogs` returns raw paginator not `AuditLogResource` | `AdminController.php:172-181` |
| AC-50 | `PaymentController@webhookFail/Cancel` returns error with `$payload` echoed | `PaymentController.php:74,92` — may echo sensitive gateway fields |
| AC-51 | `UserResource` exposes `role` and `account_type` to public via owner embed | Same as AC-48 |
| AC-52 | `RewardResource` exposes `user` when loaded | Admin only |
| AC-53 | `AssignmentResource.progress.total_days` hardcoded 14 | Matches design; fine |

## 10. Contract Fix Checklist (prioritized, for approval)

1. Add missing enum cases: `ProjectStatus::Rejected`, `AssignmentStatus::{CompletionRequested, Completed, Expired}`, `RewardStatus::Frozen`, `AssignmentDayStatus::ResubmitRequested` (or align UI), `BugStatus` vs UI (`reported`).
2. Fix `DisputeResolution::RELEASE` reference; align `AdminModerationTest` resolution value.
3. Widen URL/photo columns to 2048 **or** tighten request validation to 255.
4. Replace `unique:reviews,assignment_id` with per-reviewer unique rule.
5. Add account_type authorization to project create/apply/fund (or explicitly document that both account types can participate).
6. Add missing routes/methods (`DELETE /projects/{id}`, assignment reject) or remove frontend calls.
7. Add DB CHECK constraints and indexes per `DATABASE_INDEX_STRATEGY.md`.
8. Fix webhook verification and reduce public `UserResource` exposure.
