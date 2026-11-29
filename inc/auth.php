<?php
require_once __DIR__ . '/functions.php';
function start_session(): void {
    $c = db_config();
    if (session_status() === PHP_SESSION_NONE) {
        session_name($c['session_name'] ?? 'abhyaka_timesheet');
        session_start();
    }
}
function current_user(): ?array {
    start_session();
    if (empty($_SESSION['user_id'])) return null;
    return user_by_id((int) $_SESSION['user_id']);
}
function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: index.php?page=login'); exit; }
    if (!empty($u['must_change_password'])) {
        $page = $_GET['page'] ?? '';
        if ($page !== 'change-password' && $page !== 'logout') { header('Location: index.php?page=change-password'); exit; }
    }
    return $u;
}
function login(string $username, string $password): ?array {
    $u = user_by_username($username);
    if (!$u || !password_verify($password, $u['password_hash'])) return null;
    start_session(); session_regenerate_id(true);
    $_SESSION['user_id'] = $u['id'];
    audit($u['id'], 'login', $u['username']);
    return $u;
}
function logout(): void { start_session(); session_destroy(); }
function csrf(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function check_csrf(): void {
    start_session();
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) { http_response_code(403); die('Invalid session. Please sign in again.'); }
}
