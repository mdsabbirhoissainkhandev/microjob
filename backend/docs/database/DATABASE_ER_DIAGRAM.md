# MicroJob — Database ER Diagram

> Mermaid ER diagrams of the **recommended** schema: Laravel-managed tables (as-is plus recommended modifications) and the proposed additions. Legacy tables are excluded (see `DATABASE_LEGACY_AUDIT.md`). Read-only analysis; no schema changes applied.

## 1. Core Marketplace Domain

```mermaid
erDiagram
    USERS ||--o| WALLETS : "owns"
    USERS ||--o| WORKER_PROFILES : "has worker profile"
    USERS ||--o| EMPLOYER_PROFILES : "has employer profile"
    USERS ||--o{ DEVICES : "registers"
    USERS ||--o{ PROJECTS : "owns (owner_id)"
    USERS ||--o{ APPLICATIONS : "submits (tester_id)"
    USERS ||--o{ ASSIGNMENTS : "performs (tester_id)"
    USERS ||--o{ BUG_REPORTS : "reports (tester_id)"
    USERS ||--o{ REVIEWS : "writes (reviewer_id)"
    USERS ||--o{ REVIEWS : "receives (reviewee_id)"
    USERS ||--o{ DISPUTES : "opens (opened_by)"
    USERS ||--o{ NOTIFICATIONS : "notifiable"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "tokenable"

    PROJECTS ||--o{ APPLICATIONS : "receives"
    PROJECTS ||--o{ ASSIGNMENTS : "has"
    PROJECTS ||--o{ PAYMENTS : "funded by"
    PROJECTS ||--o{ DISPUTES : "disputed in"
    USERS ||--o{ PROJECTS : "approves (approved_by)"

    DEVICES ||--o{ APPLICATIONS : "used in (device_id)"
    APPLICATIONS ||--o| ASSIGNMENTS : "becomes (application_id)"
    ASSIGNMENTS ||--o{ ASSIGNMENT_DAYS : "has 14 days"
    ASSIGNMENTS ||--o{ BUG_REPORTS : "has bugs"
    ASSIGNMENTS ||--o| REWARDS : "earns"
    ASSIGNMENTS ||--o{ REVIEWS : "reviewed in"
    ASSIGNMENTS ||--o{ DISPUTES : "disputed in"

    USERS ||--o{ ASSIGNMENT_DAYS : "reviews (reviewed_by)"
    USERS ||--o{ BUG_REPORTS : "reviews (reviewed_by)"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        enum account_type
        enum role
        enum status
        enum onboarding_status
        varchar country
        varchar avatar
        text bio
        json skills
        varchar experience
        timestamp email_verified_at
        timestamp created_at
        timestamp updated_at
    }

    WORKER_PROFILES {
        bigint id PK
        bigint user_id UK FK
        varchar professional_title
        text bio
        varchar country
        varchar profile_photo
        varchar experience_level
        varchar portfolio_url
        tinyint profile_completion
    }

    EMPLOYER_PROFILES {
        bigint id PK
        bigint user_id UK FK
        varchar company_name
        varchar company_website
        text company_description
        varchar industry
        varchar country
        varchar company_logo
    }

    DEVICES {
        bigint id PK
        bigint user_id FK
        varchar type
        varchar model
        varchar os_version
    }

    PROJECTS {
        bigint id PK
        bigint owner_id FK
        bigint approved_by FK
        varchar title
        text description
        varchar category
        text requirements
        bigint reward_per_tester
        int max_testers
        bigint budget
        int duration_days
        varchar status
        varchar moderation_status
        text moderation_notes
        timestamp approved_at
        timestamp funded_at
    }

    APPLICATIONS {
        bigint id PK
        bigint project_id FK
        bigint tester_id FK
        bigint device_id FK
        text message
        varchar status
    }

    ASSIGNMENTS {
        bigint id PK
        bigint project_id FK
        bigint tester_id FK
        bigint application_id FK
        varchar status
        timestamp start_date
        timestamp end_date
        timestamp completed_at
        timestamp approved_at
    }

    ASSIGNMENT_DAYS {
        bigint id PK
        bigint assignment_id FK
        bigint reviewed_by FK
        tinyint day_number
        date scheduled_date
        varchar status
        varchar screenshot_path
        text feedback
        timestamp reviewed_at
        text review_feedback
        timestamp submitted_at
    }

    BUG_REPORTS {
        bigint id PK
        bigint assignment_id FK
        bigint tester_id FK
        bigint reviewed_by FK
        varchar title
        text description
        varchar severity
        text steps_to_reproduce
        varchar evidence_path
        varchar status
        timestamp reviewed_at
        text review_comment
    }

    REVIEWS {
        bigint id PK
        bigint assignment_id FK
        bigint reviewer_id FK
        bigint reviewee_id FK
        tinyint rating
        text comment
    }

    NOTIFICATIONS {
        char id PK
        varchar type
        varchar notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        varchar tokenable_type
        bigint tokenable_id
        text name
        varchar token UK
        text abilities
        timestamp expires_at
    }
```

## 2. Financial Domain

