<?php
/**
 * MahaliJu - Migration 016
 * محتوای مدیریتی بخش معرفی صفحه فهرست کسب‌وکارها.
 * این محتوا مستقل از دسته‌بندی‌ها و اطلاعات کسب‌وکارهاست.
 */

return static function (PDO $pdo): void {

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `business_page_contents` (
    `id` TINYINT UNSIGNED NOT NULL,
    `subtitle` VARCHAR(180) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `icon` VARCHAR(100) NOT NULL DEFAULT 'bi bi-shop',
    `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
SQL
    );

    // محتوای اولیه فقط در اولین اجرا درج می‌شود و تغییرات بعدی ادمین بازنویسی نمی‌شود.
    $stmt = $pdo->prepare(<<<'SQL'
INSERT IGNORE INTO `business_page_contents`
    (`id`, `subtitle`, `title`, `description`, `icon`, `is_active`)
VALUES
    (:id, :subtitle, :title, :description, :icon, :is_active)
SQL
    );

    $stmt->execute([
        ':id' => 1,
        ':subtitle' => 'راهنمای کسب‌وکارهای محلی',
        ':title' => 'کسب‌وکارهای محلی را در محلی‌جو پیدا کنید',
        ':description' => 'در محلی‌جو می‌توانید کسب‌وکارها و خدمات مختلف محلی را پیدا کنید، اطلاعات و راه‌های ارتباطی آن‌ها را بررسی کنید و متناسب با نیاز خود انتخاب بهتری داشته باشید.',
        ':icon' => 'bi bi-shop',
        ':is_active' => 1,
    ]);
};
