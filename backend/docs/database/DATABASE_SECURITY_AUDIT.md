# MicroJob — Database Security Audit

> Security review of authentication, authorization, financial integrity, data exposure, and input handling as implemented in code and schema. Read-only analysis; no code or data changes applied. No secrets are reproduced in this document.

## 1. Summary

| Area | Rating | Notes |
|---|---|---|
| SQL injection | **Good** | Eloquent/query builder parameterized; no raw SQL with user input found |
| Mass assignment | **Good** | All models define `$fillable`; sensitive fields validated `prohibited` on profile update |
| Password storage | **Good** | `password` cast `hashed` (bcrypt rounds 12); hidden from serialization |
| Token storage | **Needs improvement** | Sanctum bearer token copied to `localStorage` (XSS exposure) |
| Webhook authentication | **Critical** | SSLCommerz webhook accepts unauthenticated payloads; sandbox validator accepts any non-empty `val_id` |
| Authorization | **Needs improvement** | API routes lack account_type enforcement; some ownership checks rely on manual code |
| Financial integrity | **Good with gaps** | Integer poisha, transactions, idempotency, row locks; missing DB CHECKs, commission not ledgered, no resolve accounting |
| Data exposure | **Needs improvement** | Public project listing embeds owner `UserResource` (email, wallet, role) |
| Audit logging | **Needs improvement** | Only account suspend/ban/reinstate audited |
| File uploads | **Needs improvement** | Dispute evidence allows any file type; public disk; no size/MIME on dispute |
| CSRF | **Good** | Web forms use `@csrf`; API uses bearer tokens |
| Error disclosure | **Good (local only)** | `APP_DEBUG=true` in local `.env`; ensure `false` in production |

## 2. Authentication

| Check | Finding | Evidence |
|---|---|---|
| Password hashing | bcrypt via `password => 'hashed'` cast; `BCRYPT_ROUNDS=12` in `.env.example` | `User.php:47`, `.env.example` |
| Password hidden | `$hidden = ['password','remember_token']` | `User.php:38-41` |
| Login throttling | `throttle:60,1` on login/register; `throttle:10,1` on password reset | `routes/api.php:24-33` |
| Account status on login | API login checks `isActive()` → 403; web login rejects inactive | `Api\AuthController:155-160`, `Web\AuthController:121-136` |
| Token revocation on suspend/ban | `$user->tokens()->delete()` | `AdminController:164-166` |
| `active.account` middleware | Blocks inactive users on authenticated API routes | `EnsureActiveAccount` |
| Web session token | Login creates `web-session` token, stored in session then `localStorage` | `Web\AuthController:158-162`, `layouts/base.blade.php` |
| Email verification | Disabled intentionally (no routes); `email_verified_at` nullable | Tests assert 404 |
| Password reset | Laravel broker, 60 min expiry, 60s throttle | `config/auth.php` |
| Admin public registration | Blocked in `RegistrationService` | `RegistrationService.php:18-20` |
| Login response | Returns `access_token` + `UserResource` (no password) | `Api\AuthController:133-142` |

**Finding SEC-01 (Medium): Bearer token in `localStorage`**
- `resources/js/api.js:11-13` reads `mj_token` from `localStorage`; `layouts/base.blade.php` writes `session('api_token')` into `localStorage`.
- Risk: any XSS can exfiltrate the long-lived Sanctum token (`expiration => null` in `config/sanctum.php`).
- Recommendation: set token expiration, use HttpOnly cookie/Sanctum SPA cookie mode, add CSP.

**Finding SEC-02 (Low): No token expiry**
- `config/sanctum.php` `expiration => null`; tokens live until revoked/logout.
- Recommendation: set a reasonable TTL.

## 3. Authorization

