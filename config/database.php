<?php

$host = "localhost";
$dbname = "barangay_management_system";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                 PDO::ATTR_EMULATE_PREPARES   => false]
            );
        } catch (PDOException $e) {
            die('<div style="background:#0a0a0a;color:#f88;padding:24px;font-family:monospace;">
                <b>Database Error:</b><br><br>' . htmlspecialchars($e->getMessage()) . '<br><br>
                1. Run database.sql in phpMyAdmin<br>
                2. Make sure Apache &amp; MySQL are running
                </div>');
        }
    }
    return $pdo;
}
?>
