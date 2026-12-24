-- MicroJob schema, v2: table and relationship names follow the endpoint mapping document.
-- Columns marked "-- assumed" are not named there: check them against the live database.
-- Legacy and legacy_* tables are left out. Money is integer poisha (assumed).
-- Creates a NEW database, microjob_design, and fails if it already exists.

CREATE DATABASE microjob_design CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE microjob_design;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL, -- assumed
  email VARCHAR(255) NOT NULL, -- assumed
  phone VARCHAR(255) NULL,
  email_verified_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  password VARCHAR(255) NOT NULL, -- assumed
  account_type VARCHAR(32) NOT NULL, -- assumed
  role VARCHAR(32) NULL, -- assumed
  status VARCHAR(32) NOT NULL DEFAULT 'active', -- assumed
  avatar VARCHAR(2048) NULL,
  bio TEXT NULL,
  skills LONGTEXT NULL,
  suspended_at TIMESTAMP NULL DEFAULT NULL,
  last_login_at TIMESTAMP NULL DEFAULT NULL,
  remember_token VARCHAR(255) NULL, -- assumed
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY users_email_unique (email),
  KEY users_type_status (account_type, status)
) ENGINE=InnoDB;

CREATE TABLE worker_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  portfolio_url VARCHAR(2048) NULL,
  profile_photo VARCHAR(2048) NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY worker_profiles_user_unique (user_id),
  CONSTRAINT worker_profiles_user_id_fk FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE employer_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  company_name VARCHAR(255) NULL, -- assumed
  company_website VARCHAR(2048) NULL,
  company_logo VARCHAR(2048) NULL,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY employer_profiles_user_unique (user_id),
  CONSTRAINT employer_profiles_user_id_fk FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE devices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NULL, -- assumed
  platform VARCHAR(32) NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  KEY devices_user (user_id),
  CONSTRAINT devices_user_id_fk FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE wallets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  balance_poisha BIGINT UNSIGNED NOT NULL DEFAULT 0, -- assumed
  pending_poisha BIGINT UNSIGNED NOT NULL DEFAULT 0, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY wallets_user_unique (user_id),
  CONSTRAINT wallets_user_id_fk FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE projects (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  owner_id BIGINT UNSIGNED NOT NULL,
  approved_by BIGINT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL, -- assumed
  description TEXT NOT NULL, -- assumed
  category VARCHAR(255) NULL,
  status VARCHAR(255) NOT NULL DEFAULT 'draft', -- assumed
  budget_poisha BIGINT UNSIGNED NOT NULL, -- assumed
  reward_poisha BIGINT UNSIGNED NOT NULL, -- assumed
  worker_limit INT UNSIGNED NOT NULL DEFAULT 1, -- assumed
  approved_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  KEY projects_status (status, created_at),
  KEY projects_owner (owner_id, status),
  CONSTRAINT projects_owner_id_fk FOREIGN KEY (owner_id) REFERENCES users (id),
  CONSTRAINT projects_approved_by_fk FOREIGN KEY (approved_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE applications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  tester_id BIGINT UNSIGNED NOT NULL,
  device_id BIGINT UNSIGNED NULL,
  cover_note TEXT NULL, -- assumed
  status VARCHAR(32) NOT NULL DEFAULT 'pending', -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY applications_project_tester_unique (project_id, tester_id),
  KEY applications_tester (tester_id, status),
  CONSTRAINT applications_project_id_fk FOREIGN KEY (project_id) REFERENCES projects (id),
  CONSTRAINT applications_tester_id_fk FOREIGN KEY (tester_id) REFERENCES users (id),
  CONSTRAINT applications_device_id_fk FOREIGN KEY (device_id) REFERENCES devices (id)
) ENGINE=InnoDB;

CREATE TABLE assignments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  tester_id BIGINT UNSIGNED NOT NULL,
  application_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'assigned', -- assumed
  started_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  completed_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY assignments_project_tester_unique (project_id, tester_id),
  UNIQUE KEY assignments_application_unique (application_id),
  KEY assignments_tester (tester_id, status),
  CONSTRAINT assignments_project_id_fk FOREIGN KEY (project_id) REFERENCES projects (id),
  CONSTRAINT assignments_tester_id_fk FOREIGN KEY (tester_id) REFERENCES users (id),
  CONSTRAINT assignments_application_id_fk FOREIGN KEY (application_id) REFERENCES applications (id)
) ENGINE=InnoDB;

