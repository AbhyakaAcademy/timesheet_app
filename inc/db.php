<?php
// PDO connection. MySQL in production, SQLite only for local verification.
function db_config(): array {
    $f = __DIR__ . '/config.php';
    if (!file_exists($f)) { $f = __DIR__ . '/config.sample.php'; }
    return require $f;
}
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = db_config();
    if (($c['db_driver'] ?? 'mysql') === 'sqlite') {
        $dir = dirname($c['db_sqlite_path']); if (!is_dir($dir)) mkdir($dir, 0755, true);
        $pdo = new PDO('sqlite:' . $c['db_sqlite_path']);
    } else {
        $dsn = "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}
function audit(?int $actorId, string $action, string $detail = ''): void {
    try { $s = db()->prepare("INSERT INTO audit_log(actor_id,action,detail) VALUES(?,?,?)");
        $s->execute([$actorId, $action, $detail]); } catch (Throwable $e) { /* never break the request */ }
}
