# MicroJob — Project Endpoint Inventory

> Evidence source: `php artisan route:list --json` (110 routes), `routes/api.php`, `routes/web.php`, controllers, form requests, resources, policies. Read-only analysis; no code or database changes made.

## 1. Route Summary

| Group | Count | Notes |
|---|---:|---|
| API (`/api/v1/*`) | 65 | 59 authenticated (Sanctum + `active.account`), 6 public auth, 5 public webhook, 1 public project browse |
| Web pages (`routes/web.php`) | 40 | Blade views; 27 require `auth`, 5 guest-only auth forms, 8 public |
| Framework / vendor routes | 5 | `_boost/browser-logs`, `sanctum/csrf-cookie`, `storage/{path}` GET/PUT, `up` |
| **Total registered** | **110** | |

Auth stack: `web` session guard for web routes; `auth:sanctum` bearer token + `active.account` (`EnsureActiveAccount`) for API. Admin/finance routes add `admin` (`EnsureAdmin`) or `finance` (`EnsureFinance`). Account-type gating (`account_type:worker|employer|admin`) is only applied to the web dashboard routes, **not** to API routes.

Shared middleware aliases (`bootstrap/app.php`): `active.account`, `account_type`, `admin`, `finance`, `not.suspended` (defined but unused).

---

## 2. API Endpoints — Detailed Inventory

Conventions:
- **Response envelope** (`App\Traits\ApiResponse`): success `{success:true,message,data,meta?}`; error `{success:false,message,errors,code}`.
- **Default auth**: `auth:sanctum` + `active.account` unless marked Public.
- **Validation** comes from the listed FormRequest or inline `$request->validate`.
- **Columns** lists are the fields actually read/written in code.
- `user` in every response = `UserResource` (id, name, email, account_type, onboarding_status, role, status, email_verified_at, country, bio, skills, experience, avatar, worker_profile?, employer_profile?, wallet{available_balance,pending_balance,currency}, unread_notifications_count, devices?, created_at, updated_at).

### 2.1 Authentication (`app/Http/Controllers/Api/V1/AuthController.php`)

| # | Method | URL | Controller@method | Middleware | Auth | Authz | Validation | Models | Tables / Columns | Tx | Security | Errors |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | POST | `/api/v1/auth/register` | AuthController@register | api, throttle:60,1 | Public | Public registration → Worker | `RegisterRequest`: name req string max255; email req email max255 unique:users,email; password req min8 confirmed | User, Wallet, WorkerProfile | users(name,email,password,account_type=worker,onboarding_status=incomplete,role=user,status=active,country,skills); worker_profiles(professional_title,country,profile_completion=0); wallets(user_id,available_balance=0,pending_balance=0,currency=BDT) INSERT; personal_access_tokens INSERT | Yes (RegistrationService::register) | Password hashed by model cast; admin blocked; token returned; hidden password | 422 validation/duplicate; 500 rollback |
| 2 | POST | `/api/v1/auth/register/worker` | AuthController@registerWorker | api, throttle:60,1 | Public | Worker | `WorkerRegistrationRequest`: name, email unique, password mixedCase+numbers confirmed, country req max100, professional_title nullable, skills nullable array of strings max50, terms accepted | User, Wallet, WorkerProfile | same as #1 plus skills JSON | Yes | same | 422 |
| 3 | POST | `/api/v1/auth/register/employer` | AuthController@registerEmployer | api, throttle:60,1 | Public | Employer | `EmployerRegistrationRequest`: name, email unique, password mixedCase+numbers confirmed, country req, company_name nullable, terms accepted | User, Wallet, EmployerProfile | users(...,account_type=employer); employer_profiles(company_name,country); wallets INSERT | Yes | same | 422 |
| 4 | POST | `/api/v1/auth/login` | AuthController@login | api, throttle:60,1 | Public | Any active user | `LoginRequest`: email req email; password req string | User, PersonalAccessToken | users SELECT by email (password,account_type,status); personal_access_tokens INSERT name=auth_token | No | Hash::check; inactive → 403; generic 422 on mismatch | 422, 403 |
| 5 | POST | `/api/v1/auth/login/worker` | AuthController@loginWorker | api, throttle:60,1 | Public | Must be account_type=worker | LoginRequest | User | users SELECT + account_type compare | No | same | 422, 403 |
| 6 | POST | `/api/v1/auth/login/employer` | AuthController@loginEmployer | api, throttle:60,1 | Public | Must be account_type=employer | LoginRequest | User | users SELECT + account_type compare | No | same | 422, 403 |
| 7 | POST | `/api/v1/auth/logout` | AuthController@logout | api, auth:sanctum, active.account | Bearer token | Own token | — | PersonalAccessToken | personal_access_tokens DELETE current token | No | token revocation | 401 |
| 8 | POST | `/api/v1/auth/forgot-password` | AuthController@forgotPassword | api, throttle:10,1 | Public | Public | `ForgotPasswordRequest`: email req email | User, PasswordResetToken | password_reset_tokens INSERT/UPDATE; users SELECT | No | Laravel broker, 60 min expiry | 400 |
| 9 | POST | `/api/v1/auth/reset-password` | AuthController@resetPassword | api, throttle:10,1 | Public | Public (token) | `ResetPasswordRequest`: token req, email req, password req min8 confirmed | User, PasswordResetToken | password_reset_tokens SELECT/DELETE; users UPDATE password,remember_token | No | token validation via broker | 400, 422 |

