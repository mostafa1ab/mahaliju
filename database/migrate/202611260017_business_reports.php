<?php
/**
 * MahaliJu - Migration 017
 * ساختار ثبت و رسیدگی به گزارش تخلف کسب‌وکارها.
 * ارسال گزارش تا راه‌اندازی احراز هویت واقعی سمت سرور فعال نخواهد شد.
 */

return static function (PDO $pdo): void {
    $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($schema === '') {
        throw new RuntimeException('نام دیتابیس فعال قابل تشخیص نیست.');
    }

    $requiredTables = ['businesses', 'users'];
    foreach ($requiredTables as $table) {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table]);
        if (!$stmt->fetchColumn()) {
            throw new RuntimeException("جدول {$table} وجود ندارد؛ ساخت گزارش‌ها متوقف شد.");
        }
    }

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `business_reports` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `reporter_user_id` BIGINT UNSIGNED NOT NULL,
    `reason` VARCHAR(50) NOT NULL,
    `details` VARCHAR(1500) NULL,
    `status` ENUM('pending', 'approved', 'rejected', 'resolved') NOT NULL DEFAULT 'pending',
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` DATETIME NULL,
    `admin_note` VARCHAR(1500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_business_reports_business_status_created` (`business_id`, `status`, `created_at`),
    KEY `idx_business_reports_reporter_created` (`reporter_user_id`, `created_at`),
    KEY `idx_business_reports_status_created` (`status`, `created_at`),
    CONSTRAINT `fk_business_reports_business`
        FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_business_reports_reporter`
        FOREIGN KEY (`reporter_user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_business_reports_reviewer`
        FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
    );
};
