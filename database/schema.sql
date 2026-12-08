-- =====================================================================================
-- Talisay City College — Institutional Financial Transaction Management System
-- (Treasury Office). MySQL / MariaDB, utf8mb4.
--
-- Install:  php database/install.php          (creates the database, tables and demo data)
--   or import this file in phpMyAdmin, then run:  php database/seed.php
-- =====================================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- Accounts --------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username       VARCHAR(60)  NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('admin','treasury','student') NOT NULL,
  full_name      VARCHAR(150) NOT NULL DEFAULT '',
  position       VARCHAR(100) NULL,                 -- staff only: "Cashier", "Treasury Head" …
  email          VARCHAR(150) NULL,
  status         ENUM('active','inactive') NOT NULL DEFAULT 'active',
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at  DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_logs (
  login_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  ip_address  VARCHAR(45) NOT NULL,
  status      ENUM('success','failed') NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_user (user_id, status, created_at),
  CONSTRAINT fk_login_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
  log_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  action      VARCHAR(60) NOT NULL,
  details     TEXT NULL,
  ip_address  VARCHAR(45) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_log_created (created_at),
  INDEX idx_log_user (user_id),
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Academic setup ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS courses (
  course_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_code  VARCHAR(20)  NOT NULL UNIQUE,
  course_name  VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per school year + semester. sort_key orders terms (2026-2027 1st = 20261, 2nd = 20262, Summer = 20263).
CREATE TABLE IF NOT EXISTS terms (
  term_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_year  CHAR(9) NOT NULL,                                  -- "2026-2027"
  semester     ENUM('1st Semester','2nd Semester','Summer') NOT NULL,
  sort_key     INT UNSIGNED NOT NULL,
  is_current   TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_term (school_year, semester),
  INDEX idx_term_sort (sort_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS students (
  student_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL UNIQUE,
  student_no   VARCHAR(30)  NOT NULL UNIQUE,
  first_name   VARCHAR(80)  NOT NULL,
  middle_name  VARCHAR(80)  NULL,
  last_name    VARCHAR(80)  NOT NULL,
  course_id    INT UNSIGNED NOT NULL,
  year_level   TINYINT UNSIGNED NOT NULL DEFAULT 1,
  contact_no   VARCHAR(30)  NULL,
  email        VARCHAR(150) NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_student_name (last_name, first_name),
  INDEX idx_student_course (course_id, year_level),
  CONSTRAINT fk_student_user   FOREIGN KEY (user_id)   REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_student_course FOREIGN KEY (course_id) REFERENCES courses(course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Fees & transactions ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_types (
  fee_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fee_code        VARCHAR(20)  NOT NULL UNIQUE,
  fee_name        VARCHAR(120) NOT NULL,
  category        ENUM('Tuition','Miscellaneous','Laboratory','Other') NOT NULL DEFAULT 'Miscellaneous',
  default_amount  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  is_active       TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What a student owes (assessment) or is excused from (discount / scholarship) for a term.
-- Amounts are always positive; entry_type gives the direction. Cancelled rows are kept for the audit trail.
CREATE TABLE IF NOT EXISTS charges (
  charge_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id    INT UNSIGNED NOT NULL,
  term_id       INT UNSIGNED NOT NULL,
  fee_id        INT UNSIGNED NULL,
  entry_type    ENUM('assessment','discount') NOT NULL DEFAULT 'assessment',
  description   VARCHAR(190) NOT NULL,
  amount        DECIMAL(12,2) NOT NULL,
  status        ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  created_by    INT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_by  INT UNSIGNED NULL,
  cancelled_at  DATETIME NULL,
  cancel_reason VARCHAR(255) NULL,
  INDEX idx_charge_student_term (student_id, term_id, status),
  INDEX idx_charge_fee (fee_id),
  CONSTRAINT fk_charge_student FOREIGN KEY (student_id) REFERENCES students(student_id),
  CONSTRAINT fk_charge_term    FOREIGN KEY (term_id)    REFERENCES terms(term_id),
  CONSTRAINT fk_charge_fee     FOREIGN KEY (fee_id)     REFERENCES fee_types(fee_id),
  CONSTRAINT fk_charge_by      FOREIGN KEY (created_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every payment gets a unique Official Receipt (OR) number. A mistake is voided (with a reason), never deleted.
CREATE TABLE IF NOT EXISTS payments (
  payment_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  or_number       VARCHAR(30) NOT NULL UNIQUE,
  student_id      INT UNSIGNED NOT NULL,
  term_id         INT UNSIGNED NOT NULL,
  fee_id          INT UNSIGNED NULL,                  -- what the payment is for (NULL = general / balance)
  amount          DECIMAL(12,2) NOT NULL,
  payment_method  ENUM('Cash','GCash','Bank Transfer','Check') NOT NULL DEFAULT 'Cash',
  reference_no    VARCHAR(60) NULL,
  remarks         VARCHAR(255) NULL,
  received_by     INT UNSIGNED NOT NULL,
  paid_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status          ENUM('posted','void') NOT NULL DEFAULT 'posted',
  void_reason     VARCHAR(255) NULL,
  voided_by       INT UNSIGNED NULL,
  voided_at       DATETIME NULL,
  INDEX idx_pay_student_term (student_id, term_id, status),
  INDEX idx_pay_date (paid_at),
  CONSTRAINT fk_pay_student FOREIGN KEY (student_id)  REFERENCES students(student_id),
  CONSTRAINT fk_pay_term    FOREIGN KEY (term_id)     REFERENCES terms(term_id),
  CONSTRAINT fk_pay_fee     FOREIGN KEY (fee_id)      REFERENCES fee_types(fee_id),
  CONSTRAINT fk_pay_by      FOREIGN KEY (received_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Treasury clearance per student per term (issued only when nothing is owed up to that term).
CREATE TABLE IF NOT EXISTS clearances (
  clearance_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  control_no     VARCHAR(30) NOT NULL UNIQUE,
  student_id     INT UNSIGNED NOT NULL,
  term_id        INT UNSIGNED NOT NULL,
  status         ENUM('cleared','revoked') NOT NULL DEFAULT 'cleared',
  cleared_by     INT UNSIGNED NOT NULL,
  cleared_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_by     INT UNSIGNED NULL,
  revoked_at     DATETIME NULL,
  revoke_reason  VARCHAR(255) NULL,
  UNIQUE KEY uq_clearance (student_id, term_id),
  CONSTRAINT fk_clr_student FOREIGN KEY (student_id) REFERENCES students(student_id),
  CONSTRAINT fk_clr_term    FOREIGN KEY (term_id)    REFERENCES terms(term_id),
  CONSTRAINT fk_clr_by      FOREIGN KEY (cleared_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Communication ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS announcements (
  announcement_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  body        TEXT NOT NULL,
  audience    ENUM('all','students','treasury') NOT NULL DEFAULT 'all',
  posted_by   INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ann_by FOREIGN KEY (posted_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(150) NOT NULL,
  body        VARCHAR(500) NOT NULL,
  link        VARCHAR(255) NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Settings (office details printed on PDFs, number series) ------------------------
CREATE TABLE IF NOT EXISTS settings (
  setting_key    VARCHAR(60) PRIMARY KEY,
  setting_value  VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('school_name',     'Talisay City College'),
  ('school_address',  'Poblacion, Talisay City, Cebu'),
  ('office_name',     'Treasury Office'),
  ('treasurer_name',  'Mr. Arnel Zafra'),
  ('treasurer_title', 'Head, Treasury Office'),
  ('or_prefix',       'OR'),
  ('or_next',         '1'),
  ('clearance_next',  '1');

SET FOREIGN_KEY_CHECKS = 1;