**Response shapes** (#1–#6): `201/200 {success:true,message,data:{access_token,token_type:"Bearer",user:UserResource}}`. #7 `{success:true,message,data:null}`. #8/#9 `{success:true,data:null}`.

**Endpoint #1** delegates to `RegistrationService::register(AccountType::Worker)`; #2 → Worker; #3 → Employer. `AccountType::Admin` is rejected inside the service (`InvalidArgumentException`).

### 2.2 Profile & Devices (`ProfileController.php`, `DeviceController.php`)

| # | Method | URL | Controller@method | Validation | Models | Tables / Columns | Tx | Authz | Errors |
|---|---|---|---|---|---|---|---|---|---|
| 10 | GET | `/api/v1/me` | ProfileController@me | — | User, Device, Wallet, WorkerProfile, EmployerProfile | users SELECT; devices SELECT; wallets SELECT; worker_profiles/employer_profiles SELECT; notifications COUNT unread | No | Self only | 401 |
| 11 | PATCH | `/api/v1/me` | ProfileController@update | `UpdateProfileRequest`: prohibits account_type,role,status,onboarding_status,email_verified_at,password; allows name,country,bio,skills[],experience,avatar,professional_title,experience_level,portfolio_url,profile_photo,company_name,company_website,company_description,industry,company_logo | User, WorkerProfile, EmployerProfile | users UPDATE (name,country,bio,skills,experience,avatar); worker_profiles UPDATE/INSERT if worker; employer_profiles UPDATE/INSERT if employer | No | Self only | 422 |
| 12 | GET | `/api/v1/me/devices` | DeviceController@index | — | Device | devices SELECT where user_id | No | Self | 401 |
| 13 | POST | `/api/v1/me/devices` | DeviceController@store | `StoreDeviceRequest`: type req max50; model req max100; os_version req max50 | Device | devices INSERT (user_id,type,model,os_version) | No | Self | 422 |
| 14 | DELETE | `/api/v1/me/devices/{device}` | DeviceController@destroy | route-model binding | Device | devices SELECT, DELETE | No | owner check (`user_id`) | 403,404 |

### 2.3 Projects (`ProjectController.php`)

| # | Method | URL | Controller@method | Auth | Validation | Models | Tables / Columns | Tx | Authz | Notes |
|---|---|---|---|---|---|---|---|---|---|---|
| 15 | GET | `/api/v1/projects` | ProjectController@index | **Public** | query: search, category, reward_min, reward_max, duration | Project, User, Application, Assignment | projects SELECT where status=active + LIKE title/description/category/reward/duration ORDER created_at DESC paginate 15; applications COUNT; assignments COUNT; users SELECT owner | No | Public | Response includes `ProjectResource` with `owner: UserResource` (exposes owner email/wallet — see Security audit) |
| 16 | GET | `/api/v1/projects/mine` | ProjectController@mine | Bearer | — | Project | projects SELECT where owner_id=auth | No | Self | |
| 17 | POST | `/api/v1/projects` | ProjectController@store | Bearer | `StoreProjectRequest`: title req max255; description req max5000; category req max100; requirements nullable max3000; reward_per_tester req int min1000; max_testers req int min1 max100 | Project | projects INSERT (owner_id,title,description,category,requirements,reward_per_tester,max_testers,budget=reward*testers,duration_days=14,status=draft) | No | Any authenticated user (**no account_type check**) | 201 |
| 18 | GET | `/api/v1/projects/{project}` | ProjectController@show | Bearer | — | Project | projects SELECT; owner; counts | No | `ProjectPolicy::view` (active public or owner/admin) | |
| 19 | PATCH | `/api/v1/projects/{project}` | ProjectController@update | Bearer | `UpdateProjectRequest`: sometimes title/description/category/reward_per_tester/max_testers; requirements nullable | Project | projects UPDATE + budget recompute | No | `ProjectPolicy::update` (owner & status draft/pending_funding) | 403,422 |
| 20 | POST | `/api/v1/projects/{project}/submit` | ProjectController@submit | Bearer | — | Project | projects UPDATE status=pending_funding | No | `ProjectPolicy::submit` (owner & draft) | |
| 21 | POST | `/api/v1/projects/{project}/cancel` | ProjectController@cancel | Bearer | — | Project | projects UPDATE status=cancelled | No | `ProjectPolicy::cancel` (owner & draft/pending_funding/pending_approval) | Does not refund escrow |
| 22 | POST | `/api/v1/projects/{project}/fund` | PaymentController@fund | Bearer | — | Project, Payment, Wallet, LedgerEntry, WebhookEvent | payments INSERT (project_id,user_id,tran_id,amount=budget,currency=BDT,status=pending); external gateway HTTP | No (transaction inside callback only) | Owner check; status draft/pending_funding | Returns gateway_url, tran_id |
| 23 | GET | `/api/v1/projects/{project}/applicants` | ProjectController@applicants | Bearer | — | Project, Application, User, Device | applications SELECT where project_id; users SELECT tester + devices; devices SELECT | No | `ProjectPolicy::viewApplicants` (owner/admin) | |
| 24 | POST | `/api/v1/projects/{project}/apply` | ApplicationController@apply | Bearer | `ApplyProjectRequest`: device_id nullable exists devices where user_id=auth; message nullable max1000 | Project, Application, Assignment, Device | projects SELECT; applications SELECT duplicate; assignments COUNT accepted/active; applications INSERT (project_id,tester_id,device_id,message,status=pending) | No | Checks project active, no self-apply, no duplicate, slots < max_testers (**no account_type check**) | 201, 422 |

### 2.4 Applications (`ApplicationController.php`)

| # | Method | URL | Controller@method | Validation | Models | Tables / Columns | Tx | Authz | Errors |
|---|---|---|---|---|---|---|---|---|---|
| 25 | GET | `/api/v1/applications/mine` | ApplicationController@mine | — | Application, Project, User, Device | applications SELECT where tester_id; projects; users owner; devices | No | Self | |
| 26 | POST | `/api/v1/applications/{application}/accept` | ApplicationController@accept | route binding | Application, Project, Assignment, AssignmentDay | projects SELECT FOR UPDATE; assignments COUNT accepted/active; applications UPDATE status=accepted; assignments INSERT (project_id,tester_id,application_id,status=accepted); assignment_days INSERT 14 rows (day_number 1..14,status=pending) | **Yes** | `ApplicationPolicy::accept` (owner & pending) | 403,422 |
| 27 | POST | `/api/v1/applications/{application}/reject` | ApplicationController@reject | — | Application | applications UPDATE status=rejected | No | `ApplicationPolicy::reject` (owner & pending) | 403 |
| 28 | POST | `/api/v1/applications/{application}/withdraw` | ApplicationController@withdraw | — | Application | applications UPDATE status=withdrawn | No | `ApplicationPolicy::withdraw` (tester & pending) | 403 |

### 2.5 Assignments & 14-day Workflow (`AssignmentController.php`, `BugController.php`)

| # | Method | URL | Controller@method | Validation | Models | Tables / Columns | Tx | Authz | Notes |
|---|---|---|---|---|---|---|---|---|---|
| 29 | GET | `/api/v1/assignments/mine` | AssignmentController@mine | — | Assignment, Project, User, AssignmentDay | assignments SELECT where tester_id; project+owner; days | No | Self | |
| 30 | GET | `/api/v1/assignments/{assignment}` | AssignmentController@show | — | Assignment, Project, User, AssignmentDay, BugReport | assignments SELECT; project.owner; tester; days.reviewer; bugs | No | `AssignmentPolicy::view` (tester/owner/admin) | |
| 31 | POST | `/api/v1/assignments/{assignment}/start` | AssignmentController@start | — | Assignment, AssignmentDay | assignments UPDATE status=active,start_date=now,end_date=now+14d; assignment_days UPDATE scheduled_date | **Yes** | `AssignmentPolicy::start` (owner & accepted) | |
| 32 | POST | `/api/v1/assignments/{assignment}/days/{day}/submit` | AssignmentController@submitDay | `SubmitDayRequest`: screenshot req file image jpg/jpeg/png/webp max5120; feedback req max3000 | Assignment, AssignmentDay | assignment_days SELECT, UPDATE status=submitted,screenshot_path,feedback,submitted_at; file store public disk | No | `AssignmentPolicy::submitDay` (tester & active); day belongs check; no future date | 422 |
| 33 | POST | `/api/v1/assignments/{assignment}/days/{day}/review` | AssignmentController@reviewDay | `ReviewDayRequest`: status req Enum(AssignmentDayStatus); review_feedback nullable max1000 | Assignment, AssignmentDay | assignment_days UPDATE status,review_feedback,reviewed_by,reviewed_at | No | `AssignmentPolicy::reviewDay` (owner/admin) | Frontend sends `resubmit_requested` which is not in enum → 422 |
| 34 | POST | `/api/v1/assignments/{assignment}/complete` | AssignmentController@complete | — | Assignment, AssignmentDay, Reward, Project | assignment_days COUNT approved; assignments UPDATE status=`completion_requested` (**undefined enum**),completed_at; rewards INSERT (assignment_id,user_id=tester,amount=reward_per_tester,status=pending) | **Yes** | `AssignmentPolicy::requestCompletion` (tester & active) | Requires 14 approved days; currently 500 (undefined constant) |
| 35 | POST | `/api/v1/assignments/{assignment}/approve` | AssignmentController@approve | — | Assignment, Reward | assignments UPDATE status=approved,approved_at; rewards UPDATE status=approved | **Yes** | `AssignmentPolicy::approve` (owner & `COMPLETION_REQUESTED` — undefined) | 403 until enum fixed |
| 36 | GET | `/api/v1/assignments/{assignment}/bugs` | AssignmentController@bugs | — | Assignment, BugReport, User | bug_reports SELECT where assignment_id; tester/reviewer | No | `AssignmentPolicy::view` | |
| 37 | POST | `/api/v1/assignments/{assignment}/bugs` | AssignmentController@storeBug | `StoreBugRequest`: title req max255; description req max5000; severity req Enum(BugSeverity); steps_to_reproduce nullable max3000; evidence nullable image max5120 | Assignment, BugReport | bug_reports INSERT (assignment_id,tester_id,title,description,severity,steps_to_reproduce,evidence_path) | No | `AssignmentPolicy::submitBug` (tester & active/completion_requested) | status default `open`; frontend expects `reported` |
| 38 | POST | `/api/v1/bugs/{bug}/review` | BugController@review | `ReviewBugRequest`: status req Enum(BugStatus); review_comment nullable max1000 | BugReport, Assignment, Project | bug_reports UPDATE status,review_comment,reviewed_by,reviewed_at | No | owner of assignment project or admin | 403 |

### 2.6 Wallet, Ledger, Withdrawals (`WalletController.php`, `WithdrawalController.php`)

| # | Method | URL | Controller@method | Validation | Models | Tables / Columns | Tx | Authz | Notes |
|---|---|---|---|---|---|---|---|---|---|
| 39 | GET | `/api/v1/wallet` | WalletController@show | — | Wallet, LedgerEntry | wallets SELECT/firstOrCreate; ledger_entries SUM amount where type=reward_credit / escrow_lock | No | Self | Reports total_earned/total_spent |
| 40 | GET | `/api/v1/wallet/transactions` | WalletController@transactions | — | Wallet, LedgerEntry | wallets firstOrCreate; ledger_entries SELECT where wallet_id paginate 20 | No | Self | |
| 41 | POST | `/api/v1/withdrawals` | WithdrawalController@store | `StoreWithdrawalRequest`: amount req int min50000 (poisha); payout_method req Enum(WithdrawalMethod); account_details req array (account_number req max50; account_name/bank_name/branch_name nullable max100) | Wallet, Withdrawal, LedgerEntry | wallets SELECT; withdrawals INSERT (user_id,amount,payout_method,account_details,status=requested); ledger_entries INSERT withdrawal_hold; wallets UPDATE available→pending | **Yes** | Self; checks available balance | 201, 422 |
| 42 | GET | `/api/v1/withdrawals/mine` | WithdrawalController@mine | — | Withdrawal | withdrawals SELECT where user_id | No | Self | |

### 2.7 Notifications (`NotificationController.php`)

| # | Method | URL | Controller@method | Models | Tables / Columns | Tx | Authz | Notes |
|---|---|---|---|---|---|---|---|---|
| 43 | GET | `/api/v1/notifications` | NotificationController@index | User (Notifiable) | notifications SELECT where notifiable_type/id, optional unread, paginate 20 | No | Self | No code creates notifications |
| 44 | PATCH | `/api/v1/notifications/{id}/read` | NotificationController@markAsRead | User | notifications SELECT/UPDATE read_at | No | Self (scoped) | 404 |
| 45 | POST | `/api/v1/notifications/read-all` | NotificationController@markAllAsRead | User | notifications UPDATE read_at where unread | No | Self | |

### 2.8 Reviews & Disputes (`ReviewController.php`, `DisputeController.php`)

| # | Method | URL | Controller@method | Validation | Models | Tables / Columns | Tx | Authz | Notes |
|---|---|---|---|---|---|---|---|---|---|
| 46 | POST | `/api/v1/reviews` | ReviewController@store | `StoreReviewRequest`: assignment_id req exists assignments unique:reviews,assignment_id; rating req int 1..5; comment req max2000 | Review, Assignment, Project, User | assignments SELECT; reviews INSERT (assignment_id,reviewer_id,reviewee_id,rating,comment) | No | project owner; assignment status must be APPROVED or `COMPLETED` (**undefined enum**) | 403,422 |
| 47 | POST | `/api/v1/disputes` | DisputeController@store | `StoreDisputeRequest`: project_id req exists; assignment_id nullable exists; reason req max255; description req max5000; freeze_reward nullable boolean; evidence nullable file max5120 | Project, Assignment, Dispute, Reward | disputes INSERT (project_id,assignment_id,opened_by,reason,description,evidence_path,status=open,freeze_reward); rewards UPDATE status=`frozen` (**undefined enum**) | **Yes** | owner/tester/admin ownership checks | 201,403 |
| 48 | GET | `/api/v1/disputes/mine` | DisputeController@mine | — | Dispute, Project, Assignment, User | disputes SELECT opened_by OR project.owner_id OR assignment.tester_id | No | Self | |

### 2.9 Admin & Finance (`Api/V1/Admin/*`)

| # | Method | URL | Controller@method | Middleware | Validation | Models | Tables / Columns | Tx | Notes |
|---|---|---|---|---|---|---|---|---|---|
| 49 | GET | `/api/v1/admin/stats` | AdminController@stats | admin | — | User, Project, Dispute, Withdrawal, Wallet | users COUNT; projects COUNT by status; disputes COUNT open/under_review; withdrawals COUNT requested; wallets SUM pending_balance | No | `pending_balance` includes withdrawal holds |
| 50 | GET | `/api/v1/admin/projects` | AdminController@projects | admin | query status | Project, User | projects SELECT paginate 20 | No | |
| 51 | POST | `/api/v1/admin/projects/{project}/approve` | AdminController@approveProject | admin | action req in:approve,reject; moderation_notes nullable max1000 | Project | projects UPDATE status=active (approve) or `ProjectStatus::REJECTED` (**undefined**), moderation_status, moderation_notes, approved_by, approved_at | No | No status precondition; reject does not refund escrow |
| 52 | GET | `/api/v1/admin/users` | AdminController@users | admin | query role, account_type, status | User, Wallet | users SELECT with wallet paginate 20 | No | N+1 unread notifications count |
| 53 | POST | `/api/v1/admin/users/{user}/suspend` | AdminController@suspendUser | admin | action req in:suspend,reinstate,ban | User, AuditLog, PersonalAccessToken | users UPDATE status; audit_logs INSERT (actor_id,target_id,action,metadata); personal_access_tokens DELETE if not reinstate | **Yes** | `getOriginal('status')` read after update may record new value |
| 54 | GET | `/api/v1/admin/audit-logs` | AdminController@auditLogs | admin | — | AuditLog, User | audit_logs SELECT paginate 20 | No | raw paginator |
| 55 | GET | `/api/v1/admin/disputes` | Admin\DisputeController@index | admin | query status | Dispute, Project, Assignment, User | disputes SELECT paginate 20 | No | |
| 56 | POST | `/api/v1/admin/disputes/{dispute}/resolve` | Admin\DisputeController@resolve | admin | `ResolveDisputeRequest`: resolution req Enum(DisputeResolution); resolution_notes req max2000 | Dispute, Reward | disputes UPDATE status=resolved,resolution,resolution_notes,resolved_by,resolved_at; rewards UPDATE status=approved only if `DisputeResolution::RELEASE` (**undefined**) | **Yes** | No fund movement for refund/split |
| 57 | GET | `/api/v1/admin/rewards` | Admin\RewardController@index | finance | query status | Reward, User, Assignment, Project | rewards SELECT paginate 20 | No | |
| 58 | POST | `/api/v1/admin/rewards/{reward}/release` | Admin\RewardController@release | finance | — | Reward, Dispute, Wallet, LedgerEntry | rewards SELECT; disputes SELECT freeze check; rewards UPDATE status=released,platform_fee,net_amount,released_by,released_at; wallets firstOrCreate owner/tester; ledger_entries INSERT escrow_release (debit owner pending) + reward_credit (credit tester net); wallets UPDATE | **Yes** | Commission fee not recorded in ledger |
| 59 | GET | `/api/v1/admin/withdrawals` | Admin\WithdrawalController@index | finance | query status | Withdrawal, User | withdrawals SELECT paginate 20 | No | |
| 60 | POST | `/api/v1/admin/withdrawals/{withdrawal}/process` | Admin\WithdrawalController@process | finance | `ProcessWithdrawalRequest`: action req in:approve,reject,complete; txn_reference req_if complete; rejection_reason req_if reject | Withdrawal, Wallet, LedgerEntry | withdrawals SELECT; wallets SELECT; action reject: ledger_entries withdrawal_refund + pending→available + withdrawals UPDATE rejected; complete: ledger_entries withdrawal_settle debit pending + withdrawals UPDATE completed,txn_reference; approve: withdrawals UPDATE approved | **Yes** | 422 if already completed/rejected |

### 2.10 Webhooks (`PaymentController.php`, `PaymentService.php`)

| # | Method | URL | Controller@method | Auth | Validation | Models | Tables / Columns | Tx | Notes |
|---|---|---|---|---|---|---|---|---|---|
| 61 | POST | `/api/v1/webhooks/sslcommerz` | PaymentController@webhookSuccess | Public | none (all input) | Payment, WebhookEvent, Project, Wallet, LedgerEntry | webhook_events firstOrCreate(event_id,gateway,event_type,payload,status,processed_at); payments SELECT FOR UPDATE; gateway validation HTTP; payments UPDATE status=validated/failed/cancelled,val_id,bank_tran_id,card_type,card_brand,raw_payload,validated_at; projects UPDATE status=pending_approval,funded_at; wallets firstOrCreate; ledger_entries INSERT deposit + escrow_lock; wallets UPDATE | **Yes** | No signature check; sandbox validator accepts any non-empty val_id |
| 62 | GET\|POST | `/api/v1/webhooks/sslcommerz/success` | PaymentController@webhookSuccess | Public | same as #61 with status forced VALID | same | same | Yes | Redirects to FRONTEND_URL if not JSON |
| 63 | GET\|POST | `/api/v1/webhooks/sslcommerz/fail` | PaymentController@webhookFail | Public | status forced FAILED | same | payments UPDATE failed | Yes | |
| 64 | GET\|POST | `/api/v1/webhooks/sslcommerz/cancel` | PaymentController@webhookCancel | Public | status forced CANCELLED | same | payments UPDATE cancelled | Yes | |
| 65 | POST | `/api/v1/webhooks/sslcommerz/ipn` | PaymentController@webhookIpn | Public | none | same as #61 | same as #61 | Yes | Returns raw JSON result |

---

## 3. Web Endpoints (`routes/web.php`, `Web\AuthController`, `Web\PasswordResetController`)

| # | Method | URL | Name | Handler | Middleware | Auth | Tables / Notes |
|---|---|---|---|---|---|---|---|
| W1 | GET | `/` | — | Closure → `marketplace.home` | web | Public | — |
| W2 | GET | `/login` | login | Web\AuthController@loginForm | guest | Guest | — |
| W3 | POST | `/login` | — | Web\AuthController@login | guest | Public | users SELECT/Hash; personal_access_tokens INSERT web-session; session api_token |
| W4 | GET | `/login/worker` | login.worker | loginWorkerForm | guest | Guest | — |
| W5 | POST | `/login/worker` | — | loginWorker | guest | Public | account_type=worker check |
| W6 | GET | `/login/employer` | login.employer | loginEmployerForm | guest | Guest | — |
| W7 | POST | `/login/employer` | — | loginEmployer | guest | Public | account_type=employer check |
| W8 | GET | `/register` | register | registerForm | guest | Guest | — |
| W9 | POST | `/register` | — | register | guest | Public | RegisterRequest → Worker |
| W10 | GET | `/register/worker` | register.worker | registerWorkerForm | guest | Guest | — |
| W11 | POST | `/register/worker` | — | registerWorker | guest | Public | WorkerRegistrationRequest → Worker |
| W12 | GET | `/register/employer` | register.employer | registerEmployerForm | guest | Guest | — |
| W13 | POST | `/register/employer` | — | registerEmployer | guest | Public | EmployerRegistrationRequest → Employer |
| W14 | GET | `/forgot-password` | password.request | PasswordResetController@forgotForm | guest | Guest | — |
| W15 | POST | `/forgot-password` | password.email | PasswordResetController@send | guest | Public | password_reset_tokens |
| W16 | GET | `/reset-password/{token}` | password.reset | PasswordResetController@resetForm | guest | Guest | — |
| W17 | POST | `/reset-password` | password.update | PasswordResetController@reset | guest | Public | users UPDATE password |
| W18 | POST | `/logout` | logout | Web\AuthController@logout | auth | Session | personal_access_tokens DELETE web-session |
| W19 | GET | `/marketplace` | — | Closure | web | Public | view only (JS calls GET /api/v1/projects) |
| W20 | GET | `/marketplace/{id}` | — | Closure | web | Public | view only |
| W21 | GET | `/jobs` | — | Closure | web | Public | alias of marketplace.index |
| W22 | GET | `/freelancers` | — | Closure | web | Public | placeholder; no backend endpoint |
| W23 | GET | `/services` | — | Closure | web | Public | placeholder; no backend endpoint |
| W24 | GET | `/my-projects` | — | Closure | auth | Session | view; JS `/projects/mine` |
| W25 | GET | `/my-projects/create` | — | Closure | auth | Session | view; JS POST `/projects` |
| W26 | GET | `/my-projects/{id}/applicants` | — | Closure | auth | Session | view; JS `/projects/{id}` + `/applicants` |
| W27 | GET | `/my-applications` | — | Closure | auth | Session | view; JS `/applications/mine` |
| W28 | GET | `/my-assignments` | — | Closure | auth | Session | view; JS `/assignments/mine` |
| W29 | GET | `/assignments/{id}` | — | Closure | auth | Session | view; JS `/assignments/{id}` |
| W30 | GET | `/wallet` | — | Closure | auth | Session | view; JS `/wallet`, `/wallet/transactions`, `/withdrawals/mine` |
| W31 | GET | `/notifications` | — | Closure | auth | Session | view; JS `/notifications` |
| W32 | GET | `/disputes` | — | Closure | auth | Session | view; JS `/disputes/mine` |
| W33 | GET | `/profile` | — | Closure | auth | Session | view; JS `/me`, `/me/devices` |
| W34 | GET | `/payment/success` | — | Closure | auth | Session | view |
| W35 | GET | `/payment/failed` | — | Closure | auth | Session | view |
| W36 | GET | `/worker/dashboard` | — | Closure | auth, active.account, account_type:worker | Session | view; JS `/me`,`/applications/mine`,`/assignments/mine`,`/wallet` |
| W37 | GET | `/dashboard/worker` | — | Closure | auth, active.account, account_type:worker | Session | alias |
| W38 | GET | `/employer/dashboard` | — | Closure | auth, active.account, account_type:employer | Session | view; JS `/me`,`/projects/mine`,`/wallet` |
| W39 | GET | `/dashboard/employer` | — | Closure | auth, active.account, account_type:employer | Session | alias |
| W40 | GET | `/admin` | — | Closure | auth, active.account, account_type:admin | Session | view; JS admin endpoints |

**Framework routes** (not application logic): `GET _boost/browser-logs`, `GET sanctum/csrf-cookie`, `GET|PUT storage/{path}`, `GET up`.

---

## 4. Frontend → API Contract Cross-Check

Source: `resources/js/api.js` (mirrored in `public/js/api.js`) and Blade inline scripts.

| Frontend call | Target | Exists? |
|---|---|---|
| `api.deleteProject(id)` → `DELETE /projects/{id}` | No DELETE route or controller method | **Missing** (view `projects/index.blade.php:77` calls it) |
| `api.rejectAssignment(id, reason)` | No method in `api.js`, no route, no controller method | **Missing** (view `assignments/show.blade.php:122`) |
| `api.submitReview(aid,d)` → `POST /reviews` | Route exists; no UI invokes it | Backend only |
| `api.openDispute(d)` → `POST /disputes` | Route exists | OK |
| `reviewDayReject` sends `status='resubmit_requested'` | `ReviewDayRequest` validates `Enum(AssignmentDayStatus)` which lacks it | **Contract mismatch** |
| Bug UI checks `b.status==='reported'` | Backend stores default `open` (`BugStatus::Open`) | **Contract mismatch** |
| Assignment UI checks `a.status==='completion_requested'` | Backend enum lacks `completion_requested` | **Contract mismatch** |
| `freelancers`/`services` pages | No public directory/services API | Placeholder |
| Admin UI calls all 14 admin endpoints | All exist | OK |

---

## 5. Endpoints with Missing/Unused Features

- **No public freelancer directory** endpoint (page is placeholder).
- **No project delete** endpoint (frontend expects one).
- **No assignment reject** endpoint (frontend expects one).
- **No notification generation** anywhere in code (only read/mark endpoints).
- **No messaging/conversation** endpoints (legacy tables only).
- **No email verification** endpoints (intentionally disabled; tests assert 404).
- **No categories/skills management** endpoints (category is free string; skills are JSON).
- **No file/attachment upload** for projects (only day screenshots, bug evidence, dispute evidence).
- **No `marketplace:daily-scheduler` schedule registration** in `routes/console.php`.
