<?php
/**
 * نهایی‌سازی مدل مالکیت کسب‌وکارها.
 * هر کسب‌وکار دقیقاً یک مالک دارد که مستقیماً در businesses.owner_user_id نگهداری می‌شود.
 * جدول واسط business_users فقط در صورت خالی‌بودن حذف می‌شود؛ هیچ داده‌ای حدس زده یا دور ریخته نمی‌شود.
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
        $stmt->execute([
            ':schema' => $schema,
            ':table' => $table,
            ':column' => $column,
        ]);
        return (bool) $stmt->fetchColumn();
    };

    $foreignKeyExists = static function (string $table, string $constraint) use ($pdo, $schema): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = :schema AND TABLE_NAME = :table
               AND CONSTRAINT_NAME = :constraint AND CONSTRAINT_TYPE = \'FOREIGN KEY\'
             LIMIT 1'
        );
        $stmt->execute([
            ':schema' => $schema,
            ':table' => $table,
            ':constraint' => $constraint,
        ]);
        return (bool) $stmt->fetchColumn();
    };

    foreach (['businesses', 'users'] as $table) {
        if (!$tableExists($table)) {
            throw new RuntimeException("جدول {$table} وجود ندارد؛ نهایی‌سازی مالکیت متوقف شد.");
        }
    }

    if (!$columnExists('businesses', 'owner_user_id')) {
        throw new RuntimeException(
            'ستون businesses.owner_user_id وجود ندارد؛ ابتدا Migration تکمیل ساختار کسب‌وکارها را بررسی کنید.'
        );
    }

    // اگر داده‌ای در جدول واسط وجود داشته باشد، نقش آن داده‌ها قابل حدس نیست.
    // در این حالت Migration باید متوقف شود و جدول دست‌نخورده بماند.
    if ($tableExists('business_users')) {
        $legacyRows = (int) $pdo->query('SELECT COUNT(*) FROM `business_users`')->fetchColumn();
        if ($legacyRows > 0) {
            throw new RuntimeException(
                "جدول business_users دارای {$legacyRows} رکورد است؛ به‌دلیل نامشخص‌بودن معنای role، حذف آن ایمن نیست."
            );
        }
    }

    // هیچ کسب‌وکاری نباید بدون مالک باقی بماند.
    $businessesWithoutOwner = (int) $pdo->query(
        'SELECT COUNT(*) FROM `businesses` WHERE `owner_user_id` IS NULL'
    )->fetchColumn();

    if ($businessesWithoutOwner > 0) {
        throw new RuntimeException(
            "تعداد {$businessesWithoutOwner} کسب‌وکار فاقد owner_user_id است؛ ابتدا مالکیت آن‌ها باید به‌صورت معتبر تعیین شود."
        );
    }

    // ستون مالک باید به users.id متصل باشد.
    if (!$foreignKeyExists('businesses', 'fk_businesses_owner_user')) {
        $pdo->exec(
            'ALTER TABLE `businesses` ADD CONSTRAINT `fk_businesses_owner_user`
             FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
    }

    // مالکیت برای تمام کسب‌وکارها اجباری است؛ نوع و unsigned با users.id تطابق دارد.
    $pdo->exec(
        'ALTER TABLE `businesses`
         MODIFY COLUMN `owner_user_id` BIGINT UNSIGNED NOT NULL'
    );

    // فقط پس از اطمینان از خالی‌بودن جدول واسط، آن را حذف می‌کنیم.
    if ($tableExists('business_users')) {
        $pdo->exec('DROP TABLE `business_users`');
    }
};