| Endpoint group | Mechanism | Finding |
|---|---|---|
| Project show/update/submit/cancel/applicants | `ProjectPolicy` | Good |
| Application accept/reject/withdraw | `ApplicationPolicy` | Good |
| Assignment view/start/submit/review/complete/approve/bugs | `AssignmentPolicy` | Broken for completion due to missing enum; otherwise good |
| Bug review | Manual owner/admin check | Good |
| Review store | Manual owner check | Good (but crashes on undefined enum) |
| Dispute store | Manual owner/tester/admin check | Good |
| Dispute mine | Query scoping by user | Good |
| Device destroy | Manual owner check | Good |
| Admin routes | `admin` middleware (`EnsureAdmin`) | Good |
| Finance routes | `finance` middleware (`EnsureFinance`: admin or finance) | Good |
| Web dashboards | `account_type:worker/employer/admin` middleware | Good |
| **API project create / apply / fund** | **No account_type enforcement** | **SEC-03 (High)** |

**Finding SEC-03 (High): API routes do not enforce account type**
- A `worker` account can `POST /api/v1/projects` (create projects) and fund them; an `employer` account can `POST /api/v1/projects/{id}/apply` (apply as tester).
- Web dashboards enforce `account_type` but the API does not.
- Recommendation: add `account_type:employer` on project create/update/submit/fund and `account_type:worker` on apply; or intentionally allow dual-role and document.

**Finding SEC-04 (Medium): `freeze_reward` settable by any disputant**
- `DisputeController@store` accepts `freeze_reward` from the requester (`DisputeController.php:58-65`); any party can freeze a reward without admin review.
- Recommendation: restrict freeze to admin/system, or require dispute status transition.

**Finding SEC-05 (Medium): Owner/admin approval without status precondition**
- `AdminController@approveProject` can approve any project status (even cancelled/completed) and can reject (crashes).
- Recommendation: restrict to `pending_approval`.

## 4. Financial Security

| Check | Finding | Evidence |
|---|---|---|
| Money type | Integer `bigint unsigned` poisha | Schema |
| No float | No FLOAT/DOUBLE in Laravel tables | Schema verified |
| Ledger immutability | No update/delete code paths for `ledger_entries`; only inserts | `LedgerService` |
| Idempotency | Unique `idempotency_key`; service returns existing entry | `LedgerService:29-31`, migration `000006` |
| Transactions | Ledger methods wrapped in `DB::transaction`; webhook/reward/withdrawal/application-accept wrapped | Controllers |
| Row locking | `lockForUpdate` on wallet in ledger; payment in webhook; project in accept | Services/controllers |
| Balance checks | `InsufficientFundsException` on debit/lock | `LedgerService` |
| Negative balances | App-enforced; **no DB CHECK on MariaDB** | `information_schema` shows no wallets check |
| Commission | Computed 10%, stored on reward, **not posted to ledger** | `RewardController@release` |
| Dispute resolution | Only status update; **no fund movement for release/refund/split** | `Admin\DisputeController@resolve` |
| Cancel project | Status update only; escrow not refunded in endpoint (scheduler refunds **entire** pending balance — flawed) | `ProjectController@cancel`, `MarketplaceDailyScheduler` |
| Webhook replay | `webhook_events.event_id` unique; payment status validated check; idempotent ledger keys | `PaymentService` |
| Scheduler refund bug | Refunds `$ownerWallet->pending_balance` entirely, including holds for other projects | `MarketplaceDailyScheduler.php:36-57` |

**Finding SEC-06 (Critical): Webhook authentication/verification**
- `PaymentController` webhook routes are public with no middleware (`routes/api.php:136-142`).
- `PaymentService::handlePaymentCallback` trusts `tran_id` and validates with gateway, **but** `SSLCommerzPaymentGateway::validatePayment` (line 112-114) returns `true` in sandbox mode whenever `val_id` is non-empty or starts with `test_`.
- `webhookSuccess` forces `status = VALID` (`PaymentController.php:50-51`) when absent.
- Risk: in sandbox (and if sandbox flag misconfigured in production), an attacker can mark a pending payment validated and trigger escrow ledger entries without paying.
- Recommendation: verify SSLCommerz `verify_sign`/`verify_key` hash, require real validation, never accept arbitrary `val_id`, disable sandbox fallback in production, rate-limit/IP-allowlist webhooks.

