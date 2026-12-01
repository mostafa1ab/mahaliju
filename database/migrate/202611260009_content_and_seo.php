
<?php

/**
 * MahaliJu - Migration 009
 *
 * مدیریت محتوا و زیرساخت سئو
 *
 * جداول:
 * 1. content_pages
 * 2. faqs
 * 3. url_redirects
 *
 * جدول homepage_banners از قبل وجود دارد و
 * ساختار فعلی آن برای مدیریت بنرها کافی است.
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

    /*
    |--------------------------------------------------------------------------
    | بررسی جداول وابسته
    |--------------------------------------------------------------------------
    */

    foreach (['users', 'categories', 'homepage_banners'] as $table) {

        if (!$tableExists($table)) {

            throw new RuntimeException(
                "جدول {$table} وجود ندارد."
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | 1. Content Pages
    |--------------------------------------------------------------------------
    |
    | صفحات محتوایی و سئویی سایت
    |
    | مثال:
    | - درباره ما
    | - تماس با ما
    | - قوانین و مقررات
    | - راهنمای استفاده
    | - صفحات محتوایی اختصاصی
    |
    */

    if (!$tableExists('content_pages')) {

        $pdo->exec(<<<'SQL'
CREATE TABLE `content_pages` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `title` VARCHAR(200) NOT NULL,

    `slug` VARCHAR(180) NOT NULL,

    `content` LONGTEXT NULL,

    `seo_title` VARCHAR(70) NULL,

    `seo_description` VARCHAR(170) NULL,

    `canonical_url` VARCHAR(2048) NULL,

    `robots_index` TINYINT UNSIGNED NOT NULL DEFAULT 1,

    `robots_follow` TINYINT UNSIGNED NOT NULL DEFAULT 1,

    `status` VARCHAR(20) NOT NULL DEFAULT 'draft',

    `published_at` DATETIME NULL,

    `created_by` BIGINT UNSIGNED NULL,

    `updated_by` BIGINT UNSIGNED NULL,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    `updated_at` DATETIME NULL,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uq_content_pages_slug` (`slug`),

    KEY `idx_content_pages_status_published`
        (`status`, `published_at`),

    KEY `idx_content_pages_created_by`
        (`created_by`),

    KEY `idx_content_pages_updated_by`
        (`updated_by`),

    CONSTRAINT `fk_content_pages_created_by`
        FOREIGN KEY (`created_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT `fk_content_pages_updated_by`
        FOREIGN KEY (`updated_by`)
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
    | 2. FAQs
    |--------------------------------------------------------------------------
    |
    | پرسش‌های متداول
    |
    | امکان اتصال پرسش به دسته‌بندی وجود دارد.
    | category_id اختیاری است.
    |
    */

    if (!$tableExists('faqs')) {

        $pdo->exec(<<<'SQL'
CREATE TABLE `faqs` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `category_id` INT UNSIGNED NULL,

    `question` VARCHAR(500) NOT NULL,

    `answer` LONGTEXT NOT NULL,

    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,

    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    `updated_at` DATETIME NULL,

    PRIMARY KEY (`id`),

    KEY `idx_faqs_status_sort`
        (`status`, `sort_order`),

    KEY `idx_faqs_category_status_sort`
        (`category_id`, `status`, `sort_order`),

    CONSTRAINT `fk_faqs_category`
        FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`)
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
    | 3. URL Redirects
    |--------------------------------------------------------------------------
    |
    | مدیریت تغییر مسیر آدرس‌های قدیمی
    |
    | مثال:
    |
    | /business/old-slug
    |          |
    |          v
    | /business/new-slug
    |
    | کدهای متداول:
    | 301 = انتقال دائمی
    | 302 = انتقال موقت
    |
    */

    if (!$tableExists('url_redirects')) {

        $pdo->exec(<<<'SQL'
CREATE TABLE `url_redirects` (

    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    `old_path` VARCHAR(700) NOT NULL,

    `new_path` VARCHAR(700) NOT NULL,

    `status_code` SMALLINT UNSIGNED NOT NULL DEFAULT 301,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),

    UNIQUE KEY `uq_url_redirects_old_path`
        (`old_path`),

    KEY `idx_url_redirects_status_code`
        (`status_code`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
SQL
        );

    }

};
