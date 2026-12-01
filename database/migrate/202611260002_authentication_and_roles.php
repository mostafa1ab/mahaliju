<?php
/**
 * تکمیل زیرساخت کاربران و احراز هویت.
 * این Migration برای اجرای مجدد امن طراحی شده و داده‌های موجود را حذف نمی‌کند.
 */

return static function (PDO $pdo): void {
    $databaseName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    $columnExists = static function (string $table, string $column) use ($pdo, $databaseName): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND COLUMN_NAME = :column
             LIMIT 1'
        );
        $stmt->execute([
            ':schema' => $databaseName,
            ':table' => $table,
            ':column' => $column,
        ]);
        return (bool) $stmt->fetchColumn();
    };

    $indexExists = static function (string $table, string $index) use ($pdo, $databaseName): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND INDEX_NAME = :index
             LIMIT 1'
        );
        $stmt->execute([
            ':schema' => $databaseName,
            ':table' => $table,
            ':index' => $index,
        ]);
        return (bool) $stmt->fetchColumn();
    };

    // users: مهلت پاک‌سازی دائمی پس از حذف نرم.
    if (!$columnExists('users', 'purge_after')) {
        $pdo->exec('ALTER TABLE `users` ADD COLUMN `purge_after` DATETIME NULL AFTER `deleted_at`');
    }

    // E.164 با علامت + حداکثر 16 کاراکتر است. فقط طول ستون افزایش می‌یابد.
    $phoneColumn = $pdo->query(
        "SELECT CHARACTER_MAXIMUM_LENGTH
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'phone'"
    )->fetchColumn();

    if ($phoneColumn === false) {
        throw new RuntimeException('ستون users.phone پیدا نشد؛ Migration متوقف شد.');
    }

    if ((int) $phoneColumn < 16) {
        $pdo->exec('ALTER TABLE `users` MODIFY `phone` VARCHAR(16) NOT NULL');
    }

    if (!$indexExists('users', 'idx_users_purge_after')) {
        $pdo->exec('CREATE INDEX `idx_users_purge_after` ON `users` (`purge_after`)');
    }

    if (!$indexExists('users', 'idx_users_deleted_at')) {
        $pdo->exec('CREATE INDEX `idx_users_deleted_at` ON `users` (`deleted_at`)');
    }

    // نقش‌های پایه؛ INSERT IGNORE نقش‌های سفارشی و شناسه‌های موجود را دست‌کاری نمی‌کند.
    $roleInsert = $pdo->prepare(
        'INSERT IGNORE INTO `roles` (`name`, `slug`, `description`)
         VALUES (:name, :slug, :description)'
    );

    $roles = [
        ['name' => 'کاربر عادی', 'slug' => 'user', 'description' => 'نقش پایه تمام حساب‌های کاربری'],
        ['name' => 'مدیر کسب‌وکار', 'slug' => 'business', 'description' => 'مدیریت یک یا چند کسب‌وکار متعلق به حساب'],
        ['name' => 'متخصص', 'slug' => 'specialist', 'description' => 'ارائه پیشنهاد برای درخواست‌های خدمات'],
        ['name' => 'مدیر سایت', 'slug' => 'admin', 'description' => 'مدیریت و نظارت بر وب‌سایت'],
    ];

    foreach ($roles as $role) {
        $roleInsert->execute([
            ':name' => $role['name'],
            ':slug' => $role['slug'],
            ':description' => $role['description'],
        ]);
    }

    // تمام حساب‌های قدیمی نقش پایه user می‌گیرند؛ نقش‌های دیگرشان حفظ می‌شود.
    $pdo->exec(
        "INSERT IGNORE INTO `user_roles` (`user_id`, `role_id`, `assigned_at`, `assigned_by`)
         SELECT u.`id`, r.`id`, CURRENT_TIMESTAMP, NULL
         FROM `users` u
         INNER JOIN `roles` r ON r.`slug` = 'user'"
    );

    // OTP: فقط هش کد ذخیره می‌شود؛ کد خام نباید در دیتابیس یا لاگ ثبت شود.
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `user_otps` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `phone` VARCHAR(16) NOT NULL,
    `code_hash` CHAR(64) NOT NULL,
    `purpose` VARCHAR(32) NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `expires_at` DATETIME NOT NULL,
    `resend_after` DATETIME NULL,
    `consumed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_otps_phone_purpose_created` (`phone`, `purpose`, `created_at`),
    KEY `idx_user_otps_expires_at` (`expires_at`),
    KEY `idx_user_otps_user_created` (`user_id`, `created_at`),
    CONSTRAINT `fk_user_otps_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    );

    // نشست مستقل برای هر دستگاه؛ فقط هش توکن نشست نگهداری می‌شود.
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `user_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `device_name` VARCHAR(120) NULL,
    `user_agent` VARCHAR(500) NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_activity_at` DATETIME NULL,
    `expires_at` DATETIME NOT NULL,
    `revoked_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_sessions_token_hash` (`token_hash`),
    KEY `idx_user_sessions_user_state` (`user_id`, `revoked_at`, `expires_at`),
    KEY `idx_user_sessions_expires_at` (`expires_at`),
    CONSTRAINT `fk_user_sessions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    );
};
