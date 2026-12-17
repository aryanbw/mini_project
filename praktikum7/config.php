<?php
declare(strict_types=1);

session_start();

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'miniproject';
$dbUser = 'root';
$dbPass = '';

try {
    $server = new PDO(
        "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username VARCHAR(100) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY users_username_unique (username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('username', $columns, true) && in_array('name', $columns, true)) {
        $pdo->exec("ALTER TABLE users CHANGE COLUMN name username VARCHAR(100) NOT NULL");
        $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    }
    if (!in_array('password_hash', $columns, true) && in_array('password', $columns, true)) {
        $pdo->exec("ALTER TABLE users CHANGE COLUMN password password_hash VARCHAR(255) NOT NULL");
        $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    }
    if (in_array('email', $columns, true)) {
        $indexes = $pdo->query("SHOW INDEX FROM users")->fetchAll();
        foreach ($indexes as $index) {
            if (($index['Column_name'] ?? '') === 'email') {
                $pdo->exec("ALTER TABLE users DROP INDEX `{$index['Key_name']}`");
            }
        }
        $pdo->exec("ALTER TABLE users DROP COLUMN email");
    }
    $usernameIndex = $pdo->query("SHOW INDEX FROM users WHERE Key_name = 'users_username_unique'")->fetch();
    if (!$usernameIndex) {
        $pdo->exec("ALTER TABLE users ADD UNIQUE KEY users_username_unique (username)");
    }
} catch (PDOException $exception) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Database tidak dapat dijangkau. Pastikan MySQL/XAMPP aktif.']);
    exit;
}
