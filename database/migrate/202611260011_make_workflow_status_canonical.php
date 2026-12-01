<?php
/**
 * مرحله یازدهم: تعیین workflow_status به‌عنوان مرجع اصلی وضعیت درخواست خدمات.
 *
 * ستون عددی status قدیمی بدون تغییر مقدار به legacy_status تغییر نام می‌دهد.
 * هیچ نگاشتی برای مقادیر عددی قدیمی حدس زده نمی‌شود؛ بنابراین workflow_status
 * برای رکوردهای قدیمی می‌تواند NULL باقی بماند تا پس از ممیزی داده‌ها تعیین تکلیف شود.
 */

return static function (PDO $pdo): void {
    $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($schema === '') {
        throw new RuntimeException('نام دیتابیس فعال قابل تشخیص نیست.');
    }

    $columnExists = static function (string $table, string $column) use ($pdo, $schema): bool {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :schema
               AND TABLE_NAME = :table
               AND COLUMN_NAME = :column
             LIMIT 1'
        );
        $stmt->execute([
            ':schema' => $schema,
            ':table' => $table,
            ':column' => $column,
        ]);
        return (bool) $stmt->fetchColumn();
    };

    $tableStmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table LIMIT 1'
    );
    $tableStmt->execute([':schema' => $schema, ':table' => 'service_requests']);
    if (!$tableStmt->fetchColumn()) {
        throw new RuntimeException('جدول service_requests وجود ندارد؛ Migration وضعیت درخواست‌ها متوقف شد.');
    }

    $hasOldStatus = $columnExists('service_requests', 'status');
    $hasLegacyStatus = $columnExists('service_requests', 'legacy_status');
    $hasWorkflowStatus = $columnExists('service_requests', 'workflow_status');

    if (!$hasWorkflowStatus) {
        throw new RuntimeException(
            'ستون workflow_status پیدا نشد؛ ابتدا Migration شماره ۰۰۵ را اجرا کنید.'
        );
    }

    if ($hasOldStatus && $hasLegacyStatus) {
        throw new RuntimeException(
            'هر دو ستون status و legacy_status وجود دارند؛ وضعیت ساختار باید دستی بررسی شود.'
        );
    }

    if ($hasOldStatus) {
        // نوع، مقدار پیش‌فرض، داده‌ها و مقادیر عددی ستون قدیمی حفظ می‌شوند.
        $pdo->exec(
            'ALTER TABLE `service_requests`
             CHANGE COLUMN `status` `legacy_status`
             TINYINT UNSIGNED NOT NULL DEFAULT 0
             COMMENT \'وضعیت عددی قدیمی؛ فقط برای سازگاری و ممیزی داده‌های قبلی، مرجع گردش کار نیست\''
        );
    }

    // ستون جدید مرجع گردش کار است. NULL برای رکوردهای قدیمیِ هنوز ممیزی‌نشده حفظ می‌شود.
    $pdo->exec(
        'ALTER TABLE `service_requests`
         MODIFY COLUMN `workflow_status` VARCHAR(24) NULL
         COMMENT \'مرجع اصلی وضعیت گردش کار درخواست؛ مقادیر مجاز باید در بک‌اند اعتبارسنجی شوند\''
    );

    // ایندکس قدیمیِ مبتنی بر status پس از تغییر نام همچنان روی legacy_status باقی می‌ماند.
    // این ایندکس جداگانه برای فیلتر و مرتب‌سازی وضعیت اصلی گردش کار نگهداری می‌شود.
    $indexStmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = :schema
           AND TABLE_NAME = :table
           AND INDEX_NAME = :index
         LIMIT 1'
    );
    $indexStmt->execute([
        ':schema' => $schema,
        ':table' => 'service_requests',
        ':index' => 'idx_service_requests_workflow_created',
    ]);

    if (!$indexStmt->fetchColumn()) {
        $pdo->exec(
            'CREATE INDEX `idx_service_requests_workflow_created`
             ON `service_requests` (`workflow_status`, `created_at`)'
        );
    }
};
