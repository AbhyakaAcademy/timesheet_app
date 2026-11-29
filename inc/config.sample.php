<?php
// Copy to config.php and fill in real values. NEVER commit config.php with
// real credentials. On Hostinger: create the MySQL database in hPanel first
// (Databases > MySQL), then set the values below.
// For local testing only, set DB_DRIVER=sqlite and DB_SQLITE_PATH to a file
// outside the web root. Production must use mysql.
return [
  'db_driver' => getenv('DB_DRIVER') ?: 'mysql', // mysql | sqlite
  'db_host'   => getenv('DB_HOST') ?: 'localhost',
  'db_name'   => getenv('DB_NAME') ?: 'u668401370_timesheet',
  'db_user'   => getenv('DB_USER') ?: '',
  'db_pass'   => getenv('DB_PASS') ?: '',
  'db_sqlite_path' => getenv('DB_SQLITE_PATH') ?: __DIR__ . '/../data/timesheet.sqlite',
  'app_name'  => 'Abhyaka Academy — Timesheet',
  'pay_day'   => 5,
  'base_url'  => 'https://timesheet.abhyakaacademy.com',
  // Email sending for forgot-password (live only). Leave false in preview;
  // reset codes are then shown only to Rishika/Abhi in the Accounts tab.
  'mail_enabled' => false,
  'mail_from' => 'info@abhyakaacademy.com',
  'session_name' => 'abhyaka_timesheet',
];