**Finding SEC-07 (High): No DB-level non-negativity constraints**
- Migration `071800` only adds CHECKs for PostgreSQL (`if DB::getDriverName() !== 'pgsql' return`), so MariaDB lacks `wallets` balance checks and other range checks.
- Recommendation: add MariaDB-compatible CHECK constraints.

**Finding SEC-08 (High): Missing accounting on dispute resolution**
- Refund/split/release resolutions do not move funds; `RewardStatus::FROZEN` undefined.
- Recommendation: implement ledger postings per resolution and audit.

**Finding SEC-09 (Medium): Scheduler over-refunds**
- Refunds full `pending_balance` for a cancelled project, which may include escrow for other active projects and withdrawal holds.
- Recommendation: refund only the project's remaining escrow (derive per project/assignment rewards or track escrow per project).

## 5. Data Exposure

| Finding | Severity | Evidence | Recommendation |
|---|---|---|---|
| Public `GET /api/v1/projects` embeds owner `UserResource` with email, wallet balances, role, account_type, unread notification count | **High** | `ProjectController@index` `with('owner')`; `ProjectResource` `owner`; `UserResource` | Create a `PublicUserResource` (id, name, avatar, country) for public/embedded contexts |
| `GET /api/v1/admin/users` loads `UserResource` per user with `unreadNotifications()->count()` (N+1) | Low | `AdminController@users` | Use `withCount` or omit per-user notification count |
| `GET /api/v1/me` includes wallet — expected | Info | — | — |
| `webhookFail`/`webhookCancel` echo `$payload` in JSON error | Medium | `PaymentController.php:74,92` | Return generic error; log payload server-side |
| Passwords never serialized | Good | `$hidden` | — |
| `.env` not committed | Good | `.gitignore` contains `.env`; `git ls-files .env` empty | — |
| `APP_DEBUG=true` in `.env` (local) | Info | `.env` | Ensure `APP_DEBUG=false` in production; exception handler renders generic JSON for API |
| Stack traces in API | Good | `bootstrap/app.php` custom renderers for Validation/Auth/Authorization/NotFound; generic errors still may expose in debug | Keep debug off in prod |

## 6. Input Handling & Injection

| Vector | Finding | Evidence |
|---|---|---|
| SQL injection | No raw interpolated SQL with user input; `whereRaw` only uses static `COUNT(*) > 1`; LIKE uses bindings via `where('title','like',"%{$search}%")` | Controllers/services |
| Mass assignment | `$fillable` defined on all models; profile update uses `safe()->only([...])`; `account_type`,`role`,`status`,`onboarding_status`,`email_verified_at`,`password` prohibited | `UpdateProfileRequest` |
| File upload | Day screenshot and bug evidence restricted to image mimes, max 5MB; **dispute evidence any file type**, max 5MB | `SubmitDayRequest`, `StoreBugRequest`, `StoreDisputeRequest:22` |
| File storage | Public disk (`storage/app/public`) with `storage/{path}` route exposed | `config/filesystems.php`, routes |
| Stored XSS | Blade escapes `{{ }}`; JS uses `esc()` in views | views |
| CSRF | Web forms include `@csrf`; API uses bearer token (not cookie) | views |
| Rate limiting | auth endpoints throttled; no throttle on write endpoints like apply/projects | routes |

**Finding SEC-10 (Medium): Dispute evidence unrestricted MIME**
- `StoreDisputeRequest` allows any `file` ≤5MB; stored on public disk; URL exposed via `evidence_url`.
- Recommendation: restrict to images/PDF, store privately, signed URLs.

**Finding SEC-11 (Low): No rate limit on business write endpoints**
- `POST /projects`, `/apply`, `/disputes`, `/reviews`, `/withdrawals` have no throttle beyond auth.
- Recommendation: add targeted throttles.

## 7. Audit Logging

