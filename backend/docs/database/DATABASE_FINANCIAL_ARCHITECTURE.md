# MicroJob — Financial Architecture

> Analysis of the money model, ledger design, transaction flows, and gaps based on `LedgerService`, `PaymentService`, `PaymentController`, `WithdrawalController`, `Admin\RewardController`, `Admin\WithdrawalController`, `SSLCommerzPaymentGateway`, migrations, and tests. Read-only analysis.

## 1. Money Representation

| Rule | Implementation | Verified |
|---|---|---|
| Currency | BDT (`config/marketplace.php`, `wallets.currency` default BDT) | Yes |
| Unit | Integer **poisha** (1 BDT = 100 poisha) in `wallets`, `ledger_entries`, `payments`, `withdrawals`, `rewards`, `projects.reward_per_tester`, `projects.budget` | Yes |
| Type | `bigint unsigned` for balances/amounts | Yes |
| No FLOAT/DOUBLE | No float columns in Laravel-managed financial tables | Yes |
| Gateway conversion | SSLCommerz receives `amount / 100` formatted to 2 decimals; validator compares `(float) remoteAmount === (float) decimalAmount` | `SSLCommerzPaymentGateway:28,80` |
| Commission | `config('marketplace.commission_percentage')` default 10 | `config/marketplace.php:4` |
| Min withdrawal | 50,000 poisha = 500 BDT | `StoreWithdrawalRequest:17` |
| Min reward | 1,000 poisha = 10 BDT | `StoreProjectRequest:19` |

## 2. Wallet Model

| Column | Role |
|---|---|
| `available_balance` | Spendable/withdrawable funds |
| `pending_balance` | **Conflates** escrow holds (project funding) and withdrawal holds |
| `currency` | BDT |

One wallet per user (`UNIQUE user_id`), auto-created on registration (`RegistrationService`) and lazily via `firstOrCreate` in wallet/withdrawal/reward/payment paths.

**Gap:** `pending_balance` mixes two liabilities. Admin `total_escrow_held = SUM(pending_balance)` (`AdminController@stats`) therefore includes withdrawal holds. Recommendation: separate `withdrawal_hold_balance` or compute escrow as `pending − open withdrawal holds`.

## 3. Ledger Design

`ledger_entries` is an append-only journal:

| Column | Purpose |
|---|---|
| `wallet_id` | Owner wallet (FK CASCADE) |
| `type` | `LedgerEntryType` enum (deposit, escrow_lock, escrow_release, commission, withdrawal_request/complete/reject/hold/refund/settle, refund, dispute_resolution, reward_credit) |
| `amount` | Poisha |
| `direction` | `credit` / `debit` |
| `reference_type` / `reference_id` | Polymorphic link to Project, Payment, Reward, Withdrawal, Dispute |
| `idempotency_key` | UNIQUE; prevents duplicate posting |
| `balance_after` | Balance of the affected bucket after operation |
| `description` | Human note |

### LedgerService operations (all `DB::transaction`, wallet `lockForUpdate`, idempotent)

| Method | Effect | `balance_after` recorded |
|---|---|---|
| `credit(wallet, amount, type, key, ref, desc, toPending=false)` | +available or +pending | affected bucket |
| `debit(wallet, amount, type, key, ref, desc, fromPending=false)` | −available or −pending (throws `InsufficientFundsException`) | affected bucket |
| `transferAvailableToPending(...)` | available −, pending + | available |
| `transferPendingToAvailable(...)` | pending −, available + | available |

**Observations**
- `transferAvailableToPending` records a single DEBIT entry with `balance_after = available`; it does not create a matching credit entry for the pending bucket (single-entry movement, not strict double-entry across accounts).
- `transferPendingToAvailable` records a single CREDIT entry with `balance_after = available`.
- No `balance_after` for the pending side in transfer entries; auditing pending balance requires replaying.
- All mutations go through `LedgerService` except initial wallet creation (zero) and direct wallet updates only inside `LedgerService`. Verified no other controller writes balances.

## 4. Money Flows

### 4.1 Project funding (deposit → escrow)

```
Owner → POST /projects/{id}/fund
  PaymentService::initiateProjectFunding
    INSERT payments(status=pending, amount=project.budget, tran_id)
    gateway initiate → gateway_url

Gateway → webhook (success/ipn)
  PaymentService::handlePaymentCallback (DB::transaction)
    INSERT webhook_events(event_id unique)
    SELECT payments FOR UPDATE
    validate gateway (see security gap)
    UPDATE payments status=validated, val_id, ...
    SELECT projects FOR UPDATE
    UPDATE projects status=pending_approval, funded_at=now
    Wallet firstOrCreate(owner)
    ledger credit owner available (type=deposit, key=dep_<tran>)
    ledger transfer available→pending (type=escrow_lock, key=escrow_lock_<tran>)
```

