<?php
// Database configuration for Docker (via env vars) or XAMPP / MySQL
$host = getenv('DB_HOST') ?: '127.0.0.1';
$db   = getenv('DB_NAME') ?: 'campus_loan_db';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:24px;color:#8b0000;background:#fdeaea;border:1px solid #f5c2c7;border-radius:8px;margin:20px;">
        <h3>Database Connection Failed</h3>
        <p>' . htmlspecialchars($e->getMessage()) . '</p>
        <p>Make sure MySQL is running in XAMPP / Docker and you have imported <code>sql/campus_loan_db.sql</code> in phpMyAdmin.</p>
    </div>');
}

/**
 * Run a database operation inside an explicit REPEATABLE READ transaction
 * with automatic rollback on error and retry on InnoDB deadlock (1213).
 */
function withRepeatableRead(PDO $pdo, callable $callback, bool $readOnly = false, int $maxRetries = 2)
{
    $mode = $readOnly ? 'READ ONLY' : 'READ WRITE';

    for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
        $pdo->exec("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, $mode");
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            if ($pdo->inTransaction()) {
                $pdo->commit();
            }
            return $result;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $isDeadlock = ($e->getCode() === '40001') || (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1213);
            if ($isDeadlock && $attempt < $maxRetries) {
                usleep(50000 * ($attempt + 1));
                continue;
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
