
<?php

/**
 * MahaliJu - Migration 007
 *
 * ایجاد جداول:
 * 1. reports
 * 2. moderation_logs
 * 3. admin_activity_logs
 *
 * نکات:
 * - اطلاعات گزارش‌ها و سوابق مدیریتی با حذف حساب کاربران پاک نمی‌شوند.
 * - ارتباط با موجودیت‌های مختلف به‌صورت Polymorphic است.
 * - اطلاعات حساس مانند رمز عبور، OTP و توکن نشست نباید در لاگ ذخیره شوند.
 */

return static function (PDO $pdo): void {

    $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    if ($schema === '') {
        throw new RuntimeException(
            'نام دیتابیس فعال قابل تشخیص نیست.'
        );
    }

    /**
     * بررسی وجود جدول
     */
    $tableExists = static function (
        string $table
    ) use ($pdo, $schema): bool {

        $stmt = $pdo->prepare(
            'SELECT 1
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = :schema
             AND TABLE_NAME = :table
             LIMIT 1'
        );

        $stmt->execute([
            ':schema' => $schema,
            ':table' => $table,
        ]);

        return (bool) $stmt->fetchColumn();
    };

    /**
     * بررسی جداول وابسته
     */
    if (!$tableExists('users')) {
        throw new RuntimeException(
            'جدول users وجود ندارد.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Reports
    |--------------------------------------------------------------------------
    |
    | گزارش تخلفات ثبت‌شده توسط کاربران
    |
    | target_type:
    | business
    | service_request
    | service_offer
    | business_review
    | specialist
    |
    */

    if (!$tableExists('reports')) {

        $pdo->exec(<<<'SQL'
CREATE TABLE `reports` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `reporter_user_id` BIGINT UNSIGNED NULL,

    `target_type` VARCHAR(40) NOT NULL,

    `target_id` BIGINT UNSIGNED NOT NULL,

    `reason` VARCHAR(80) NOT NULL,

    `description` TEXT NULL,

    `status` VARCHAR(20) NOT NULL DEFAULT 'pending',

    `handled_by` BIGINT UNSIGNED NULL,

    `handled_at` DATETIME NULL,

    `admin_note` TEXT NULL,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    `updated_at` DATETIME NULL,

    PRIMARY KEY (`id`),

    KEY `idx_reports_status_created`
        (`status`, `created_at`),

    KEY `idx_reports_target`
        (`target_type`, `target_id`),

    KEY `idx_reports_reporter_created`
        (`reporter_user_id`, `created_at`),

    KEY `idx_reports_handled_by_created`
        (`handled_by`, `created_at`),

    CONSTRAINT `fk_reports_reporter`
        FOREIGN KEY (`reporter_user_id`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT `fk_reports_handler`
        FOREIGN KEY (`handled_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
SQL
        );

    }

    /*
    |--------------------------------------------------------------------------
    | 2. Moderation Logs
    |--------------------------------------------------------------------------
    |
    | ثبت تصمیم‌ها و اقدامات نظارتی مدیران
    |
    | مثال:
    | - تأیید کسب‌وکار
    | - رد کسب‌وکار
    | - تأیید درخواست خدمات
    | - رد نظر کاربر
    | - رسیدگی به گزارش تخلف
    |
    */

    if (!$tableExists('moderation_logs')) {

        $pdo->exec(<<<'SQL'
CREATE TABLE `moderation_logs` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `admin_user_id` BIGINT UNSIGNED NULL,

    `target_type` VARCHAR(40) NOT NULL,

    `target_id` BIGINT UNSIGNED NOT NULL,

    `action` VARCHAR(50) NOT NULL,

    `old_status` VARCHAR(30) NULL,

    `new_status` VARCHAR(30) NULL,

    `reason` VARCHAR(500) NULL,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    KEY `idx_moderation_target_created`
        (`target_type`, `target_id`, `created_at`),

    KEY `idx_moderation_admin_created`
        (`admin_user_id`, `created_at`),

    CONSTRAINT `fk_moderation_logs_admin`
        FOREIGN KEY (`admin_user_id`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
SQL
        );

    }

    /*
    |--------------------------------------------------------------------------
    | 3. Admin Activity Logs
    |--------------------------------------------------------------------------
    |
    | ثبت فعالیت‌های مهم مدیران در پنل مدیریت
    |
    | مثال:
    | - ایجاد دسته‌بندی
    | - ویرایش اطلاعات کسب‌وکار
    | - حذف یا بازیابی اطلاعات
    | - تغییر تنظیمات سایت
    | - مدیریت کاربران
    |
    */

    if (!$tableExists('admin_activity_logs')) {

        $pdo->exec(<<<'SQL'
CREATE TABLE `admin_activity_logs` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `admin_user_id` BIGINT UNSIGNED NULL,

    `action` VARCHAR(80) NOT NULL,

    `target_type` VARCHAR(40) NULL,

    `target_id` BIGINT UNSIGNED NULL,

    `description` VARCHAR(1000) NULL,

    `ip_address` VARCHAR(45) NULL,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    KEY `idx_admin_activity_admin_created`
        (`admin_user_id`, `created_at`),

    KEY `idx_admin_activity_action_created`
        (`action`, `created_at`),

    KEY `idx_admin_activity_target`
        (`target_type`, `target_id`),

    CONSTRAINT `fk_admin_activity_logs_admin`
        FOREIGN KEY (`admin_user_id`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
SQL
        );

    }

};