Result: owner `available` unchanged net (credit then transfer), `pending` += budget. One `deposit` credit and one `escrow_lock` debit entry. No separate pending credit entry.

### 4.2 Application → Assignment → Reward lifecycle

```
Owner accepts application
  DB::transaction
    lock project row; count accepted/active assignments < max_testers
    applications.status = accepted
    INSERT assignments(status=accepted)
    INSERT 14 assignment_days(status=pending)

Owner starts assignment
  UPDATE assignments(status=active, start_date, end_date=+14d)
  UPDATE assignment_days.scheduled_date

Tester submits days / Owner reviews days
  assignment_days status: pending → submitted → approved

Tester requests completion (14 approved days)
  UPDATE assignments(status=completion_requested)  ← undefined enum (broken)
  INSERT rewards(assignment_id, user_id=tester, amount=project.reward_per_tester, status=pending)

Owner approves completion
  UPDATE assignments(status=approved, approved_at)
  UPDATE rewards(status=approved)
```

### 4.3 Reward release (escrow → tester)

```
Finance → POST /admin/rewards/{id}/release
  guard: status approved; no open/under_review dispute with freeze_reward
  DB::transaction
    fee = round(amount * commission% / 100); net = amount - fee
    UPDATE rewards(status=released, platform_fee=fee, net_amount=net, released_by, released_at)
    ownerWallet = firstOrCreate(owner)
    testerWallet = firstOrCreate(tester)
    ledger debit owner pending (type=escrow_release, key=escrow_rel_<reward>, fromPending=true)
    ledger credit tester available (type=reward_credit, key=reward_cred_<reward>)
```

**Gap:** platform fee is not posted to any ledger/wallet (no `commission` entry); `LedgerEntryType::Commission` exists but is unused.

### 4.4 Withdrawals

```
User → POST /withdrawals
  guard: wallet.available >= amount
  DB::transaction
    INSERT withdrawals(status=requested, amount, payout_method, account_details)
    ledger transfer available→pending (type=withdrawal_hold, key=w_hold_<id>)

Finance → POST /admin/withdrawals/{id}/process
  guard: not completed/rejected
  DB::transaction
    reject:  ledger transfer pending→available (withdrawal_refund, key=w_ref_<id>)
             UPDATE withdrawals(status=rejected, rejection_reason, processed_by, processed_at)
    complete: ledger debit pending (withdrawal_settle, key=w_set_<id>, fromPending=true)
             UPDATE withdrawals(status=completed, txn_reference, processed_by, processed_at)
    approve: UPDATE withdrawals(status=approved, processed_by, processed_at)
```

### 4.5 Disputes (broken/incomplete)

```
POST /disputes (owner/tester/admin)
  DB::transaction
    INSERT disputes(status=open, freeze_reward)
    if freeze && assignment.reward: UPDATE rewards.status = FROZEN  ← undefined enum (broken)

Admin resolve
  guard: status != resolved
  DB::transaction
    UPDATE disputes(status=resolved, resolution, resolution_notes, resolved_by, resolved_at)
    if resolution == DisputeResolution::RELEASE  ← undefined (broken)
       UPDATE rewards.status = approved
```

**Gaps:**
- No ledger movement on `refund_to_owner` (should release owner pending back to available) or `split` (should split between owner and tester).
- No `dispute_resolution` ledger entry is ever posted despite the enum value existing.
- No `RewardStatus::Frozen` value.
- Freeze check in release looks at `disputes.freeze_reward=true` and open/under_review; consistent, but reward status never set to frozen.

### 4.6 Cancelled project / scheduler

```
POST /projects/{id}/cancel → UPDATE projects.status=cancelled (no refund)

php artisan marketplace:daily-scheduler
  expire assignments where status=active and end_date < now()  ← undefined EXPIRED enum
  for each cancelled project:
    refund ENTIRE owner wallet.pending_balance to available   ← over-refunds other projects/holds
```

**Gaps:** endpoint cancel does not refund escrow; scheduler refund is not scoped to the project; command not scheduled in `routes/console.php`; uses undefined enum.

## 5. Idempotency & Concurrency

