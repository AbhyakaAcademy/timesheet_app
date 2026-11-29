-- Abhyaka Academy Timesheet — MySQL schema (Hostinger Premium Web Hosting)
-- Create the database in hPanel first, then run: mysql -u USER -p DB < schema.sql
-- No demo users, no fake data. Real accounts are created by Rishika/Abhi
-- (see seed.sql for the initial roster — passwords there are PLACEHOLDERS
-- that must be replaced privately; accounts start with must_change_password=1).
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(190) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('tutor','finance','managing_director','owner') NOT NULL,
  rate_rupees INT NULL COMMENT 'Hourly pay in INR; NULL = Rate to be added',
  subjects VARCHAR(255) NULL,
  classes VARCHAR(255) NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  is_test TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tutor_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  grade VARCHAR(60) NULL,
  board VARCHAR(20) NULL,
  subject VARCHAR(120) NULL,
  FOREIGN KEY (tutor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS schedules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tutor_id INT NOT NULL,
  weekday TINYINT NOT NULL COMMENT '1=Mon .. 7=Sun',
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  student_names VARCHAR(255) NULL,
  FOREIGN KEY (tutor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS entries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tutor_id INT NOT NULL,
  entry_date DATE NOT NULL,
  student_id INT NULL,
  student_name VARCHAR(120) NOT NULL,
  class_board_subject VARCHAR(190) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  minutes INT NOT NULL,
  topic VARCHAR(255) NULL,
  homework_test VARCHAR(255) NULL,
  attendance VARCHAR(20) NULL,
  note TEXT NULL,
  status ENUM('draft','submitted') NOT NULL DEFAULT 'submitted',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (tutor_id) REFERENCES users(id),
  FOREIGN KEY (student_id) REFERENCES students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per approval step, per tutor, per month. Steps in order:
-- vikram (Finance) -> rishika (Managing Director) -> abhi (Owner).
CREATE TABLE IF NOT EXISTS month_approvals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tutor_id INT NOT NULL,
  month CHAR(7) NOT NULL COMMENT 'YYYY-MM',
  step ENUM('vikram','rishika','abhi') NOT NULL,
  status ENUM('pending','approved','changes_requested') NOT NULL DEFAULT 'pending',
  acted_by INT NULL,
  acted_at TIMESTAMP NULL,
  comment TEXT NULL,
  UNIQUE KEY uq_month_step (tutor_id, month, step),
  FOREIGN KEY (tutor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rate_changes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tutor_id INT NOT NULL,
  changed_by INT NOT NULL,
  old_rate INT NULL,
  new_rate INT NULL,
  changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tutor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS account_creations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  created_user_id INT NOT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  expires_at TIMESTAMP NOT NULL,
  used_at TIMESTAMP NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actor_id INT NULL,
  action VARCHAR(80) NOT NULL,
  detail TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