```mermaid
erDiagram
    USERS ||--o| WALLETS : "owns"
    WALLETS ||--o{ LEDGER_ENTRIES : "records"
    USERS ||--o{ PAYMENTS : "pays"
    PROJECTS ||--o{ PAYMENTS : "funded by"
    USERS ||--o{ WITHDRAWALS : "requests"
    USERS ||--o{ WITHDRAWALS : "processes (processed_by)"
    ASSIGNMENTS ||--o| REWARDS : "earns"
    USERS ||--o{ REWARDS : "receives (user_id)"
    USERS ||--o{ REWARDS : "releases (released_by)"
    USERS ||--o{ DISPUTES : "opens"
    PROJECTS ||--o{ DISPUTES : "in"
    ASSIGNMENTS ||--o{ DISPUTES : "in"
    USERS ||--o{ DISPUTES : "resolves (resolved_by)"
    LEDGER_ENTRIES }o--|| WALLETS : "belongs to"
    WEBHOOK_EVENTS ||--o{ PAYMENTS : "records (logical)"

    WALLETS {
        bigint id PK
        bigint user_id UK FK
        bigint available_balance
        bigint pending_balance
        bigint withdrawal_hold_balance
        varchar currency
    }

    LEDGER_ENTRIES {
        bigint id PK
        bigint wallet_id FK
        varchar type
        bigint amount
        varchar direction
        varchar reference_type
        bigint reference_id
        varchar idempotency_key UK
        bigint balance_after
        text description
        timestamp created_at
    }

    PAYMENTS {
        bigint id PK
        bigint project_id FK
        bigint user_id FK
        varchar tran_id UK
        varchar val_id
        bigint amount
        varchar currency
        varchar status
        json raw_payload
        varchar bank_tran_id
        varchar card_type
        varchar card_brand
        text error_message
        timestamp validated_at
    }

    WITHDRAWALS {
        bigint id PK
        bigint user_id FK
        bigint processed_by FK
        bigint amount
        varchar payout_method
        json account_details
        varchar status
        varchar txn_reference
        timestamp processed_at
        text rejection_reason
    }

    REWARDS {
        bigint id PK
        bigint assignment_id UK FK
        bigint user_id FK
        bigint released_by FK
        bigint amount
        varchar status
        bigint platform_fee
        bigint net_amount
        timestamp released_at
    }

    DISPUTES {
        bigint id PK
        bigint project_id FK
        bigint assignment_id FK
        bigint opened_by FK
        bigint resolved_by FK
        varchar reason
        text description
        varchar evidence_path
        varchar status
        boolean freeze_reward
        varchar resolution
        text resolution_notes
        timestamp resolved_at
    }

    WEBHOOK_EVENTS {
        bigint id PK
        varchar event_id UK
        varchar gateway
        varchar event_type
        json payload
        varchar status
        text error_message
        timestamp processed_at
    }
```

## 3. Administrative Domain

```mermaid
erDiagram
    USERS ||--o{ AUDIT_LOGS : "actor_id"
    USERS ||--o{ AUDIT_LOGS : "target_id"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "tokenable"
    USERS ||--o{ PASSWORD_RESET_TOKENS : "email (logical)"
    USERS ||--o{ SESSIONS : "user_id (logical)"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        enum account_type
        enum role
        enum status
        enum onboarding_status
        timestamp email_verified_at
        timestamp suspended_at
        timestamp last_login_at
        timestamp deleted_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        bigint target_id FK
        varchar action
        json metadata
        varchar ip_address
        varchar user_agent
        timestamp created_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        varchar tokenable_type
        bigint tokenable_id
        text name
        varchar token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at
    }

    SESSIONS {
        varchar id PK
        bigint user_id
        varchar ip_address
        text user_agent
        longtext payload
        int last_activity
    }
```

## 4. Recommended Additions (dashed = proposed)

```mermaid
erDiagram
    PROJECTS ||--o{ PROJECT_STATUS_HISTORY : "tracks (proposed)"
    DISPUTES ||--o{ DISPUTE_EVIDENCE : "has (proposed)"
    DISPUTES ||--o{ DISPUTE_EVENTS : "has (proposed)"
    CATEGORIES ||--o{ PROJECTS : "classifies (proposed)"
    USERS ||--o{ USER_SKILLS : "has (proposed)"
    SKILLS ||--o{ USER_SKILLS : "used by (proposed)"
    USERS ||--o{ NOTIFICATION_PREFERENCES : "sets (proposed)"

    PROJECT_STATUS_HISTORY {
        bigint id PK
        bigint project_id FK
        bigint changed_by FK
        varchar from_status
        varchar to_status
        text notes
        timestamp created_at
    }

    DISPUTE_EVIDENCE {
        bigint id PK
        bigint dispute_id FK
        bigint uploaded_by FK
        varchar path
        varchar original_name
        varchar mime_type
        bigint size_bytes
    }

    DISPUTE_EVENTS {
        bigint id PK
        bigint dispute_id FK
        bigint actor_id FK
        varchar action
        json metadata
        timestamp created_at
    }

    CATEGORIES {
        int id PK
        int parent_id FK
        varchar name
        varchar slug UK
        boolean is_active
    }

    SKILLS {
        int id PK
        varchar name UK
        varchar slug UK
    }

    USER_SKILLS {
        bigint user_id PK FK
        int skill_id PK FK
        enum level
    }

    NOTIFICATION_PREFERENCES {
        bigint id PK
        bigint user_id FK
        varchar channel
        boolean enabled
    }
```

## 5. Relationship Legend

| Symbol | Meaning |
|---|---|
| `||--o|` | one-to-zero-or-one |
| `||--o{` | one-to-zero-or-many |
| `}o--||` | many-to-one |
| `UK` | unique key |
| `FK` | foreign key |
| `PK` | primary key |

## 6. Current vs Recommended Schema Notes

- All tables in §1–§3 exist today except the recommended `wallets.withdrawal_hold_balance` column, `audit_logs.ip_address`/`user_agent` columns, and widened URL columns.
- §4 tables are **proposed only**; none exist and none are required for current endpoints.
- `legacy_*` and the 22 legacy tables are intentionally omitted; see `DATABASE_LEGACY_AUDIT.md` for their relationships and disposition.