| Operation | Idempotency key | Lock |
|---|---|---|
| Deposit | `dep_<tran_id>` | payment row FOR UPDATE, wallet FOR UPDATE |
| Escrow lock | `escrow_lock_<tran_id>` | same |
| Escrow release | `escrow_rel_<reward_id>` | reward not locked; wallet FOR UPDATE |
| Reward credit | `reward_cred_<reward_id>` | wallet FOR UPDATE |
| Withdrawal hold | `w_hold_<withdrawal_id>` | wallet FOR UPDATE |
| Withdrawal refund | `w_ref_<withdrawal_id>` | wallet FOR UPDATE |
| Withdrawal settle | `w_set_<withdrawal_id>` | wallet FOR UPDATE |
| Webhook dedup | `webhook_events.event_id` unique | payment FOR UPDATE |
| Scheduler refund | `refund_cancel_prj_<project_id>` | wallet FOR UPDATE |

**Concurrency notes**
- Reward release does not lock the reward row; two concurrent releases could both pass the status check before either updates. Ledger idempotency prevents duplicate entries, but the second transaction may hit unique violations or double-update. Recommend `Reward::whereKey($id)->lockForUpdate()->first()`.
- Withdrawal process similarly does not lock withdrawal row; recommend lock.
- Application apply slot check lacks lock; accept path locks project. Recommend locking project in apply too.

## 6. Financial Constraints & Integrity

| Constraint | Status |
|---|---|
| Wallet balances non-negative | App-enforced only; **no DB CHECK on MariaDB** |
| Amounts non-negative | App-enforced; no DB CHECK |
| Ledger immutability | No update/delete code; no DB trigger |
| Wallet uniqueness | UNIQUE user_id |
| Idempotency | UNIQUE idempotency_key |
| Payment tran uniqueness | UNIQUE tran_id |
| Reward per assignment | UNIQUE assignment_id |
| Withdrawal state transitions | App guard only |
| Reward frozen block | App query on disputes |

## 7. Reconciliation Queries (for future verification)

```sql
-- Wallet balance must equal sum of ledger entries (by direction)
SELECT w.id, w.available_balance, w.pending_balance,
       COALESCE(SUM(CASE WHEN le.direction='credit' THEN le.amount ELSE 0 END),0) AS credits,
       COALESCE(SUM(CASE WHEN le.direction='debit'  THEN le.amount ELSE 0 END),0) AS debits
FROM wallets w LEFT JOIN ledger_entries le ON le.wallet_id = w.id
GROUP BY w.id;

-- Rewards released but no matching ledger entries
SELECT r.id FROM rewards r
WHERE r.status='released'
  AND NOT EXISTS (SELECT 1 FROM ledger_entries le WHERE le.idempotency_key IN (CONCAT('escrow_rel_', r.id), CONCAT('reward_cred_', r.id)));

-- Open disputes freezing rewards
SELECT d.id, d.assignment_id, r.id AS reward_id, r.status
FROM disputes d JOIN rewards r ON r.assignment_id = d.assignment_id
WHERE d.freeze_reward = 1 AND d.status IN ('open','under_review');
```

(Note: `ledger_entries` stores `balance_after` per bucket, and transfer entries are single-sided; reconciliation must account for transfer semantics.)

## 8. Financial Gaps Index

| ID | Severity | Gap | Fix |
|---|---|---|---|
| FIN-01 | CRITICAL | Webhook sandbox validation bypass | Verify signature; remove sandbox auto-accept in prod |
| FIN-02 | HIGH | Dispute resolution no ledger movement | Post `dispute_resolution` entries for release/refund/split |
| FIN-03 | HIGH | Missing DB CHECK constraints (MariaDB) | Add non-negative/range checks |
| FIN-04 | HIGH | Cascade deletes erase ledger via wallet/user | Soft deletes / RESTRICT |
| FIN-05 | HIGH | Scheduler refunds entire pending balance | Scope refund to project escrow |
| FIN-06 | HIGH | Project cancel endpoint no escrow refund | Refund escrow on cancel (per project) |
| FIN-07 | MEDIUM | Commission not posted to ledger | Add platform wallet + `commission` entry |
| FIN-08 | MEDIUM | `pending_balance` conflates escrow and withdrawal holds | Separate buckets or derive escrow |
| FIN-09 | MEDIUM | Reward/withdrawal rows not locked during processing | `lockForUpdate` |
| FIN-10 | MEDIUM | `RewardStatus::FROZEN` / `AssignmentStatus::EXPIRED` undefined | Add enum cases |
| FIN-11 | MEDIUM | Apply slot check race | Lock project in apply |
| FIN-12 | LOW | Transfer entries single-sided (no pending balance_after) | Optional paired entries or richer ledger |
| FIN-13 | LOW | Scheduler not registered in `routes/console.php` | Schedule daily |
| FIN-14 | LOW | Refund enum types unused (`refund`, `dispute_resolution`, `commission`, `withdrawal_request`, etc.) | Use or remove |
