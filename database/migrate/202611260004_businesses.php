<?php
/**
 * تکمیل ساختار کسب‌وکارها.
 * این مرحله فقط تغییرات افزایشی و غیرمخرب انجام می‌دهد.
 * انتقال مالکیت و نگاشت وضعیت انتشار عمداً تا بررسی داده‌های واقعی انجام نمی‌شود.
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

    foreach (['businesses', 'business_images', 'business_promotions', 'users'] as $table) {
        if (!$tableExists($table)) {
            throw new RuntimeException("جدول {$table} وجود ندارد؛ Migration کسب‌وکارها متوقف شد.");
        }
    }

    // ستون‌های جدید کسب‌وکار؛ نام و ساختار فیلدهای قدیمی دست‌نخورده می‌مانند.
    $businessColumns = [
        'owner_user_id' => 'ALTER TABLE `businesses` ADD COLUMN `owner_user_id` BIGINT UNSIGNED NULL AFTER `id`',
        'purge_after' => 'ALTER TABLE `businesses` ADD COLUMN `purge_after` DATETIME NULL AFTER `deleted_at`',
        'reviewed_by' => 'ALTER TABLE `businesses` ADD COLUMN `reviewed_by` BIGINT UNSIGNED NULL AFTER `published_at`',
        'reviewed_at' => 'ALTER TABLE `businesses` ADD COLUMN `reviewed_at` DATETIME NULL AFTER `reviewed_by`',
        'rejection_reason' => 'ALTER TABLE `businesses` ADD COLUMN `rejection_reason` VARCHAR(500) NULL AFTER `reviewed_at`',
        'seo_title' => 'ALTER TABLE `businesses` ADD COLUMN `seo_title` VARCHAR(70) NULL AFTER `description`',
        'seo_description' => 'ALTER TABLE `businesses` ADD COLUMN `seo_description` VARCHAR(170) NULL AFTER `seo_title`',
        'rating_average' => 'ALTER TABLE `businesses` ADD COLUMN `rating_average` DECIMAL(3,2) UNSIGNED NOT NULL DEFAULT 0.00 AFTER `seo_description`',
        'rating_count' => 'ALTER TABLE `businesses` ADD COLUMN `rating_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `rating_average`',
    ];

    foreach ($businessColumns as $column => $sql) {
        if (!$columnExists('businesses', $column)) {
            $pdo->exec($sql);
        }
    }

    if (!$indexExists('businesses', 'idx_businesses_owner_deleted')) {
        $pdo->exec('CREATE INDEX `idx_businesses_owner_deleted` ON `businesses` (`owner_user_id`, `deleted_at`)');
    }
    if (!$indexExists('businesses', 'idx_businesses_purge_after')) {
        $pdo->exec('CREATE INDEX `idx_businesses_purge_after` ON `businesses` (`purge_after`)');
    }
    if (!$indexExists('businesses', 'idx_businesses_reviewed_by')) {
        $pdo->exec('CREATE INDEX `idx_businesses_reviewed_by` ON `businesses` (`reviewed_by`)');
    }

    // FK مالک در این مرحله nullable است؛ مقداردهی آن پس از ممیزی business_users انجام می‌شود.
    if (!$foreignKeyExists('businesses', 'fk_businesses_owner_user')) {
        $pdo->exec(
            'ALTER TABLE `businesses` ADD CONSTRAINT `fk_businesses_owner_user`
             FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
    }
    if (!$foreignKeyExists('businesses', 'fk_businesses_reviewed_by')) {
        $pdo->exec(
            'ALTER TABLE `businesses` ADD CONSTRAINT `fk_businesses_reviewed_by`
             FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    // تصاویر: مسیر فایل می‌تواند طولانی‌تر شود؛ مسیرهای فعلی حفظ می‌شوند.
    $imagePathLength = $pdo->query(
        "SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'business_images' AND COLUMN_NAME = 'image_path'"
    )->fetchColumn();
    if ($imagePathLength === false) {
        throw new RuntimeException('ستون business_images.image_path پیدا نشد.');
    }
    if ((int) $imagePathLength < 500) {
        $pdo->exec('ALTER TABLE `business_images` MODIFY `image_path` VARCHAR(500) NOT NULL');
    }

    // ساعات کاری؛ هر روز حداکثر دو بازه زمانی.
    if (!$tableExists('business_working_hours')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE `business_working_hours` (
    `business_id` BIGINT UNSIGNED NOT NULL,
    `day_of_week` TINYINT UNSIGNED NOT NULL,
    `is_closed` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    `first_open` TIME NULL,
    `first_close` TIME NULL,
    `second_open` TIME NULL,
    `second_close` TIME NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`business_id`, `day_of_week`),
    CONSTRAINT `fk_business_hours_business`
        FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
    }

    // نظرات کاربران؛ هر کاربر برای هر کسب‌وکار یک نظر فعال/قابل‌ویرایش دارد.
    if (!$tableExists('business_reviews')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE `business_reviews` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `comment` TEXT NULL,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `owner_reply` TEXT NULL,
    `owner_replied_at` DATETIME NULL,
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_business_reviews_business_user` (`business_id`, `user_id`),
    KEY `idx_business_reviews_business_status_created` (`business_id`, `status`, `created_at`),
    KEY `idx_business_reviews_user_created` (`user_id`, `created_at`),
    KEY `idx_business_reviews_reviewed_by` (`reviewed_by`),
    CONSTRAINT `fk_business_reviews_business`
        FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_business_reviews_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_business_reviews_reviewer`
        FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
    }

    // بهبود ایندکس تبلیغات بدون تغییر معنا یا اجباری‌بودن ends_at فعلی.
    if (!$indexExists('business_promotions', 'idx_business_promotions_active_window')) {
        $pdo->exec(
            'CREATE INDEX `idx_business_promotions_active_window`
             ON `business_promotions` (`status`, `starts_at`, `ends_at`, `business_id`)'
        );
    }

    // عمداً business_users حذف یا به owner_user_id تبدیل نمی‌شود.
    // وضعیت‌های status و verification_status نیز تا ممیزی داده واقعی تغییر نمی‌کنند.
};
