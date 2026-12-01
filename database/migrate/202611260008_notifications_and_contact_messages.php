
<?php

/**
 * MahaliJu - Migration 008
 *
 * ایجاد جداول:
 * 1. notifications
 * 2. contact_messages
 *
 * سیستم اعلان‌های داخلی و پیام‌های تماس با مدیریت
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

    if (!$tableExists('users')) {
        throw new RuntimeException(
            'جدول users وجود ندارد.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Notifications
    |--------------------------------------------------------------------------
    |
    | اعلان‌های داخلی کاربران
    |
    | مثال:
    | - تأیید کسب‌وکار
    | - رد کسب‌وکار
    | - ثبت پیشنهاد جدید برای درخواست خدمات
    | - انتخاب‌شدن پیشنهاد متخصص
    | - پاسخ به نظر
    | - تغییر وضعیت درخواست خدمات
    |
    */

    if (!$tableExists('notifications')) {

        $pdo->exec(<<<'SQL'
CREATE TABLE `notifications` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `user_id` BIGINT UNSIGNED NOT NULL,

    `type` VARCHAR(50) NOT NULL,

    `title` VARCHAR(180) NOT NULL,

    `message` VARCHAR(1000) NULL,

    `entity_type` VARCHAR(40) NULL,

    `entity_id` BIGINT UNSIGNED NULL,

    `is_read` TINYINT UNSIGNED NOT NULL DEFAULT 0,

    `read_at` DATETIME NULL,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    KEY `idx_notifications_user_read_created`
        (`user_id`, `is_read`, `created_at`),

    KEY `idx_notifications_user_created`
        (`user_id`, `created_at`),

    KEY `idx_notifications_entity`
        (`entity_type`, `entity_id`),

    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
SQL
        );

    }

    /*
    |--------------------------------------------------------------------------
    | 2. Contact Messages
    |--------------------------------------------------------------------------
    |
    | پیام‌های ارسالی کاربران و بازدیدکنندگان به مدیریت سایت
    |
    | کاربران واردشده می‌توانند user_id داشته باشند.
    | بازدیدکنندگان مهمان می‌توانند بدون حساب پیام ارسال کنند.
    |
    */

    if (!$tableExists('contact_messages')) {

        $pdo->exec(<<<'SQL'
CREATE TABLE `contact_messages` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `user_id` BIGINT UNSIGNED NULL,

    `name` VARCHAR(150) NOT NULL,

    `email` VARCHAR(190) NULL,

    `phone` VARCHAR(16) NULL,

    `subject` VARCHAR(200) NOT NULL,

    `message` TEXT NOT NULL,

    `status` VARCHAR(20) NOT NULL DEFAULT 'unread',

    `handled_by` BIGINT UNSIGNED NULL,

    `handled_at` DATETIME NULL,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    `updated_at` DATETIME NULL,

    PRIMARY KEY (`id`),

    KEY `idx_contact_messages_status_created`
        (`status`, `created_at`),

    KEY `idx_contact_messages_user_created`
        (`user_id`, `created_at`),

    KEY `idx_contact_messages_handler_created`
        (`handled_by`, `created_at`),

    CONSTRAINT `fk_contact_messages_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT `fk_contact_messages_handler`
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

};
