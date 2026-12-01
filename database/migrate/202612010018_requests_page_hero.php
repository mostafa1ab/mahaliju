<?php

/**
 * MahaliJu - Migration 018
 * محتوای قابل مدیریت عنوان و توضیحات Hero صفحه درخواست‌های خدمات
 */

return static function (PDO $pdo): void {
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `requests_page_hero` (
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

    // محتوای فعلی فقط در اولین اجرا درج می‌شود و تغییرات بعدی مدیر بازنویسی نمی‌شود.
    $stmt = $pdo->prepare(<<<'SQL'
INSERT IGNORE INTO `requests_page_hero`
    (`id`, `title`, `description`)
VALUES
    (:id, :title, :description)
SQL
    );

    $stmt->execute([
        ':id' => 1,
        ':title' => 'درخواست‌های خدمات را پیدا کن',
        ':description' => 'افراد نیازهایشان را ثبت می‌کنند؛ تو هم درخواست‌های مرتبط با تخصصت را پیدا کن و پیشنهاد قیمتت را بفرست.',
    ]);
};
