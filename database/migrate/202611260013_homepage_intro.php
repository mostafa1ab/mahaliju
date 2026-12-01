<?php

/**
 * MahaliJu - Migration 013
 * محتوای متنی بخش معرفی صفحه اصلی
 */

return static function (PDO $pdo): void {

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `homepage_intro` (
    `id` TINYINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
SQL
    );

    // درج محتوای فعلی فقط در اولین اجرا؛ محتوای ویرایش‌شده بازنویسی نمی‌شود.
    $stmt = $pdo->prepare(<<<'SQL'
INSERT IGNORE INTO `homepage_intro`
    (`id`, `title`, `description`)
VALUES
    (:id, :title, :description)
SQL
    );

    $stmt->execute([
        ':id' => 1,
        ':title' => 'محلی‌جو؛ راهنمای پیدا کردن کسب‌وکارها و خدمات محلی',
        ':description' => 'محلی‌جو بستری برای معرفی و پیدا کردن کسب‌وکارهای محلی است. از رستوران و کافه گرفته تا فروشگاه‌ها، مراکز خدماتی و متخصصان مختلف؛ اطلاعات کسب‌وکارهای مورد نظرت را پیدا کن، خدمات آن‌ها را بررسی کن و راه‌های ارتباطی‌شان را ببین.',
    ]);
};
