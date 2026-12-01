<?php
/**
 * مرحله ششم: تعاملات کاربران و پروفایل متخصصان.
 *
 * این Migration فقط جداول جدید می‌سازد و داده‌های موجود را حذف یا بازنویسی نمی‌کند.
 * کنترل نقش specialist، وضعیت حساب، عمومی‌بودن پروفایل و مجازبودن محدوده‌ها
 * باید در لایه سرویس/مدل برنامه نیز انجام شود؛ FK به‌تنهایی نقش کاربر را تضمین نمی‌کند.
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

    foreach (['users', 'businesses', 'categories', 'locations'] as $table) {
        if (!$tableExists($table)) {
            throw new RuntimeException("جدول {$table} وجود ندارد؛ Migration تعاملات متوقف شد.");
        }
    }

    // علاقه‌مندی‌ها: المفتاح المركب يمنع تكرار نفس النشاط للمستخدم.
    if (!$tableExists('business_favorites')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE `business_favorites` (
    `user_id` BIGINT UNSIGNED NOT NULL,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `business_id`),
    KEY `idx_business_favorites_business_created` (`business_id`, `created_at`),
    CONSTRAINT `fk_business_favorites_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_business_favorites_business`
        FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
    }

    // پروفایل تخصصی؛ هر حساب حداکثر یک پروفایل متخصص دارد.
    if (!$tableExists('specialist_profiles')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE `specialist_profiles` (
    `user_id` BIGINT UNSIGNED NOT NULL,
    `headline` VARCHAR(180) NULL,
    `bio` TEXT NULL,
    `experience_years` TINYINT UNSIGNED NULL,
    `base_location_id` INT UNSIGNED NULL,
    `service_radius_km` SMALLINT UNSIGNED NULL,
    `is_public` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`user_id`),
    KEY `idx_specialist_profiles_public_location` (`is_public`, `base_location_id`),
    CONSTRAINT `fk_specialist_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_specialist_profiles_base_location`
        FOREIGN KEY (`base_location_id`) REFERENCES `locations` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
    }

    // تخصص‌های متخصص؛ ارتباط چندبه‌چند بین پروفایل متخصص و دسته‌بندی‌ها.
    if (!$tableExists('specialist_categories')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE `specialist_categories` (
    `specialist_user_id` BIGINT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`specialist_user_id`, `category_id`),
    KEY `idx_specialist_categories_category` (`category_id`, `specialist_user_id`),
    CONSTRAINT `fk_specialist_categories_profile`
        FOREIGN KEY (`specialist_user_id`) REFERENCES `specialist_profiles` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_specialist_categories_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
    }

    // محدوده‌های جغرافیایی فعالیت متخصص؛ قابل انتخاب در سطوح مختلف درخت locations.
    if (!$tableExists('specialist_service_areas')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE `specialist_service_areas` (
    `specialist_user_id` BIGINT UNSIGNED NOT NULL,
    `location_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`specialist_user_id`, `location_id`),
    KEY `idx_specialist_service_areas_location` (`location_id`, `specialist_user_id`),
    CONSTRAINT `fk_specialist_service_areas_profile`
        FOREIGN KEY (`specialist_user_id`) REFERENCES `specialist_profiles` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_specialist_service_areas_location`
        FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );
    }
};
