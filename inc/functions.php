<?php
require_once __DIR__ . '/db.php';

function e(string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function inr(?int $n): string { return $n === null ? 'Rate to be added' : '₹' . number_format($n); }
function minutes_between(string $start, string $end): int {
    $a = strtotime("2000-01-01 $start"); $b = strtotime("2000-01-01 $end");
    return max(0, (int) round(($b - $a) / 60));
}
function fmt_hours(int $minutes): string {
    return number_format($minutes / 60, 2) . ' hrs';
}
function user_by_username(string $u): ?array {
    $s = db()->prepare("SELECT * FROM users WHERE username=?"); $s->execute([$u]);
    return $s->fetch() ?: null;
}
function user_by_id(int $id): ?array {
    $s = db()->prepare("SELECT * FROM users WHERE id=?"); $s->execute([$id]);
    return $s->fetch() ?: null;
}
function tutors(): array {
    return db()->query("SELECT * FROM users WHERE role='tutor' ORDER BY name")->fetchAll();
}
function students_for(int $tutorId): array {
    $s = db()->prepare("SELECT * FROM students WHERE tutor_id=? ORDER BY name"); $s->execute([$tutorId]);
    return $s->fetchAll();
}
function entries_for(int $tutorId, string $month): array {
    $s = db()->prepare("SELECT * FROM entries WHERE tutor_id=? AND substr(entry_date,1,7)=? ORDER BY entry_date, start_time");
    $s->execute([$tutorId, $month]); return $s->fetchAll();
}
function month_total(int $tutorId, string $month): array {
    $rows = entries_for($tutorId, $month);
    $minutes = array_sum(array_column($rows, 'minutes'));
    $u = user_by_id($tutorId);
    $pay = ($u && $u['rate_rupees'] !== null) ? (int) round($minutes / 60 * (int)$u['rate_rupees']) : null;
    return ['minutes' => $minutes, 'pay' => $pay, 'count' => count($rows), 'rate' => $u['rate_rupees'] ?? null];
}
/** Ensure the 3 approval rows exist for a tutor-month; return them. */
function approvals_for(int $tutorId, string $month): array {
    $pdo = db();
    $driver = (db_config()['db_driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
    $ignore = $driver === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
    foreach (['vikram','rishika','abhi'] as $step) {
        $pdo->prepare("$ignore INTO month_approvals(tutor_id,month,step) VALUES(?,?,?)")
            ->execute([$tutorId, $month, $step]);
    }
    $s = $pdo->prepare("SELECT * FROM month_approvals WHERE tutor_id=? AND month=? ORDER BY CASE step WHEN 'vikram' THEN 1 WHEN 'rishika' THEN 2 ELSE 3 END");
    $s->execute([$tutorId, $month]); return $s->fetchAll();
}
/** Reset a tutor-month's approvals to pending when an entry changes after
 * approval — Sana fail 2, 28 Nov 2026. Approvals are per tutor-month, so
 * once a month was approved, any later entry in that month inherited
 * "approved" with no approver action. A new/changed/deleted entry must
 * send the month back to Vikram for re-approval. */
function reset_month_approvals(int $tutorId, string $month): void {
    $pdo = db();
    $s = $pdo->prepare("SELECT COUNT(*) FROM month_approvals WHERE tutor_id=? AND month=? AND status IN ('approved','changes_requested')");
    $s->execute([$tutorId, $month]);
    if ((int)$s->fetchColumn() === 0) return;
    $pdo->prepare("UPDATE month_approvals SET status='pending', acted_by=NULL, acted_at=NULL, comment=NULL WHERE tutor_id=? AND month=?")
        ->execute([$tutorId, $month]);
    audit($tutorId, 'approval-reset', "$month reset to pending — entry changed after approval");
}
/** Next step still pending, or null when all approved. */
function next_step(array $approvals): ?string {
    foreach ($approvals as $a) if ($a['status'] === 'pending') return $a['step'];
    return null;
}
/** Tutor's overall status only — no approver names, steps, dates or comments. */
function tutor_month_status(int $tutorId, string $month): array {
    $ap = approvals_for($tutorId, $month);
    foreach ($ap as $a) {
        if ($a['status'] === 'changes_requested') return ['status' => 'changes_requested', 'comment' => $a['comment'] ?? ''];
    }
    $done = array_filter($ap, fn($a) => $a['status'] === 'approved');
    if (count($done) === 3) return ['status' => 'approved', 'comment' => ''];
    $rows = entries_for($tutorId, $month);
    return ['status' => $rows ? 'submitted' : 'not_submitted', 'comment' => ''];
}
/** Weekly missing check: scheduled sessions with no entry that day. */
function weekly_missing(int $tutorId, string $weekStartYmd): array {
    $pdo = db();
    $start = new DateTime($weekStartYmd);
    $missing = [];
    $all = $pdo->prepare("SELECT * FROM schedules WHERE tutor_id=?"); $all->execute([$tutorId]);
    $rows = $all->fetchAll();
    for ($i = 0; $i < 7; $i++) {
        $day = (clone $start)->modify("+$i days");
        $wd = (int) $day->format('N');
        foreach ($rows as $sc) {
            if ((int)$sc['weekday'] !== $wd) continue;
            $chk = $pdo->prepare("SELECT id FROM entries WHERE tutor_id=? AND entry_date=? LIMIT 1");
            $chk->execute([$tutorId, $day->format('Y-m-d')]);
            if (!$chk->fetch()) $missing[] = ['date' => $day->format('Y-m-d'), 'weekday' => $day->format('l'), 'start' => $sc['start_time'], 'students' => $sc['student_names']];
        }
    }
    return $missing;
}
/** Month-end completeness: every scheduled session in the month has an entry. */
function month_completeness(int $tutorId, string $month): array {
    $start = new DateTime($month . '-01'); $end = (clone $start)->modify('first day of next month');
    $missing = []; $due = 0;
    $pdo = db();
    $all = $pdo->prepare("SELECT * FROM schedules WHERE tutor_id=?"); $all->execute([$tutorId]);
    $rows = $all->fetchAll();
    for ($d = clone $start; $d < $end; $d->modify('+1 day')) {
        $wd = (int) $d->format('N');
        foreach ($rows as $sc) {
            if ((int)$sc['weekday'] !== $wd) continue;
            $due++;
            $chk = $pdo->prepare("SELECT id FROM entries WHERE tutor_id=? AND entry_date=? LIMIT 1");
            $chk->execute([$tutorId, $d->format('Y-m-d')]);
            if (!$chk->fetch()) $missing[] = $d->format('Y-m-d');
        }
    }
    return ['due' => $due, 'missing' => $missing, 'complete' => $due === 0 || empty($missing)];
}
function can_set_rate(array $u): bool { return in_array($u['role'], ['managing_director','owner'], true); }
function can_create_account(array $u): bool { return in_array($u['role'], ['managing_director','owner'], true); }
function role_label(string $r): string {
    return ['tutor'=>'Tutor','finance'=>'Finance','managing_director'=>'Managing Director','owner'=>'Owner'][$r] ?? $r;
}
function step_owner(string $step): string { return ['vikram'=>'Vikram','rishika'=>'Rishika','abhi'=>'Abhi'][$step] ?? $step; }