CREATE TABLE assignment_days (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  assignment_id BIGINT UNSIGNED NOT NULL,
  day_number INT UNSIGNED NOT NULL, -- assumed
  status VARCHAR(32) NOT NULL DEFAULT 'pending',
  note TEXT NULL, -- assumed
  reviewed_by BIGINT UNSIGNED NULL,
  submitted_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  reviewed_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY assignment_days_unique (assignment_id, day_number),
  CHECK (day_number BETWEEN 1 AND 14),
  CONSTRAINT assignment_days_assignment_id_fk FOREIGN KEY (assignment_id) REFERENCES assignments (id),
  CONSTRAINT assignment_days_reviewed_by_fk FOREIGN KEY (reviewed_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE bug_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  assignment_id BIGINT UNSIGNED NOT NULL,
  tester_id BIGINT UNSIGNED NOT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL, -- assumed
  description TEXT NOT NULL, -- assumed
  status VARCHAR(32) NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  KEY bug_reports_assignment (assignment_id, status),
  CONSTRAINT bug_reports_assignment_id_fk FOREIGN KEY (assignment_id) REFERENCES assignments (id),
  CONSTRAINT bug_reports_tester_id_fk FOREIGN KEY (tester_id) REFERENCES users (id),
  CONSTRAINT bug_reports_reviewed_by_fk FOREIGN KEY (reviewed_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE ledger_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  wallet_id BIGINT UNSIGNED NOT NULL,
  type VARCHAR(32) NOT NULL, -- assumed
  amount_poisha BIGINT UNSIGNED NOT NULL, -- assumed
  reference_type VARCHAR(255) NULL,
  reference_id BIGINT UNSIGNED NULL,
  idempotency_key VARCHAR(255) NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY ledger_idempotency_unique (idempotency_key),
  KEY ledger_wallet (wallet_id, created_at),
  KEY ledger_reference (reference_type, reference_id),
  CONSTRAINT ledger_entries_wallet_id_fk FOREIGN KEY (wallet_id) REFERENCES wallets (id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  transaction_id VARCHAR(255) NOT NULL, -- assumed
  amount_poisha BIGINT UNSIGNED NOT NULL, -- assumed
  status VARCHAR(32) NOT NULL DEFAULT 'pending', -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY payments_transaction_unique (transaction_id),
  KEY payments_status (status, created_at),
  CONSTRAINT payments_project_id_fk FOREIGN KEY (project_id) REFERENCES projects (id),
  CONSTRAINT payments_user_id_fk FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE withdrawals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  processed_by BIGINT UNSIGNED NULL,
  amount_poisha BIGINT UNSIGNED NOT NULL, -- assumed
  method VARCHAR(32) NOT NULL, -- assumed
  account_details TEXT NOT NULL, -- assumed
  status VARCHAR(32) NOT NULL DEFAULT 'pending', -- assumed
  processed_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  KEY withdrawals_user (user_id, created_at),
  KEY withdrawals_status (status, created_at),
  CONSTRAINT withdrawals_user_id_fk FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT withdrawals_processed_by_fk FOREIGN KEY (processed_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE rewards (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  assignment_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  released_by BIGINT UNSIGNED NULL,
  amount_poisha BIGINT UNSIGNED NOT NULL, -- assumed
  status VARCHAR(32) NOT NULL DEFAULT 'pending',
  released_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY rewards_assignment_unique (assignment_id),
  KEY rewards_status (status, created_at),
  CONSTRAINT rewards_assignment_id_fk FOREIGN KEY (assignment_id) REFERENCES assignments (id),
  CONSTRAINT rewards_user_id_fk FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT rewards_released_by_fk FOREIGN KEY (released_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE disputes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  assignment_id BIGINT UNSIGNED NULL,
  opened_by BIGINT UNSIGNED NOT NULL,
  resolved_by BIGINT UNSIGNED NULL,
  reason TEXT NOT NULL, -- assumed
  status VARCHAR(32) NOT NULL DEFAULT 'open', -- assumed
  resolution VARCHAR(32) NULL, -- assumed
  resolved_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  KEY disputes_status (status, created_at),
  CONSTRAINT disputes_project_id_fk FOREIGN KEY (project_id) REFERENCES projects (id),
  CONSTRAINT disputes_assignment_id_fk FOREIGN KEY (assignment_id) REFERENCES assignments (id),
  CONSTRAINT disputes_opened_by_fk FOREIGN KEY (opened_by) REFERENCES users (id),
  CONSTRAINT disputes_resolved_by_fk FOREIGN KEY (resolved_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  assignment_id BIGINT UNSIGNED NOT NULL,
  reviewer_id BIGINT UNSIGNED NOT NULL,
  reviewee_id BIGINT UNSIGNED NOT NULL,
  rating INT UNSIGNED NOT NULL, -- assumed
  comment TEXT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY reviews_assignment_reviewer_unique (assignment_id, reviewer_id),
  KEY reviews_reviewee (reviewee_id),
  CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT reviews_assignment_id_fk FOREIGN KEY (assignment_id) REFERENCES assignments (id),
  CONSTRAINT reviews_reviewer_id_fk FOREIGN KEY (reviewer_id) REFERENCES users (id),
  CONSTRAINT reviews_reviewee_id_fk FOREIGN KEY (reviewee_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  actor_id BIGINT UNSIGNED NULL,
  target_id BIGINT UNSIGNED NULL,
  action VARCHAR(255) NOT NULL, -- assumed
  meta LONGTEXT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  KEY audit_logs_created (created_at),
  CONSTRAINT audit_logs_actor_id_fk FOREIGN KEY (actor_id) REFERENCES users (id),
  CONSTRAINT audit_logs_target_id_fk FOREIGN KEY (target_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE webhook_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  gateway VARCHAR(32) NOT NULL, -- assumed
  event_id VARCHAR(255) NOT NULL, -- assumed
  payload LONGTEXT NOT NULL, -- assumed
  processed_at TIMESTAMP NULL DEFAULT NULL, -- assumed
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY webhook_events_unique (gateway, event_id)
) ENGINE=InnoDB;

-- Laravel / Sanctum tables
CREATE TABLE notifications (id CHAR(36) NOT NULL PRIMARY KEY, type VARCHAR(255) NOT NULL, notifiable_type VARCHAR(255) NOT NULL, notifiable_id BIGINT UNSIGNED NOT NULL, data TEXT NOT NULL, read_at TIMESTAMP NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, KEY notifications_notifiable (notifiable_type, notifiable_id, read_at)) ENGINE=InnoDB;
CREATE TABLE personal_access_tokens (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, tokenable_type VARCHAR(255) NOT NULL, tokenable_id BIGINT UNSIGNED NOT NULL, name TEXT NOT NULL, token VARCHAR(64) NOT NULL UNIQUE, abilities TEXT NULL, last_used_at TIMESTAMP NULL, expires_at TIMESTAMP NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, KEY pat_tokenable (tokenable_type, tokenable_id), KEY pat_expires (expires_at)) ENGINE=InnoDB;
CREATE TABLE password_reset_tokens (email VARCHAR(255) NOT NULL PRIMARY KEY, token VARCHAR(255) NOT NULL, created_at TIMESTAMP NULL) ENGINE=InnoDB;
CREATE TABLE sessions (id VARCHAR(255) NOT NULL PRIMARY KEY, user_id BIGINT UNSIGNED NULL, ip_address VARCHAR(45) NULL, user_agent TEXT NULL, payload LONGTEXT NOT NULL, last_activity INT NOT NULL, KEY sessions_user_id_index (user_id), KEY sessions_last_activity_index (last_activity)) ENGINE=InnoDB;
CREATE TABLE cache (`key` VARCHAR(255) NOT NULL PRIMARY KEY, value MEDIUMTEXT NOT NULL, expiration BIGINT NOT NULL, KEY cache_expiration_index (expiration)) ENGINE=InnoDB;
CREATE TABLE cache_locks (`key` VARCHAR(255) NOT NULL PRIMARY KEY, owner VARCHAR(255) NOT NULL, expiration BIGINT NOT NULL, KEY cache_locks_expiration_index (expiration)) ENGINE=InnoDB;
CREATE TABLE jobs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, queue VARCHAR(255) NOT NULL, payload LONGTEXT NOT NULL, attempts SMALLINT UNSIGNED NOT NULL, reserved_at INT UNSIGNED NULL, available_at INT UNSIGNED NOT NULL, created_at INT UNSIGNED NOT NULL, KEY jobs_queue_index (queue)) ENGINE=InnoDB;
CREATE TABLE job_batches (id VARCHAR(255) NOT NULL PRIMARY KEY, name VARCHAR(255) NOT NULL, total_jobs INT NOT NULL, pending_jobs INT NOT NULL, failed_jobs INT NOT NULL, failed_job_ids LONGTEXT NOT NULL, options MEDIUMTEXT NULL, cancelled_at INT NULL, created_at INT NOT NULL, finished_at INT NULL) ENGINE=InnoDB;
CREATE TABLE failed_jobs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, uuid VARCHAR(255) NOT NULL UNIQUE, connection VARCHAR(255) NOT NULL, queue VARCHAR(255) NOT NULL, payload LONGTEXT NOT NULL, exception LONGTEXT NOT NULL, failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
