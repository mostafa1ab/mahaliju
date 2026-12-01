<?php
/**
 * MahaliJu - Migration 015
 * اجازه ثبت چند نظر توسط یک کاربر برای یک کسب‌وکار.
 *
 * محدودیت یکتای (business_id, user_id) حذف می‌شود و ایندکس معمولی
 * با همان ستون‌ها برای حفظ کارایی جستجوها ایجاد می‌شود.
 */

return static function (PDO $pdo): void {
    $tableCheck = $pdo->prepare(<<<'SQL'
SELECT COUNT(*)
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'business_reviews'
SQL);
    $tableCheck->execute();

    if ((int) $tableCheck->fetchColumn() !== 1) {
        throw new RuntimeException('جدول business_reviews برای اجرای Migration 015 وجود ندارد.');
    }

    $indexCheck = $pdo->prepare(<<<'SQL'
SELECT INDEX_NAME, NON_UNIQUE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'business_reviews'
  AND INDEX_NAME IN (
      'uq_business_reviews_business_user',
      'idx_business_reviews_business_user'
  )
GROUP BY INDEX_NAME, NON_UNIQUE
SQL);
    $indexCheck->execute();

    $indexes = [];
    foreach ($indexCheck->fetchAll(PDO::FETCH_ASSOC) as $index) {
        $indexes[$index['INDEX_NAME']] = (int) $index['NON_UNIQUE'];
    }

    $hasUniqueIndex = isset($indexes['uq_business_reviews_business_user'])
        && $indexes['uq_business_reviews_business_user'] === 0;
    $hasRegularIndex = isset($indexes['idx_business_reviews_business_user'])
        && $indexes['idx_business_reviews_business_user'] === 1;

    if ($hasUniqueIndex && $hasRegularIndex) {
        $pdo->exec('ALTER TABLE `business_reviews` DROP INDEX `uq_business_reviews_business_user`');
        return;
    }

    if ($hasUniqueIndex) {
        $pdo->exec(<<<'SQL'
ALTER TABLE `business_reviews`
    DROP INDEX `uq_business_reviews_business_user`,
    ADD INDEX `idx_business_reviews_business_user` (`business_id`, `user_id`)
SQL);
        return;
    }

    if (!$hasRegularIndex) {
        $pdo->exec(
            'CREATE INDEX `idx_business_reviews_business_user` '
            . 'ON `business_reviews` (`business_id`, `user_id`)'
        );
    }
};
