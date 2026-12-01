<?php
/** اجرای دستی Migrationها در صورت نیاز: php core/migrate.php */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("این ابزار فقط از طریق CLI قابل اجراست.\n");
}

$config = require __DIR__ . '/database.php';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
];

try {
    $databaseName = $config['database'];
    if (!is_string($databaseName) || !preg_match('/^[a-zA-Z0-9_]+$/', $databaseName)) {
        throw new RuntimeException('نام دیتابیس نامعتبر است.');
    }

    // فقط محیط توسعه اجازه ایجاد خودکار دیتابیس دارد؛ در Production دیتابیس
    // باید پیش از استقرار توسط مدیر سرور ایجاد شده باشد.
    if (($config['environment'] ?? 'production') === 'development') {
        $server = new PDO(
            "mysql:host={$config['host']};port={$config['port']};charset=utf8mb4",
            $config['username'],
            $config['password'],
            $options
        );
        $server->exec("CREATE DATABASE IF NOT EXISTS `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $server = null;
    }

    $pdo = new PDO(
        "mysql:host={$config['host']};port={$config['port']};dbname={$databaseName};charset=utf8mb4",
        $config['username'],
        $config['password'],
        $options
    );
    $pdo->exec("SET time_zone = '+00:00'");

    require_once __DIR__ . '/migration_runner.php';
    MigrationRunner::run($pdo, true);
} catch (Throwable $e) {
    fwrite(STDERR, "خطا در اجرای Migration: {$e->getMessage()}\n");
    exit(1);
}