| Action | Audited? | Evidence |
|---|---|---|
| Account suspend/ban/reinstate | Yes (`audit_logs`) | `AdminController@suspendUser` |
| Project approve/reject | No | `AdminController@approveProject` |
| Dispute resolve | No | `Admin\DisputeController@resolve` |
| Reward release | No (only `released_by`/`released_at` on reward) | `Admin\RewardController@release` |
| Withdrawal process | No (only `processed_by`/`processed_at`) | `Admin\WithdrawalController@process` |
| Payment validation | Webhook event logged, not audit_logs | `webhook_events` |
| Role/status changes | Only suspend | — |
| Login/logout | No (`last_login_at` unused) | — |

**Finding SEC-12 (Medium): Incomplete audit coverage**
- Recommendation: write `audit_logs` for moderation, finance, and auth events; add `ip_address`/`user_agent`.

## 8. Data Integrity / Deletion Safety

| Finding | Severity | Detail |
|---|---|---|
| Hard delete cascades financial history | **High** | `users` → `wallets` → `ledger_entries` ON DELETE CASCADE; `projects` → payments/rewards/disputes cascade |
| `deleted_at` column unused | Medium | No `SoftDeletes`; dead column |
| Admin audit FK RESTRICT | Good | Prevents deleting audited users |
| No CHECK constraints on MariaDB | High | See SEC-07 |
| `onboarding_status` / `profile_completion` stale | Low | Never updated |
| `reviews` unique constraint blocks dual reviews | Low | Request + DB |

**Finding SEC-13 (High): Cascade deletes can erase financial records**
- Recommendation: implement `SoftDeletes` on User/Project, or restrict delete routes; never cascade-delete `ledger_entries` (change to RESTRICT or keep wallets permanent).

## 9. Configuration & Secrets

| Item | Finding |
|---|---|
| `.env` git-ignored | Yes; not tracked (`git ls-files .env` empty) |
| `.env.example` stale | Points to PostgreSQL/Supabase/Redis; contains sandbox SSLCommerz defaults (`testbox`/`qwerty`) — test creds only |
| `config/marketplace.php` defaults | Sandbox defaults; ensure production env overrides |
| `APP_KEY` | Required; not audited here |
| Logs | `LOG_CHANNEL=stack`, `LOG_LEVEL=debug` in local; ensure prod `warning`/`error` |
| Passwords in responses | Not exposed |
| Test credentials in seeder | `DatabaseSeeder` creates known passwords for dev only; ensure seeder not run in production |

## 10. Security Findings Index (with severity)

| ID | Severity | Finding | File |
|---|---|---|---|
| SEC-06 | CRITICAL | Webhook unauthenticated; sandbox validation bypass | `PaymentController.php`, `SSLCommerzPaymentGateway.php:112-114`, `routes/api.php:136-142` |
| SEC-03 | HIGH | No account_type enforcement on API project/apply/fund | `ProjectController@store`, `ApplicationController@apply`, `PaymentController@fund` |
| SEC-07 | HIGH | No DB CHECK constraints on MariaDB | migration `2024_...071800` pgsql-only |
| SEC-08 | HIGH | Dispute resolution lacks fund movement | `Admin\DisputeController@resolve` |
| SEC-13 | HIGH | Cascade deletes erase financial history | FKs in migrations |
| SEC-14 | HIGH | Public project listing exposes owner PII/wallet | `ProjectController@index`, `UserResource` |
| SEC-01 | MEDIUM | Bearer token in localStorage, no expiry | `api.js`, `config/sanctum.php` |
| SEC-04 | MEDIUM | Any disputant can freeze reward | `DisputeController@store` |
| SEC-05 | MEDIUM | Moderation has no status precondition | `AdminController@approveProject` |
| SEC-09 | MEDIUM | Scheduler over-refunds pending balance | `MarketplaceDailyScheduler` |
| SEC-10 | MEDIUM | Dispute evidence any MIME on public disk | `StoreDisputeRequest`, storage |
| SEC-12 | MEDIUM | Incomplete audit logging | multiple controllers |
| SEC-02 | LOW | No token expiry | `config/sanctum.php` |
| SEC-11 | LOW | No throttle on business writes | `routes/api.php` |
| SEC-15 | LOW | `deleted_at` unused | schema |
| SEC-16 | INFO | `APP_DEBUG=true` local | `.env` |
