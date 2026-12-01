<?php
/**
 * تکمیل ساختار دسته‌بندی‌ها و موقعیت‌های جغرافیایی.
 * این Migration داده‌های موجود را حذف نمی‌کند و پیش از افزودن قید یکتا،
 * مسیرهای تکراری یا ساختار معیوب را شناسایی کرده و اجرای خود را متوقف می‌کند.
 */

return static function (PDO $pdo): void {
    $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($schema === '') {
        throw new RuntimeException('نام دیتابیس فعال قابل تشخیص نیست.');
    }

    $columnExists = static function (string $table, string $column) use ($pdo, $schema): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND COLUMN_NAME = :column
             LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table, ':column' => $column]);
        return (bool) $stmt->fetchColumn();
    };

    $indexExists = static function (string $table, string $index) use ($pdo, $schema): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table AND INDEX_NAME = :index
             LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table, ':index' => $index]);
        return (bool) $stmt->fetchColumn();
    };

    foreach (['categories', 'locations'] as $table) {
        $exists = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table LIMIT 1'
        );
        $exists->execute([':schema' => $schema, ':table' => $table]);
        if (!$exists->fetchColumn()) {
            throw new RuntimeException("جدول {$table} وجود ندارد؛ ابتدا Migration اولیه باید اجرا شود.");
        }
    }

    // SEO اختصاصی صفحات دسته‌بندی؛ مقادیر خالی مجازند تا محتوای قبلی تغییر نکند.
    if (!$columnExists('categories', 'seo_title')) {
        $pdo->exec('ALTER TABLE `categories` ADD COLUMN `seo_title` VARCHAR(70) NULL AFTER `description`');
    }
    if (!$columnExists('categories', 'seo_description')) {
        $pdo->exec('ALTER TABLE `categories` ADD COLUMN `seo_description` VARCHAR(170) NULL AFTER `seo_title`');
    }
    if (!$indexExists('categories', 'idx_categories_parent_status_sort')) {
        $pdo->exec('CREATE INDEX `idx_categories_parent_status_sort` ON `categories` (`parent_id`, `status`, `sort_order`)');
    }

    // مسیر کامل برای حل قطعی یکتایی موقعیت‌ها، به‌خصوص رکوردهای ریشه با parent_id=NULL.
    if (!$columnExists('locations', 'full_path')) {
        $pdo->exec('ALTER TABLE `locations` ADD COLUMN `full_path` VARCHAR(700) NULL AFTER `slug`');
    }
    if (!$columnExists('locations', 'created_at')) {
        $pdo->exec('ALTER TABLE `locations` ADD COLUMN `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
    }
    if (!$columnExists('locations', 'updated_at')) {
        $pdo->exec('ALTER TABLE `locations` ADD COLUMN `updated_at` DATETIME NULL');
    }

    $rows = $pdo->query(
        'SELECT `id`, `parent_id`, `slug`, `full_path` FROM `locations` ORDER BY `id`'
    )->fetchAll(PDO::FETCH_ASSOC);

    $all = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $parentId = $row['parent_id'] === null ? null : (int) $row['parent_id'];
        $slug = trim((string) $row['slug'], '/');
        if ($slug === '' || strpos($slug, '/') !== false) {
            throw new RuntimeException("slug موقعیت جغرافیایی نامعتبر است؛ شناسه: {$id}");
        }
        $all[$id] = [
            'parent_id' => $parentId,
            'slug' => $slug,
            'full_path' => $row['full_path'] === null ? null : (string) $row['full_path'],
        ];
    }

    $paths = [];
    $visiting = [];
    $buildPath = static function (int $id) use (&$buildPath, &$paths, &$visiting, $all): string {
        if (isset($paths[$id])) {
            return $paths[$id];
        }
        if (!isset($all[$id])) {
            throw new RuntimeException("والد موقعیت جغرافیایی وجود ندارد؛ شناسه: {$id}");
        }
        if (isset($visiting[$id])) {
            throw new RuntimeException("چرخه در ساختار locations شناسایی شد؛ شناسه: {$id}");
        }

        $visiting[$id] = true;
        $parentId = $all[$id]['parent_id'];
        $path = $parentId === null
            ? $all[$id]['slug']
            : $buildPath($parentId) . '/' . $all[$id]['slug'];
        unset($visiting[$id]);

        if (strlen($path) > 700) {
            throw new RuntimeException("مسیر موقعیت جغرافیایی بیش از ۷۰۰ بایت است؛ شناسه: {$id}");
        }
        $paths[$id] = $path;
        return $path;
    };

    foreach (array_keys($all) as $id) {
        $buildPath((int) $id);
    }

    $seenPaths = [];
    foreach ($paths as $id => $path) {
        if (isset($seenPaths[$path])) {
            throw new RuntimeException(
                "مسیر جغرافیایی تکراری است ({$path})؛ شناسه‌های {$seenPaths[$path]} و {$id}. ابتدا داده‌ها را اصلاح کنید."
            );
        }
        $seenPaths[$path] = $id;
    }

    // مسیرهای از قبل ثبت‌شده را بازنویسی نمی‌کنیم؛ اگر با ساختار والد/slug ناسازگار باشند توقف می‌کنیم.
    foreach ($all as $id => $item) {
        $existingPath = $item['full_path'];
        if ($existingPath !== null && $existingPath !== '' && $existingPath !== $paths[$id]) {
            throw new RuntimeException(
                "full_path فعلی موقعیت {$id} با مسیر محاسبه‌شده مطابقت ندارد؛ اصلاح دستی لازم است."
            );
        }
    }

    $updatePath = $pdo->prepare(
        'UPDATE `locations` SET `full_path` = :path WHERE `id` = :id AND `full_path` IS NULL'
    );
    foreach ($paths as $id => $path) {
        $updatePath->execute([':path' => $path, ':id' => $id]);
    }

    if (!$indexExists('locations', 'uq_locations_full_path')) {
        $pdo->exec('ALTER TABLE `locations` ADD UNIQUE KEY `uq_locations_full_path` (`full_path`)');
    }
    if (!$indexExists('locations', 'idx_locations_parent_status_sort')) {
        $pdo->exec('CREATE INDEX `idx_locations_parent_status_sort` ON `locations` (`parent_id`, `status`, `sort_order`)');
    }
    if (!$indexExists('locations', 'idx_locations_type_status')) {
        $pdo->exec('CREATE INDEX `idx_locations_type_status` ON `locations` (`type`, `status`)');
    }
};
