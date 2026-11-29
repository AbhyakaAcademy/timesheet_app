<?php
// Local / first-run seeding. Usage: php seed.php
// Creates tables (SQLite schema) and the roster with PLACEHOLDER passwords.
// Set real passwords privately afterwards via the Accounts tab (Rishika/Abhi).
// Never run this against production with the placeholder hashes.
require_once __DIR__ . '/inc/db.php';
$pdo = db();
$sqliteSchema = file_get_contents(__DIR__ . '/schema_sqlite.sql');
$pdo->exec($sqliteSchema);
$hash = password_hash('ChangeMe123', PASSWORD_DEFAULT);
$users = [
 ['Sakshi Khandelwal','sakshi','sakshikhandelwal269@gmail.com','tutor',200,'Maths, Physics, Chemistry','Classes 6-10',0],
 ['Pritam','pritam',null,'tutor',null,'Maths, Physics, Chemistry','Classes 6-10',0],
 ['Riba','riba','glowblu@gmail.com','tutor',null,'Basic Maths','Grades 1-2',0],
 ['Vikram','vikram',null,'finance',null,null,null,0],
 ['Rishika','rishika',null,'managing_director',null,null,null,0],
 ['Abhi','abhi',null,'owner',null,null,null,0],
 ['Test Account (QA)','test','test@abhyakaacademy.com','tutor',null,null,null,1],
 ['Test Vikram','test-vikram','test-vikram@abhyakaacademy.com','finance',null,null,null,1],
 ['Test Rishika','test-rishika','test-rishika@abhyakaacademy.com','managing_director',null,null,null,1],
 ['Test Abhi','test-abhi','test-abhi@abhyakaacademy.com','owner',null,null,null,1],
];
foreach ($users as $u) {
    // Test accounts are exempt from forced first-sign-in change, like the preview.
    $mustChange = $u[7] ? 0 : 1;
    $s = $pdo->prepare("INSERT OR IGNORE INTO users(name,username,email,password_hash,role,rate_rupees,subjects,classes,must_change_password,is_test) VALUES(?,?,?,?,?,?,?,?,?,?)");
    $s->execute([$u[0],$u[1],$u[2],$hash,$u[3],$u[4],$u[5],$u[6],$mustChange,$u[7]]);
}
$pdo->exec("INSERT OR IGNORE INTO students(id,tutor_id,name,grade,board,subject) VALUES(1,1,'Kriyansh','Class 6','CBSE','Maths'),(2,1,'Nitya','Class 6','CBSE','Maths'),(3,3,'Advika','Grade 1','USA','Basic Maths'),(4,3,'Anika','Grade 1','USA','Basic Maths')");
$pdo->exec("INSERT OR IGNORE INTO schedules(tutor_id,weekday,start_time,end_time,student_names) VALUES(1,1,'19:15:00','20:15:00','Kriyansh, Nitya'),(1,3,'19:15:00','20:15:00','Kriyansh, Nitya'),(1,5,'19:15:00','20:15:00','Kriyansh, Nitya')");
echo "Seeded " . $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() . " users.\n";
echo "NOTE: all passwords are the placeholder 'ChangeMe123' — change them privately before any real use.\n";
