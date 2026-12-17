<?php
// Database configuration for XAMPP / MySQL
$host = '127.0.0.1';
$db   = 'campus_loan_db';
$user = 'root';
$pass = '';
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
        <p>Make sure MySQL is running in XAMPP and you have imported <code>sql/schema_and_seed.sql</code> in phpMyAdmin.</p>
    </div>');
}
