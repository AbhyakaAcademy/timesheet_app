-- Seed roster only. Passwords here are PLACEHOLDERS — replace them privately
-- with password_hash() values before go-live, or use the Accounts tab
-- (Rishika/Abhi) to create/reset accounts. All accounts start forced to
-- change their password on first sign-in. Test accounts are is_test=1.
-- Sakshi ₹200/hr is the only rate on record. Pritam and Riba: rate NULL.
INSERT INTO users (name, username, email, password_hash, role, rate_rupees, subjects, classes, must_change_password, is_test) VALUES
('Sakshi Khandelwal','sakshi','sakshikhandelwal269@gmail.com','PLACEHOLDER_HASH','tutor',200,'Maths, Physics, Chemistry','Classes 6-10',1,0),
('Pritam','pritam',NULL,'PLACEHOLDER_HASH','tutor',NULL,'Maths, Physics, Chemistry','Classes 6-10',1,0),
('Riba','riba','glowblu@gmail.com','PLACEHOLDER_HASH','tutor',NULL,'Basic Maths','Grades 1-2',1,0),
('Vikram','vikram',NULL,'PLACEHOLDER_HASH','finance',NULL,NULL,NULL,1,0),
('Rishika','rishika',NULL,'PLACEHOLDER_HASH','managing_director',NULL,NULL,NULL,1,0),
('Abhi','abhi',NULL,'PLACEHOLDER_HASH','owner',NULL,NULL,NULL,1,0),
('Test Account (QA)','test','test@abhyakaacademy.com','PLACEHOLDER_HASH','tutor',NULL,NULL,NULL,0,1),
('Test Vikram','test-vikram','test-vikram@abhyakaacademy.com','PLACEHOLDER_HASH','finance',NULL,NULL,NULL,0,1),
('Test Rishika','test-rishika','test-rishika@abhyakaacademy.com','PLACEHOLDER_HASH','managing_director',NULL,NULL,NULL,0,1),
('Test Abhi','test-abhi','test-abhi@abhyakaacademy.com','PLACEHOLDER_HASH','owner',NULL,NULL,NULL,0,1);
-- Test accounts have must_change_password=0 (exempt, like the preview); real accounts =1.
-- Students (tutor ids assume the insert order above: Sakshi=1, Riba=3)
INSERT INTO students (tutor_id, name, grade, board, subject) VALUES
(1,'Kriyansh','Class 6','CBSE','Maths'),
(1,'Nitya','Class 6','CBSE','Maths'),
(3,'Advika','Grade 1','USA','Basic Maths'),
(3,'Anika','Grade 1','USA','Basic Maths');
-- Sakshi's schedule: Mon/Wed/Fri 7:15-8:15 PM IST, Kriyansh and Nitya
INSERT INTO schedules (tutor_id, weekday, start_time, end_time, student_names) VALUES
(1,1,'19:15:00','20:15:00','Kriyansh, Nitya'),
(1,3,'19:15:00','20:15:00','Kriyansh, Nitya'),
(1,5,'19:15:00','20:15:00','Kriyansh, Nitya');
-- Riba's slots are NOT on record — no schedule rows, so no missing flags for her.
-- Pritam has no class — no students, no schedule rows.
