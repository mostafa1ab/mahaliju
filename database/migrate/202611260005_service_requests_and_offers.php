<?php
/**
 * مرحله پنجم: درخواست‌های خدمات، پیشنهادهای متخصصان و تاریخچه وضعیت.
 *
 * نکات ایمنی:
 * - ستون status قدیمی دست‌نخورده می‌ماند؛ معنای مقادیر عددی آن هنوز ممیزی نشده است.
 * - budget_min و budget_max قدیمی تبدیل نمی‌شوند؛ واحد/معنای آن‌ها باید از داده واقعی مشخص شود.
 * - selected_offer_id ابتدا nullable اضافه می‌شود و FK ترکیبی پس از ساخت service_offers ایجاد می‌شود.
 * - این Migration داده‌های موجود را حذف یا بازنویسی نمی‌کند.
 */

return static function (PDO $pdo): void {
    $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($schema === '') {
        throw new RuntimeException('نام دیتابیس فعال قابل تشخیص نیست.');
    }

    $tableExists = static function (string $table) use ($pdo, $schema): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table]);
        return (bool) $stmt->fetchColumn();
    };

    $columnExists = static function (string $table, string $column) use ($pdo, $schema): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND COLUMN_NAME = :column LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table, ':column' => $column]);
        return (bool) $stmt->fetchColumn();
    };

    $indexExists = static function (string $table, string $index) use ($pdo, $schema): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND INDEX_NAME = :index LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table, ':index' => $index]);
        return (bool) $stmt->fetchColumn();
    };

    $foreignKeyExists = static function (string $table, string $constraint) use ($pdo, $schema): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = :schema AND TABLE_NAME = :table
               AND CONSTRAINT_NAME = :constraint AND CONSTRAINT_TYPE = \'FOREIGN KEY\' LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table, ':constraint' => $constraint]);
        return (bool) $stmt->fetchColumn();
    };

    foreach (['service_requests', 'service_request_images', 'users', 'categories', 'locations', 'businesses'] as $table) {
        if (!$tableExists($table)) {
            throw new RuntimeException("جدول {$table} وجود ندارد؛ Migration درخواست‌های خدمات متوقف شد.");
        }
    }

    // ستون‌های افزایشی درخواست؛ ستون status و بودجه قدیمی حفظ می‌شوند.
    $requestColumns = [
        'workflow_status' => 'ALTER TABLE `service_requests` ADD COLUMN `workflow_status` VARCHAR(24) NULL AFTER `status`',
        'address' => 'ALTER TABLE `service_requests` ADD COLUMN `address` VARCHAR(500) NULL AFTER `description`',
        'latitude' => 'ALTER TABLE `service_requests` ADD COLUMN `latitude` DECIMAL(10,7) NULL AFTER `address`',
        'longitude' => 'ALTER TABLE `service_requests` ADD COLUMN `longitude` DECIMAL(10,7) NULL AFTER `latitude`',
        'selected_offer_id' => 'ALTER TABLE `service_requests` ADD COLUMN `selected_offer_id` BIGINT UNSIGNED NULL AFTER `workflow_status`',
        'selected_at' => 'ALTER TABLE `service_requests` ADD COLUMN `selected_at` DATETIME NULL AFTER `selected_offer_id`',
        'completed_at' => 'ALTER TABLE `service_requests` ADD COLUMN `completed_at` DATETIME NULL AFTER `selected_at`',
        'reviewed_by' => 'ALTER TABLE `service_requests` ADD COLUMN `reviewed_by` BIGINT UNSIGNED NULL AFTER `completed_at`',
        'reviewed_at' => 'ALTER TABLE `service_requests` ADD COLUMN `reviewed_at` DATETIME NULL AFTER `reviewed_by`',
        'rejection_reason' => 'ALTER TABLE `service_requests` ADD COLUMN `rejection_reason` VARCHAR(500) NULL AFTER `reviewed_at`',
        'purge_after' => 'ALTER TABLE `service_requests` ADD COLUMN `purge_after` DATETIME NULL AFTER `deleted_at`',
    ];

    foreach ($requestColumns as $column => $sql) {
        if (!$columnExists('service_requests', $column)) {
            $pdo->exec($sql);
        }
    }

    if (!$indexExists('service_requests', 'idx_service_requests_workflow_created')) {
        $pdo->exec('CREATE INDEX `idx_service_requests_workflow_created` ON `service_requests` (`workflow_status`, `created_at`)');
    }
    if (!$indexExists('service_requests', 'idx_service_requests_purge_after')) {
        $pdo->exec('CREATE INDEX `idx_service_requests_purge_after` ON `service_requests` (`purge_after`)');
    }
    if (!$indexExists('service_requests', 'idx_service_requests_reviewed_by')) {
        $pdo->exec('CREATE INDEX `idx_service_requests_reviewed_by` ON `service_requests` (`reviewed_by`)');
    }

    if (!$foreignKeyExists('service_requests', 'fk_service_requests_reviewed_by')) {
        $pdo->exec(
            'ALTER TABLE `service_requests` ADD CONSTRAINT `fk_service_requests_reviewed_by`
             FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    // افزودن alt_text و افزایش طول مسیر تصویر، بدون تغییر request_id قدیمی.
    if (!$columnExists('service_request_images', 'alt_text')) {
        $pdo->exec('ALTER TABLE `service_request_images` ADD COLUMN `alt_text` VARCHAR(255) NULL AFTER `image_path`');
    }

    $imagePathLength = $pdo->query(
        "SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'service_request_images' AND COLUMN_NAME = 'image_path'"
    )->fetchColumn();
    if ($imagePathLength === false) {
        throw new RuntimeException('ستون service_request_images.image_path پیدا نشد.');
    }
    if ((int) $imagePathLength < 500) {
        $pdo->exec('ALTER TABLE `service_request_images` MODIFY `image_path` VARCHAR(500) NOT NULL');
    }

    // پیشنهادهای متخصصان. وضعیت‌ها در بک‌اند اعتبارسنجی می‌شوند.
    if (!$tableExists('service_offers')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE `service_offers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_request_id` BIGINT UNSIGNED NOT NULL,
    `specialist_user_id` BIGINT UNSIGNED NOT NULL,
    `business_id` BIGINT UNSIGNED NULL,
    `price_type` VARCHAR(16) NOT NULL DEFAULT 'fixed',
    `price_toman` BIGINT UNSIGNED NULL,
    `description` TEXT NOT NULL,
    `timeframe` VARCHAR(30) NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'submitted',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_service_offers_request_specialist` (`service_request_id`, `specialist_user_id`),
    UNIQUE KEY `uq_service_offers_request_id_id` (`service_request_id`, `id`),
    KEY `idx_service_offers_request_status_created` (`service_request_id`, `status`, `created_at`),
    KEY `idx_service_offers_specialist_created` (`specialist_user_id`, `created_at`),
    KEY `idx_service_offers_business_created` (`business_id`, `created_at`),
    CONSTRAINT `fk_service_offers_request`
        FOREIGN KEY (`service_request_id`) REFERENCES `service_requests` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_service_offers_specialist`
        FOREIGN KEY (`specialist_user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_service_offers_business`
        FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
    }

    // تاریخچه تغییر وضعیت؛ ثبت تاریخچه و تغییر وضعیت باید در یک تراکنش برنامه‌ای انجام شود.
    if (!$tableExists('service_request_status_history')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE `service_request_status_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_request_id` BIGINT UNSIGNED NOT NULL,
    `old_status` VARCHAR(24) NULL,
    `new_status` VARCHAR(24) NOT NULL,
    `changed_by` BIGINT UNSIGNED NULL,
    `description` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_request_history_request_created` (`service_request_id`, `created_at`),
    KEY `idx_request_history_changed_by_created` (`changed_by`, `created_at`),
    CONSTRAINT `fk_request_history_request`
        FOREIGN KEY (`service_request_id`) REFERENCES `service_requests` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_request_history_user`
        FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
    }

    // FK ترکیبی تضمین می‌کند پیشنهاد انتخاب‌شده متعلق به همان درخواست باشد.
    // ابتدا بررسی داده‌های فعلی تا در اجرای مجدد/وجود داده ناسازگار، خطای مبهم نگیریم.
    $invalidSelectedOffer = (int) $pdo->query(
        'SELECT COUNT(*) FROM `service_requests` r
         LEFT JOIN `service_offers` o
           ON o.`id` = r.`selected_offer_id`
          AND o.`service_request_id` = r.`id`
         WHERE r.`selected_offer_id` IS NOT NULL AND o.`id` IS NULL'
    )->fetchColumn();

    if ($invalidSelectedOffer > 0) {
        throw new RuntimeException(
            "تعداد {$invalidSelectedOffer} درخواست دارای selected_offer_id نامعتبر است؛ FK ترکیبی اضافه نشد."
        );
    }

    if (!$foreignKeyExists('service_requests', 'fk_service_requests_selected_offer')) {
        $pdo->exec(
            'ALTER TABLE `service_requests`
             ADD CONSTRAINT `fk_service_requests_selected_offer`
             FOREIGN KEY (`id`, `selected_offer_id`)
             REFERENCES `service_offers` (`service_request_id`, `id`)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
    }
};
