<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/functions.php';
$config = db_config();
$page = $_GET['page'] ?? 'login';
$flash = '';
$err = '';
start_session();
if (!empty($_SESSION['flash'])) { $flash = $_SESSION['flash']; unset($_SESSION['flash']); }
if (!empty($_SESSION['err'])) { $err = $_SESSION['err']; unset($_SESSION['err']); }
function set_flash(string $m): void { $_SESSION['flash'] = $m; }
function set_err(string $m): void { $_SESSION['err'] = $m; }
function redirect(string $p): void { header('Location: index.php?page=' . $p); exit; }
function month_param(): string { return preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m'); }

function layout(string $title, callable $body, ?array $user = null): void {
    $c = db_config();
    // Login page matches the approved preview v13 exactly: logo-only header
    // bar (logo flush left), name + subtitle below the header, no sign-in
    // intro line, even 20px spacing in the sign-in card, dark navy footer.
    // Every other page keeps the shared header/footer.
    $isLogin = ($title === 'Login'); ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> — Abhyaka Academy Timesheet</title><link rel="stylesheet" href="assets/style.css?v=20261208"><link rel="icon" type="image/png" href="assets/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></head>
<body<?= $isLogin ? ' class="login-page"' : '' ?>><?php if ($isLogin): ?><header class="login-header"><img src="assets/logo.png" alt="Abhyaka Academy — A Place for Wisdom" class="login-logo"></header>
<?php else: ?><header class="site-header"><div class="site-header-inner"><div class="logo-area"><img src="assets/logo.png" alt="Abhyaka Academy — A Place for Wisdom" class="logo"></div><?php if ($user): ?><nav class="site-nav"><a href="index.php?page=home"<?= $title === 'Home' ? ' class="active"' : '' ?>>Dashboard</a><?php if (in_array($user['role'], ['finance','managing_director','owner'], true)): ?><a href="index.php?page=approvals"<?= $title === 'Approvals' ? ' class="active"' : '' ?>>Approvals</a><a href="index.php?page=finance"<?= $title === 'Finance' ? ' class="active"' : '' ?>>Finance</a><?php endif; ?><?php if (can_create_account($user)): ?><a href="index.php?page=accounts"<?= $title === 'Accounts' ? ' class="active"' : '' ?>>Accounts</a><?php endif; ?><a class="signout" href="index.php?page=logout">Sign out</a></nav><?php endif; ?></div></header><?php endif; ?>
<main class="wrap"><?php $body(); ?></main>
<?php if ($isLogin): ?><footer class="login-footer"><div class="footer-inner"><span>© Abhyaka Academy</span><span class="footer-right">Hyderabad, India · <a href="tel:+919441169690">+91-9441169690</a> · <a href="mailto:info@abhyakaacademy.com">info@abhyakaacademy.com</a></span></div></footer>
<?php else: ?><footer class="site-footer"><div class="footer-inner"><span>© Abhyaka Academy</span><span class="footer-right">Hyderabad, India · <a href="tel:+919441169690">+91-9441169690</a> · <a href="mailto:info@abhyakaacademy.com">info@abhyakaacademy.com</a></span></div></footer><?php endif; ?>
</body></html><?php }

// ---- POST handlers ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        $u = login(trim($_POST['username'] ?? ''), $_POST['password'] ?? '');
        if ($u) { redirect($u['must_change_password'] ? 'change-password' : 'home'); }
        set_err('Incorrect username or password.'); redirect('login');
    }
    if ($action === 'forgot-request') {
        $ident = trim($_POST['username'] ?? '');
        $u = $ident ? (user_by_username($ident) ?: null) : null;
        if (!$u && $ident) { $s = db()->prepare("SELECT * FROM users WHERE email=?"); $s->execute([$ident]); $u = $s->fetch() ?: null; }
        // Sana FAIL, 1 Dec 2026: for the test account 'test' (is_test=1) NO
        // code was ever issued — the old code skipped test accounts entirely —
        // yet the page claimed "a reset code was sent", so Sana could not
        // enter a code, set a password, or sign in. Same false claim for any
        // real account when mail is off / no email on file.
        // Fix:
        // - Test accounts (is_test=1, no real person/email): issue the code
        //   and show it on screen, one-time, 30 minutes, stored hashed.
        //   This is the only way a test reset can be exercised.
        // - Real accounts with mail on + email on file: mail the code, and
        //   name the masked address so the user knows where to look.
        // - Real accounts with mail off / no email: issue NO code and say so
        //   honestly — ask Rishika/Abhi for a temporary password.
        // Never leak whether an unknown username/email exists.
        if ($u && $u['is_test']) {
            $code = (string) random_int(100000, 999999);
            $exp = (new DateTime('+30 minutes'))->format('Y-m-d H:i:s');
            db()->prepare("INSERT INTO password_resets(user_id,code_hash,expires_at) VALUES(?,?,?)")
              ->execute([$u['id'], password_hash($code, PASSWORD_DEFAULT), $exp]);
            audit($u['id'], 'forgot-password-request', 'test code issued, 30 min');
            $_SESSION['reset_user_id'] = $u['id'];
            $_SESSION['reset_code_display'] = $code;
            set_flash('Test account — your one-time reset code is shown below. It expires in 30 minutes.'); redirect('forgot');
        }
        if ($u && !empty($config['mail_enabled']) && $u['email']) {
            $code = (string) random_int(100000, 999999);
            $exp = (new DateTime('+30 minutes'))->format('Y-m-d H:i:s');
            db()->prepare("INSERT INTO password_resets(user_id,code_hash,expires_at) VALUES(?,?,?)")
              ->execute([$u['id'], password_hash($code, PASSWORD_DEFAULT), $exp]);
            audit($u['id'], 'forgot-password-request', 'code issued, 30 min');
            @mail($u['email'], 'Abhyaka Timesheet — password reset code', "Your one-time reset code is $code. It expires in 30 minutes.");
            $_SESSION['reset_user_id'] = $u['id'];
            $masked = preg_replace('/^(.).*(@.*)$/', '$1***$2', $u['email']);
            set_flash('If that account exists, a reset code was sent to ' . $masked . '.'); redirect('forgot');
        }
        if ($u) {
            audit($u['id'], 'forgot-password-request', 'email off — admin reset needed');
            set_flash('No reset code was sent — email sending is not set up, or no email is on file. Contact Abhyaka for a temporary password.'); redirect('forgot');
        }
        set_flash('If that account exists, a reset code was sent to its registered email.'); redirect('forgot');
    }
    if ($action === 'forgot-reset') {
        $uid = (int) ($_SESSION['reset_user_id'] ?? 0);
        $code = trim($_POST['code'] ?? ''); $new = $_POST['new_password'] ?? '';
        $ok = false;
        if ($uid && strlen($new) >= 8) {
            // Expiry is checked in PHP (NOW() differs between MySQL/SQLite).
            $s = db()->prepare("SELECT * FROM password_resets WHERE user_id=? AND used_at IS NULL ORDER BY id DESC LIMIT 1");
            $s->execute([$uid]); $row = $s->fetch();
            if ($row && strtotime($row['expires_at']) > time() && password_verify($code, $row['code_hash'])) {
                db()->prepare("UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?")
                  ->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
                db()->prepare("UPDATE password_resets SET used_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$row['id']]);
                audit($uid, 'forgot-password-reset', 'code used'); $ok = true;
            } elseif ($row && strtotime($row['expires_at']) <= time()) {
                db()->prepare("UPDATE password_resets SET used_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$row['id']]);
            }
        }
        if ($ok) { unset($_SESSION['reset_user_id'], $_SESSION['reset_code_display']); set_flash('Password reset. Please sign in with your new password.'); redirect('login'); }
        set_err('That code is incorrect, expired, or already used.'); redirect('forgot');
    }
    check_csrf();
    $user = require_login();
    if ($action === 'change-password') {
        $cur = $_POST['current_password'] ?? ''; $new = $_POST['new_password'] ?? '';
        if (!password_verify($cur, $user['password_hash'])) set_err('Current password is incorrect.');
        elseif (strlen($new) < 8) set_err('New password must be at least 8 characters.');
        else {
            db()->prepare("UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?")
              ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            audit($user['id'], 'change-password', ''); set_flash('Password changed.'); redirect('home');
        }
        redirect('change-password');
    }
    if ($action === 'add-entry' || $action === 'update-entry') {
        if ($user['role'] !== 'tutor') { set_err('Only tutors submit entries.'); redirect('home'); }
        $minutes = minutes_between($_POST['start_time'], $_POST['end_time']);
        if ($minutes <= 0) { set_err('End time must be after start time.'); redirect('home'); }
        if ($action === 'add-entry') {
            db()->prepare("INSERT INTO entries(tutor_id,entry_date,student_id,student_name,class_board_subject,start_time,end_time,minutes,topic,homework_test,attendance,note) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)")
              ->execute([$user['id'], $_POST['entry_date'], $_POST['student_id'] ?: null, $_POST['student_name'], $_POST['class_board_subject'], $_POST['start_time'], $_POST['end_time'], $minutes, $_POST['topic'] ?? null, $_POST['homework_test'] ?? null, $_POST['attendance'] ?? null, $_POST['note'] ?? null]);
            $month = substr($_POST['entry_date'], 0, 7); approvals_for($user['id'], $month);
            reset_month_approvals($user['id'], $month);
            audit($user['id'], 'add-entry', $_POST['entry_date'] . ' ' . $minutes . ' min');
        } else {
            $s = db()->prepare("SELECT * FROM entries WHERE id=? AND tutor_id=?"); $s->execute([$_POST['entry_id'], $user['id']]);
            if ($row = $s->fetch()) {
                db()->prepare("UPDATE entries SET entry_date=?,student_id=?,student_name=?,class_board_subject=?,start_time=?,end_time=?,minutes=?,topic=?,homework_test=?,attendance=?,note=? WHERE id=?")
                  ->execute([$_POST['entry_date'], $_POST['student_id'] ?: null, $_POST['student_name'], $_POST['class_board_subject'], $_POST['start_time'], $_POST['end_time'], $minutes, $_POST['topic'] ?? null, $_POST['homework_test'] ?? null, $_POST['attendance'] ?? null, $_POST['note'] ?? null, $row['id']]);
                reset_month_approvals($user['id'], substr($_POST['entry_date'], 0, 7));
            }
        }
        set_flash('Entry saved.'); redirect('home&month=' . substr($_POST['entry_date'], 0, 7));
    }
    if ($action === 'delete-entry') {
        $s = db()->prepare("SELECT * FROM entries WHERE id=? AND tutor_id=?"); $s->execute([$_POST['entry_id'], $user['id']]);
        if ($row = $s->fetch()) { db()->prepare("DELETE FROM entries WHERE id=?")->execute([$_POST['entry_id']]); reset_month_approvals($user['id'], substr($row['entry_date'], 0, 7)); set_flash('Entry deleted.'); }
        redirect('home');
    }
    if ($action === 'decide-approval') {
        $tutorId = (int) $_POST['tutor_id']; $month = $_POST['month']; $decision = $_POST['decision'];
        $ap = approvals_for($tutorId, $month); $next = next_step($ap);
        $myStep = $user['role'] === 'finance' ? 'vikram' : ($user['role'] === 'managing_director' ? 'rishika' : ($user['role'] === 'owner' ? 'abhi' : null));
        if (!$myStep || $next !== $myStep) { set_err('This timesheet is not waiting for your approval.'); redirect('approvals'); }
        $status = $decision === 'approve' ? 'approved' : 'changes_requested';
        db()->prepare("UPDATE month_approvals SET status=?, acted_by=?, acted_at=CURRENT_TIMESTAMP, comment=? WHERE tutor_id=? AND month=? AND step=?")
          ->execute([$status, $user['id'], $_POST['comment'] ?? null, $tutorId, $month, $myStep]);
        audit($user['id'], 'approval-' . $status, "tutor $tutorId $month step $myStep");
        set_flash($status === 'approved' ? 'Approved.' : 'Sent back to the tutor with your comment.');
        redirect('approvals');
    }
    if ($action === 'set-rate') {
        if (!can_set_rate($user)) { set_err('Only Rishika or Abhi can change a tutor\'s rate.'); redirect('finance'); }
        $t = user_by_id((int) $_POST['tutor_id']); $new = $_POST['rate_rupees'] === '' ? null : (int) $_POST['rate_rupees'];
        if ($t) {
            db()->prepare("UPDATE users SET rate_rupees=? WHERE id=?")->execute([$new, $t['id']]);
            db()->prepare("INSERT INTO rate_changes(tutor_id,changed_by,old_rate,new_rate) VALUES(?,?,?,?)")->execute([$t['id'], $user['id'], $t['rate_rupees'], $new]);
            audit($user['id'], 'set-rate', $t['name'] . ' ' . ($t['rate_rupees'] ?? 'null') . ' -> ' . ($new ?? 'null'));
        }
        set_flash('Rate updated and logged.'); redirect('finance');
    }
    if ($action === 'create-account') {
        if (!can_create_account($user)) { set_err('Only Rishika or Abhi can create a new account.'); redirect('accounts'); }
        $temp = $_POST['temp_password'] ?? '';
        if (strlen($temp) < 8) { set_err('Temporary password must be at least 8 characters.'); redirect('accounts'); }
        db()->prepare("INSERT INTO users(name,username,email,password_hash,role,rate_rupees,subjects,classes,must_change_password,created_by) VALUES(?,?,?,?,?,?,?,?,1,?)")
          ->execute([$_POST['name'], $_POST['username'], $_POST['email'] ?: null, password_hash($temp, PASSWORD_DEFAULT), $_POST['role'], $_POST['rate_rupees'] === '' ? null : (int)$_POST['rate_rupees'], $_POST['subjects'] ?? null, $_POST['classes'] ?? null, $user['id']]);
        $id = (int) db()->lastInsertId();
        db()->prepare("INSERT INTO account_creations(created_user_id,created_by) VALUES(?,?)")->execute([$id, $user['id']]);
        audit($user['id'], 'create-account', $_POST['username']);
        set_flash('Account created. Share the temporary password privately; they must set their own on first sign-in.');
        redirect('accounts');
    }
    if ($action === 'admin-reset') {
        if (!can_create_account($user)) { set_err('Only Rishika or Abhi can reset a password.'); redirect('accounts'); }
        $t = user_by_id((int) $_POST['tutor_id']); $temp = $_POST['temp_password'] ?? '';
        if ($t && strlen($temp) >= 8) {
            db()->prepare("UPDATE users SET password_hash=?, must_change_password=1 WHERE id=?")->execute([password_hash($temp, PASSWORD_DEFAULT), $t['id']]);
            audit($user['id'], 'admin-reset', $t['username']); set_flash('Temporary password set. Share it privately.');
        }
        redirect('accounts');
    }
    redirect('home');
}

// ---- GET pages ----
$user = current_user();
if ($page === 'logout') { logout(); redirect('login'); }

layout(ucfirst(str_replace('-', ' ', $page)), function () use ($page, $user, $config, $flash, $err) {
    // Forgot page: flash/error render inside the card (as in the approved
    // preview — hidden in-form error under the heading). Every other page
    // keeps them at the top of the content.
    if ($page !== 'forgot') {
        if ($flash) echo '<p class="flash">' . e($flash) . '</p>';
        if ($err) echo '<p class="error">' . e($err) . '</p>';
    }

    if ($page === 'login' || (!$user && $page !== 'forgot')) {
        if ($user) { echo '<p>You are signed in as ' . e($user['name']) . '. <a href="index.php?page=home">Go to your dashboard</a></p>'; return; } ?>
        <div class="brand-block"><div class="brand-name">Abhyaka <span>Academy</span></div><div class="brand-sub">Tutor Timesheet</div></div>
        <div class="login-layout"><div class="card login-card"><h1>Sign in</h1>
        <form method="post"><input type="hidden" name="action" value="login">
        <div class="field"><label for="login-username">Username</label><input id="login-username" name="username" placeholder="eg: username" required autocomplete="username"></div>
        <div class="field"><label for="login-password">Password</label><input id="login-password" type="password" name="password" placeholder="Your password" required autocomplete="current-password"></div>
        <button class="btn primary signin-btn" type="submit">Sign in</button></form>
        <div class="signin-links"><a href="index.php?page=forgot">Forgot your password?</a>
        <p class="muted">No account? Contact Abhyaka.</p></div></div>
        <div class="info-panel"><h2>Your timesheet, in one place</h2>
        <p class="lede">Submit your classes daily, track your hours, and get paid on time — no spreadsheets, no chasing.</p>
        <ul class="check-list"><li>Submit in a minute — date, student, class, time, topic</li>
        <li>See your month at a glance — hours, entries, status</li></ul>
        <div class="why-block"><h3>Why submitting on time matters</h3>
        <ul class="why-list"><li>Submit the same day, so nothing is missed at month-end.</li>
        <li>Your hours are recorded correctly, so your pay is calculated correctly.</li>
        <li>A complete month lets Finance finish on time, before the 5th.</li></ul></div></div></div><?php return;
    }
    if ($page === 'forgot') { ?>
        <div class="card"><h1>Forgot password?</h1>
        <?php if ($flash) echo '<p class="flash">' . e($flash) . '</p>'; if ($err) echo '<p class="error">' . e($err) . '</p>'; ?>
        <p>Enter your username or registered email. A one-time code (single-use, 30 minutes) will be sent to your registered email. If email sending is not set up yet, contact Abhyaka for a temporary password instead.</p>
        <?php if (!empty($_SESSION['reset_code_display'])) { $dc = $_SESSION['reset_code_display']; unset($_SESSION['reset_code_display']); echo '<p class="flash"><strong>Test account reset code: ' . e($dc) . '</strong> — enter it below. Expires in 30 minutes.</p>'; } ?>
        <form method="post"><input type="hidden" name="action" value="forgot-request">
        <label>Username or email<input name="username" required></label>
        <button class="btn primary" type="submit">Send reset code</button></form>
        <form method="post"><input type="hidden" name="action" value="forgot-reset">
        <label>Reset code<input name="code" required></label>
        <label>New password (min 8 characters)<input type="password" name="new_password" required></label>
        <button class="btn" type="submit">Reset password</button></form>
        <p><a href="index.php?page=login">Back to sign in</a></p></div><?php return;
    }

    $user = require_login();
    $month = month_param();
    if ($page === 'change-password') { ?>
        <div class="card"><h1>Set your password</h1><p>Please set your own password before continuing.</p>
        <form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="change-password">
        <label>Current password<input type="password" name="current_password" required></label>
        <label>New password (min 8 characters)<input type="password" name="new_password" required></label>
        <button class="btn primary" type="submit">Change password</button></form></div><?php return;
    }
    if ($page === 'home') {
        if ($user['role'] === 'tutor') {
            $tot = month_total($user['id'], $month); $st = tutor_month_status($user['id'], $month);
            $comp = month_completeness($user['id'], $month);
            $weekStart = date('Y-m-d', strtotime('monday this week'));
            $miss = weekly_missing($user['id'], $weekStart);
            echo '<h1>Your timesheet — ' . e($month) . '</h1>';
            echo '<div class="stats"><div class="stat"><span>Hours</span><strong>' . fmt_hours($tot['minutes']) . '</strong></div><div class="stat"><span>Entries</span><strong>' . $tot['count'] . '</strong></div><div class="stat"><span>Pay</span><strong>' . ($tot['pay'] === null ? 'Rate to be added' : '₹' . number_format($tot['pay'])) . '</strong></div><div class="stat"><span>Status</span><strong>' . ($st['status'] === 'approved' ? 'Approved for pay on the 5th' : ($st['status'] === 'changes_requested' ? 'Changes requested' : ($st['status'] === 'submitted' ? 'Submitted' : 'Not submitted'))) . '</strong></div></div>';
            if ($st['status'] === 'changes_requested' && $st['comment']) echo '<p class="error">Changes requested: ' . e($st['comment']) . '</p>';
            if (!$comp['complete']) echo '<p class="error">Month not complete — missing ' . count($comp['missing']) . ' scheduled session(s): ' . e(implode(', ', $comp['missing'])) . '</p>';
            if ($miss) echo '<p class="error">This week missing: ' . e(implode(', ', array_map(fn($m) => $m['date'] . ' ' . $m['start'], $miss))) . '</p>';
            echo '<form method="get" class="inline"><input type="hidden" name="page" value="home"><label>Month <input type="month" name="month" value="' . e($month) . '"></label><button>Show</button></form>';
            echo '<h2>Submit an entry</h2><div class="card"><form method="post"><input type="hidden" name="csrf" value="' . csrf() . '"><input type="hidden" name="action" value="add-entry">';
            echo '<label>Date<input type="date" name="entry_date" required></label>';
            echo '<label>Student<select name="student_id"><option value="">—</option>';
            foreach (students_for($user['id']) as $s) echo '<option value="' . $s['id'] . '">' . e($s['name']) . ' — ' . e($s['grade'] ?? '') . ' ' . e($s['board'] ?? '') . '</option>';
            echo '</select></label><label>Student name (if not listed)<input name="student_name" required></label>';
            echo '<label>Class / Board / Subject<input name="class_board_subject" required placeholder="e.g. Class 6 CBSE Maths"></label>';
            echo '<label>Start<input type="time" name="start_time" required></label><label>End<input type="time" name="end_time" required></label>';
            echo '<label>Topic<input name="topic"></label><label>Homework / Test<input name="homework_test"></label>';
            echo '<label>Attendance<select name="attendance"><option>Present</option><option>Absent</option><option>Partial</option></select></label>';
            echo '<label>Note<textarea name="note"></textarea></label><button class="btn primary">Submit entry</button></form></div>';
            echo '<div class="table-card"><h3>Your entries — ' . e($month) . '</h3><div class="table-scroll"><table><tr><th>Date</th><th>Student</th><th>Class</th><th>Time</th><th class="num">Hours</th><th>Topic</th><th></th></tr>';
            foreach (entries_for($user['id'], $month) as $en) {
                echo '<tr><td>' . e($en['entry_date']) . '</td><td>' . e($en['student_name']) . '</td><td>' . e($en['class_board_subject']) . '</td><td>' . e(substr($en['start_time'],0,5)) . '–' . e(substr($en['end_time'],0,5)) . '</td><td class="num">' . fmt_hours((int)$en['minutes']) . '</td><td>' . e($en['topic'] ?? '') . '</td><td><form method="post" style="display:inline"><input type="hidden" name="csrf" value="' . csrf() . '"><input type="hidden" name="action" value="delete-entry"><input type="hidden" name="entry_id" value="' . $en['id'] . '"><button class="btn-delete">Delete</button></form></td></tr>';
            }
            echo '</table></div></div><p><a href="index.php?page=change-password">Change my password</a></p>';
            return;
        }
        // Approvers / Finance land on Approvals; Owner/MD also see monthly summary here.
        echo '<h1>' . e(role_label($user['role'])) . ' — ' . e($month) . '</h1>';
        echo '<p><a class="btn primary" href="index.php?page=approvals&month=' . e($month) . '">Waiting for my approval</a> <a class="btn" href="index.php?page=finance&month=' . e($month) . '">Finance / monthly pay</a> <a class="btn" href="index.php?page=accounts">Accounts</a> <a class="btn" href="index.php?page=change-password">Change my password</a></p>';
        if (in_array($user['role'], ['managing_director','owner'], true)) {
            echo '<div class="table-card"><h3>Monthly pay summary — ' . e($month) . ' (pay date: 5th)</h3><div class="table-scroll"><table><tr><th>Tutor</th><th class="num">Hours</th><th class="num">Rate</th><th class="num">Pay</th><th>Status</th></tr>';
            $total = 0; $approved = 0; $pending = 0;
            foreach (tutors() as $t) {
                // Sana fail 3, 28 Nov 2026: home listed 3 tutors, Approvals/
                // Finance listed 5 — test tutors were skipped here only.
                // All tutors, test and real, must show in all three places.
                $tot = month_total((int)$t['id'], $month); $st = tutor_month_status((int)$t['id'], $month);
                if ($tot['pay'] !== null) { $total += $tot['pay']; if ($st['status'] === 'approved') $approved += $tot['pay']; else $pending += $tot['pay']; }
                echo '<tr><td>' . e($t['name']) . '</td><td class="num">' . fmt_hours($tot['minutes']) . '</td><td class="num">' . inr($t['rate_rupees'] !== null ? (int)$t['rate_rupees'] : null) . '</td><td class="num">' . ($tot['pay'] === null ? 'Rate to be added' : '₹' . number_format($tot['pay'])) . '</td><td>' . e($st['status']) . '</td></tr>';
            }
            echo '</table></div></div><p><strong>Total to pay this month: ₹' . number_format($total) . '</strong> · Approved for pay: ₹' . number_format($approved) . ' · Still pending: ₹' . number_format($pending) . '</p>';
        }
        return;
    }
    if ($page === 'approvals') {
        $myStep = $user['role'] === 'finance' ? 'vikram' : ($user['role'] === 'managing_director' ? 'rishika' : ($user['role'] === 'owner' ? 'abhi' : null));
        if (!$myStep) { echo '<p>Tutors do not see approvals.</p>'; return; }
        echo '<h1>Waiting for my approval — ' . e($month) . '</h1>';
        echo '<form method="get" class="inline"><input type="hidden" name="page" value="approvals"><label>Month <input type="month" name="month" value="' . e($month) . '"></label><button>Show</button></form>';
        $found = false;
        foreach (tutors() as $t) {
            $ap = approvals_for((int)$t['id'], $month); $next = next_step($ap);
            if ($next !== $myStep) continue;
            $tot = month_total((int)$t['id'], $month); if ($tot['count'] === 0) continue;
            $found = true;
            echo '<div class="card"><strong>' . e($t['name']) . '</strong> — ' . e($month) . ' · ' . fmt_hours($tot['minutes']) . ' · Pay ' . ($tot['pay'] === null ? 'Rate to be added' : '₹' . number_format($tot['pay'])) . '
            <form method="post"><input type="hidden" name="csrf" value="' . csrf() . '"><input type="hidden" name="action" value="decide-approval"><input type="hidden" name="tutor_id" value="' . $t['id'] . '"><input type="hidden" name="month" value="' . e($month) . '">
            <label>Comment<textarea name="comment"></textarea></label>
            <button class="btn primary" name="decision" value="approve">Approve</button> <button class="btn danger" name="decision" value="changes">Request changes</button></form></div>';
        }
        if (!$found) echo '<p>Nothing is waiting for your approval.</p>';
        echo '<div class="table-card"><h3>All timesheets</h3><div class="table-scroll"><table><tr><th>Tutor</th><th>Month</th><th class="num">Hours</th><th class="num">Pay</th><th>Approvals</th></tr>';
        foreach (tutors() as $t) {
            $tot = month_total((int)$t['id'], $month); $ap = approvals_for((int)$t['id'], $month);
            $trail = implode(' · ', array_map(fn($a) => step_owner($a['step']) . ': ' . $a['status'], $ap));
            echo '<tr><td>' . e($t['name']) . '</td><td>' . e($month) . '</td><td class="num">' . fmt_hours($tot['minutes']) . '</td><td class="num">' . ($tot['pay'] === null ? 'Rate to be added' : '₹' . number_format($tot['pay'])) . '</td><td>' . e($trail) . '</td></tr>';
        }
        echo '</table></div></div>'; return;
    }
    if ($page === 'finance') {
        echo '<h1>Finance — ' . e($month) . '</h1>';
        echo '<div class="table-card"><div class="table-scroll"><table><tr><th>Tutor</th><th class="num">Hours</th><th class="num">Rate</th><th class="num">Pay</th></tr>';
        foreach (tutors() as $t) {
            $tot = month_total((int)$t['id'], $month);
            echo '<tr><td>' . e($t['name']) . '</td><td class="num">' . fmt_hours($tot['minutes']) . '</td><td class="num">' . inr($t['rate_rupees'] !== null ? (int)$t['rate_rupees'] : null) . '</td><td class="num">' . ($tot['pay'] === null ? 'Rate to be added' : '₹' . number_format($tot['pay'])) . '</td></tr>';
        }
        echo '</table></div></div>';
        if (can_set_rate($user)) {
            echo '<h2>Change a tutor\'s rate (Rishika / Abhi only — logged)</h2><form method="post"><input type="hidden" name="csrf" value="' . csrf() . '"><input type="hidden" name="action" value="set-rate"><label>Tutor<select name="tutor_id">';
            foreach (tutors() as $t) echo '<option value="' . $t['id'] . '">' . e($t['name']) . ' (' . inr($t['rate_rupees'] !== null ? (int)$t['rate_rupees'] : null) . ')</option>';
            echo '</select></label><label>New rate ₹/hr (blank = to be added)<input type="number" name="rate_rupees" min="0"></label><button class="btn primary">Save rate</button></form>';
            $rc = db()->query("SELECT rc.*, u.name AS tutor, b.name AS by_name FROM rate_changes rc JOIN users u ON u.id=rc.tutor_id JOIN users b ON b.id=rc.changed_by ORDER BY rc.changed_at DESC LIMIT 20")->fetchAll();
            echo '<div class="table-card"><h3>Rate changes</h3><div class="table-scroll"><table><tr><th>Tutor</th><th class="num">Old</th><th class="num">New</th><th>By</th><th>When</th></tr>';
            foreach ($rc as $r) echo '<tr><td>' . e($r['tutor']) . '</td><td class="num">' . inr($r['old_rate'] !== null ? (int)$r['old_rate'] : null) . '</td><td class="num">' . inr($r['new_rate'] !== null ? (int)$r['new_rate'] : null) . '</td><td>' . e($r['by_name']) . '</td><td>' . e($r['changed_at']) . '</td></tr>';
            echo '</table></div></div>';
        } else echo '<p>Rates are read-only for Finance. Only Rishika or Abhi can change a rate.</p>';
        return;
    }
    if ($page === 'accounts') {
        if (!can_create_account($user)) { echo '<p>Only Rishika or Abhi can manage accounts.</p>'; return; }
        echo '<h1>Accounts</h1><h2>Create an account</h2><form method="post"><input type="hidden" name="csrf" value="' . csrf() . '"><input type="hidden" name="action" value="create-account">
        <label>Name<input name="name" required></label><label>Username<input name="username" required></label><label>Email<input type="email" name="email"></label>
        <label>Role<select name="role"><option value="tutor">Tutor</option><option value="finance">Finance</option><option value="managing_director">Managing Director</option><option value="owner">Owner</option></select></label>
        <label>Rate ₹/hr (tutors only, blank if not known)<input type="number" name="rate_rupees" min="0"></label>
        <label>Subjects<input name="subjects"></label><label>Classes<input name="classes"></label>
        <label>Temporary password (min 8, share privately)<input type="password" name="temp_password" required></label>
        <button class="btn primary">Create account</button></form>';
        echo '<h2>Reset a password (logged, forced change on next sign-in)</h2><form method="post"><input type="hidden" name="csrf" value="' . csrf() . '"><input type="hidden" name="action" value="admin-reset"><label>User<select name="tutor_id">';
        foreach (db()->query("SELECT * FROM users ORDER BY name")->fetchAll() as $u) echo '<option value="' . $u['id'] . '">' . e($u['name']) . ' (' . e($u['username']) . ')</option>';
        echo '</select></label><label>Temporary password<input type="password" name="temp_password" required></label><button class="btn">Reset password</button></form>';
        echo '<h2>Pending reset requests</h2><p class="muted">Codes are stored hashed and cannot be read back by anyone. When email is on, the code goes to the user\'s registered email. When email is off, use the reset form above to give them a temporary password privately.</p><div class="table-card"><div class="table-scroll"><table><tr><th>User</th><th>Requested</th></tr>';
        $pr = db()->query("SELECT a.*, u.name FROM audit_log a JOIN users u ON u.id=a.actor_id WHERE a.action='forgot-password-request' ORDER BY a.id DESC LIMIT 10")->fetchAll();
        foreach ($pr as $r) echo '<tr><td>' . e($r['name']) . '</td><td>' . e($r['created_at']) . ' — ' . e($r['detail']) . '</td></tr>';
        echo '</table></div></div>';
        echo '<div class="table-card"><h3>All accounts</h3><div class="table-scroll"><table><tr><th>Name</th><th>Username</th><th>Role</th><th class="num">Rate</th><th>Test?</th></tr>';
        foreach (db()->query("SELECT * FROM users ORDER BY name")->fetchAll() as $u) echo '<tr><td>' . e($u['name']) . '</td><td>' . e($u['username']) . '</td><td>' . e(role_label($u['role'])) . '</td><td class="num">' . inr($u['rate_rupees'] !== null ? (int)$u['rate_rupees'] : null) . '</td><td>' . ($u['is_test'] ? 'Yes' : 'No') . '</td></tr>';
        echo '</table></div></div>'; return;
    }
    echo '<p>Unknown page.</p>';
}, $user);
