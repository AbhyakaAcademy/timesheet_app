-- Abhyaka Academy Timesheet — MySQL schema (Hostinger Premium Web Hosting)
-- Create the database in hPanel first, then run: mysql -u USER -p DB < schema.sql
-- No demo users, no fake data. Real accounts are created by Rishika/Abhi
-- (see seed.sql for the initial roster — passwords there are PLACEHOLDERS
-- that must be replaced privately; accounts start with must_change_password=1).
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(190) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role TEXT NOT NULL,
  rate_rupees INT NULL,
  subjects VARCHAR(255) NULL,
  classes VARCHAR(255) NULL,
  must_change_password INTEGER NOT NULL DEFAULT 1,
  is_test INTEGER NOT NULL DEFAULT 0,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP
);

CREATE TABLE IF NOT EXISTS students (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tutor_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  grade VARCHAR(60) NULL,
  board VARCHAR(20) NULL,
  subject VARCHAR(120) NULL,
  FOREIGN KEY (tutor_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS schedules (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tutor_id INT NOT NULL,
  weekday TINYINT NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  student_names VARCHAR(255) NULL,
  FOREIGN KEY (tutor_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS entries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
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
  status TEXT NOT NULL DEFAULT 'submitted',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (tutor_id) REFERENCES users(id),
  FOREIGN KEY (student_id) REFERENCES students(id)
);

-- One row per approval step, per tutor, per month. Steps in order:
-- vikram (Finance) -> rishika (Managing Director) -> abhi (Owner).
CREATE TABLE IF NOT EXISTS month_approvals (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tutor_id INT NOT NULL,
  month CHAR(7) NOT NULL,
  step TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'pending',
  acted_by INT NULL,
  acted_at TIMESTAMP,
  comment TEXT NULL,
  UNIQUE (tutor_id, month, step),
  FOREIGN KEY (tutor_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS rate_changes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  tutor_id INT NOT NULL,
  changed_by INT NOT NULL,
  old_rate INT NULL,
  new_rate INT NULL,
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tutor_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS account_creations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  created_user_id INT NOT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS password_resets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INT NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  expires_at TIMESTAMP NOT NULL,
  used_at TIMESTAMP,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS audit_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  actor_id INT NULL,
  action VARCHAR(80) NOT NULL,
  detail TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
