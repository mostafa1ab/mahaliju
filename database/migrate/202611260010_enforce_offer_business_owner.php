<?php
/**
 * تضمین می‌کند کسب‌وکاری که در پیشنهاد متخصص انتخاب می‌شود، متعلق به همان متخصص باشد.
 * این Migration افزایشی است و Migrationهای قبلی را تغییر نمی‌دهد.
 *
 * اگر پیشنهادهای قدیمی به کسب‌وکارهایی با مالک نامشخص یا مالک متفاوت متصل باشند،
 * قبل از افزودن FK متوقف می‌شود تا ابتدا داده‌ها به‌صورت دستی ممیزی و اصلاح شوند.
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

    foreach (['businesses', 'service_offers'] as $table) {
        if (!$tableExists($table)) {
            throw new RuntimeException("جدول {$table} وجود ندارد؛ اعمال محدودیت مالکیت پیشنهاد متوقف شد.");
        }
    }

    // ستون‌های موردنیاز باید دقیقاً در Migrationهای قبلی ایجاد شده باشند.
    $requiredColumns = [
        'businesses' => ['id', 'owner_user_id'],
        'service_offers' => ['business_id', 'specialist_user_id'],
    ];

    foreach ($requiredColumns as $table => $columns) {
        foreach ($columns as $column) {
            $stmt = $pdo->prepare(
                'SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table
                   AND COLUMN_NAME = :column LIMIT 1'
            );
            $stmt->execute([
                ':schema' => $schema,
                ':table' => $table,
                ':column' => $column,
            ]);
            if (!$stmt->fetchColumn()) {
                throw new RuntimeException("ستون {$table}.{$column} پیدا نشد؛ Migration مالکیت پیشنهاد اجرا نشد.");
            }
        }
    }

    // کلید یکتا برای ستون‌های مرجع FK ترکیبی.
    if (!$indexExists('businesses', 'uq_businesses_id_owner')) {
        $pdo->exec(
            'ALTER TABLE `businesses`
             ADD UNIQUE KEY `uq_businesses_id_owner` (`id`, `owner_user_id`)'
        );
    }

    // ایندکس سمت فرزند برای بررسی و join سریع‌تر.
    if (!$indexExists('service_offers', 'idx_service_offers_business_specialist')) {
        $pdo->exec(
            'CREATE INDEX `idx_service_offers_business_specialist`
             ON `service_offers` (`business_id`, `specialist_user_id`)'
        );
    }

    // پیشنهاد متصل به کسب‌وکار باید مالک مشخص و مطابق با specialist_user_id داشته باشد.
    $invalidOffers = (int) $pdo->query(
        'SELECT COUNT(*)
         FROM `service_offers` o
         LEFT JOIN `businesses` b ON b.`id` = o.`business_id`
         WHERE o.`business_id` IS NOT NULL
           AND (
                b.`id` IS NULL
                OR b.`owner_user_id` IS NULL
                OR b.`owner_user_id` <> o.`specialist_user_id`
           )'
    )->fetchColumn();

    if ($invalidOffers > 0) {
        throw new RuntimeException(
            "{$invalidOffers} پیشنهاد به کسب‌وکاری با مالک نامشخص یا مالک متفاوت متصل است. " .
            'ابتدا مالکیت کسب‌وکارها را از business_users ممیزی و owner_user_id را اصلاح کنید؛ ' .
            'هیچ داده‌ای توسط این Migration تغییر یا حذف نشده است.'
        );
    }

    if (!$foreignKeyExists('service_offers', 'fk_service_offers_business_owner')) {
        $pdo->exec(
            'ALTER TABLE `service_offers`
             ADD CONSTRAINT `fk_service_offers_business_owner`
             FOREIGN KEY (`business_id`, `specialist_user_id`)
             REFERENCES `businesses` (`id`, `owner_user_id`)
             ON DELETE RESTRICT ON UPDATE RESTRICT'
        );
    }
};
