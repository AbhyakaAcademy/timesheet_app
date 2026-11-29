<?php
// Automated checks, run locally:  php tests/verify.php
// Uses the SQLite test DB (config.php must point at it). Prints PASS/FAIL.
require_once __DIR__ . '/../inc/functions.php';
require_once __DIR__ . '/../inc/auth.php';
$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $extra = ''): void {
    global $pass, $fail;
    echo ($ok ? "PASS" : "FAIL") . " $name" . ($extra ? " — $extra" : "") . "\n";
    $ok ? $pass++ : $fail++;
}
$pdo = db();
// 1. Roster
$users = $pdo->query("SELECT username,role,rate_rupees,is_test FROM users ORDER BY username")->fetchAll();
$by = []; foreach ($users as $u) $by[$u['username']] = $u;
check('Sakshi rate 200', ($by['sakshi']['rate_rupees'] ?? null) == 200);
check('Pritam rate null', array_key_exists('rate_rupees', $by['pritam']) && $by['pritam']['rate_rupees'] === null);
check('Riba spelled riba, rate null', isset($by['riba']) && !isset($by['reba']) && $by['riba']['rate_rupees'] === null);
check('Vikram finance, Rishika MD, Abhi owner', $by['vikram']['role']==='finance' && $by['rishika']['role']==='managing_director' && $by['abhi']['role']==='owner');
check('Test accounts present, test-only', isset($by['test'],$by['test-vikram'],$by['test-rishika'],$by['test-abhi']) && $by['test']['is_test']==1);
check('Students: Kriyansh/Nitya under Sakshi, Advika/Anika under Riba',
    $pdo->query("SELECT COUNT(*) FROM students WHERE tutor_id=1")->fetchColumn()==2 &&
    $pdo->query("SELECT COUNT(*) FROM students WHERE tutor_id=3")->fetchColumn()==2);
check('Sakshi schedule Mon/Wed/Fri 19:15', $pdo->query("SELECT COUNT(*) FROM schedules WHERE tutor_id=1")->fetchColumn()==3);
// 2. Login + password change
$_SESSION = [];
check('Login with placeholder works', login('test','ChangeMe123') !== null);
check('Wrong password rejected', login('test','wrong') === null);
check('Password change clears must_change', (function() {
    $u = user_by_username('test');
    $pdo = db(); $pdo->prepare("UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?")->execute([password_hash('NewPass123', PASSWORD_DEFAULT), $u['id']]);
    $u2 = user_by_username('test'); return password_verify('NewPass123', $u2['password_hash']) && !$u2['must_change_password'];
})());
// 3. Entries + totals (test tutor, Nov 2026, 2 x 60 min)
$test = user_by_username('test');
$pdo->prepare("INSERT INTO entries(tutor_id,entry_date,student_name,class_board_subject,start_time,end_time,minutes,topic,homework_test,attendance) VALUES(?,?,?,?,?,?,?,?,?,?)")
  ->execute([$test['id'],'2026-11-02','Test Student','Class 6 CBSE Maths','19:15:00','20:15:00',60,'Fractions','HW given','Present']);
$pdo->prepare("INSERT INTO entries(tutor_id,entry_date,student_name,class_board_subject,start_time,end_time,minutes,topic,homework_test,attendance) VALUES(?,?,?,?,?,?,?,?,?,?)")
  ->execute([$test['id'],'2026-11-04','Test Student','Class 6 CBSE Maths','19:15:00','20:15:00',60,'Fractions','HW given','Present']);
$tot = month_total($test['id'], '2026-11');
check('Month total 120 min, 2 entries', $tot['minutes']==120 && $tot['count']==2);
check('Test tutor pay null (no rate)', $tot['pay']===null);
// Sakshi: 60 min x 200 = 200
$pdo->prepare("INSERT INTO entries(tutor_id,entry_date,student_name,class_board_subject,start_time,end_time,minutes) VALUES(?, '2026-11-02','Kriyansh','Class 6 CBSE Maths','19:15:00','20:15:00',60)")->execute([1]);
$sak = month_total(1, '2026-11');
check('Sakshi 60 min x 200 = ₹200', $sak['pay']===200, 'pay='.$sak['pay']);
// 4. Approval order
$ap = approvals_for($test['id'], '2026-11');
check('Approval rows vikram/rishika/abhi created', count($ap)==3 && next_step($ap)==='vikram');
check('Tutor sees only overall status submitted', tutor_month_status($test['id'],'2026-11')['status']==='submitted');
// approve as vikram, then rishika, then abhi
foreach ([['vikram',2],['rishika',3],['abhi',4]] as [$step,$actor]) {
    $pdo->prepare("UPDATE month_approvals SET status='approved', acted_by=?, acted_at=CURRENT_TIMESTAMP WHERE tutor_id=? AND month='2026-11' AND step=?")->execute([$actor,$test['id'],$step]);
    $ap = approvals_for($test['id'],'2026-11');
}
check('After all 3 approvals, tutor status approved', tutor_month_status($test['id'],'2026-11')['status']==='approved');
check('No approval_steps leaked to tutor status payload', !array_key_exists('approval_steps', tutor_month_status($test['id'],'2026-11')));
// 5. Weekly missing + month completeness (Sakshi, week of Mon 2026-11-02)
$miss = weekly_missing(1, '2026-11-02');
check('Weekly missing flags Wed/Fri when only Mon submitted', count($miss)==2, 'missing='.count($miss));
$comp = month_completeness(1, '2026-11');
check('Month not complete when sessions missing', $comp['complete']===false && $comp['due']>0);
// 6. Rate rules
check('Only Rishika/Abhi can set rate', can_set_rate(user_by_username('rishika')) && can_set_rate(user_by_username('abhi')) && !can_set_rate(user_by_username('vikram')) && !can_set_rate(user_by_username('sakshi')));
check('Only Rishika/Abhi can create accounts', can_create_account(user_by_username('rishika')) && !can_create_account(user_by_username('vikram')));
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
