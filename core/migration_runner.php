<?php
/**
 * اجرای متمرکز و قابل استفاده Migrationهای محلی‌جو از وب و CLI.
 */

class MigrationRunner
{
    /**
     * در هر درخواست، نام و Checksum تمام Migrationها با سوابق دیتابیس تطبیق داده می‌شود.
     * در صورت مشاهده اختلاف، اجرای کامل و کنترل‌شده به run واگذار می‌شود.
     */
    public static function runIfNeeded(PDO $pdo, bool $verbose = false): void
    {
        $directory = __DIR__ . '/../database/migrate';
        $files = glob($directory . '/*.php') ?: [];
        sort($files, SORT_STRING);

        if (!$files) {
            throw new RuntimeException('هیچ فایل Migration در پوشه database/migrate پیدا نشد.');
        }

        $tableCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schema_migrations'");
        $tableCheck->execute();
        if ((int) $tableCheck->fetchColumn() !== 1) {
            self::run($pdo, $verbose);
            return;
        }

        $rows = $pdo->query('SELECT migration, checksum FROM schema_migrations')->fetchAll(PDO::FETCH_ASSOC);
        $executed = [];
        foreach ($rows as $row) {
            $executed[$row['migration']] = $row['checksum'];
        }

        $filesByName = [];
        foreach ($files as $file) {
            $filesByName[basename($file)] = $file;
        }

        // وجود رکوردی که فایل متناظر آن حذف یا تغییرنام داده شده، نباید نادیده گرفته شود.
        foreach ($executed as $name => $_checksum) {
            if (!array_key_exists($name, $filesByName)) {
                throw new RuntimeException("Migration ثبت‌شده در دیتابیس در پروژه وجود ندارد: {$name}");
            }
        }

        $needsRun = count($executed) !== count($filesByName);
        foreach ($filesByName as $name => $file) {
            if (!array_key_exists($name, $executed)) {
                $needsRun = true;
                break;
            }

            $checksum = hash_file('sha256', $file);
            if ($checksum === false) {
                throw new RuntimeException("محاسبه Checksum فایل Migration ناموفق بود: {$name}");
            }

            if ($executed[$name] === null || !hash_equals((string) $executed[$name], $checksum)) {
                $needsRun = true;
                break;
            }
        }

        if ($needsRun) {
            self::run($pdo, $verbose);
        }
    }

    public static function run(PDO $pdo, bool $verbose = false): int
    {
        $databaseName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        if ($databaseName === '') {
            throw new RuntimeException('اتصال فعال به دیتابیس انتخاب‌شده وجود ندارد.');
        }

        $lockName = 'mahaliju_migrate_' . substr(hash('sha256', $databaseName), 0, 32);
        $lockAcquired = false;
        $pendingCount = 0;

        try {
            $lockStatement = $pdo->prepare('SELECT GET_LOCK(:lock_name, 30)');
            $lockStatement->execute([':lock_name' => $lockName]);
            if ((int) $lockStatement->fetchColumn() !== 1) {
                throw new RuntimeException('قفل اجرای Migration دریافت نشد؛ احتمالاً فرایند دیگری در حال اجراست.');
            }
            $lockAcquired = true;

            $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `schema_migrations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(190) NOT NULL,
    `batch` INT UNSIGNED NOT NULL,
    `checksum` CHAR(64) NULL,
    `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_schema_migrations_migration` (`migration`),
    KEY `idx_schema_migrations_batch` (`batch`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

            $columnCheck = $pdo->prepare(<<<'SQL'
SELECT COUNT(*)
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'schema_migrations'
  AND COLUMN_NAME = 'checksum'
SQL);
            $columnCheck->execute();
            if ((int) $columnCheck->fetchColumn() === 0) {
                $pdo->exec('ALTER TABLE `schema_migrations` ADD COLUMN `checksum` CHAR(64) NULL AFTER `batch`');
            }

            $directory = __DIR__ . '/../database/migrate';
            $files = glob($directory . '/*.php') ?: [];
            sort($files, SORT_STRING);
            if (!$files) {
                throw new RuntimeException('هیچ فایل Migration در پوشه database/migrate پیدا نشد.');
            }

            $rows = $pdo->query('SELECT migration, checksum FROM schema_migrations')->fetchAll(PDO::FETCH_ASSOC);
            $executed = [];
            foreach ($rows as $row) {
                $executed[$row['migration']] = $row['checksum'];
            }

            $availableNames = array_fill_keys(array_map('basename', $files), true);
            foreach ($executed as $name => $_checksum) {
                if (!isset($availableNames[$name])) {
                    throw new RuntimeException("Migration ثبت‌شده در دیتابیس در پروژه وجود ندارد: {$name}");
                }
            }

            $batch = (int) $pdo->query('SELECT COALESCE(MAX(batch), 0) FROM schema_migrations')->fetchColumn() + 1;

            foreach ($files as $file) {
                $name = basename($file);
                $checksum = hash_file('sha256', $file);
                if ($checksum === false) {
                    throw new RuntimeException("محاسبه Checksum فایل Migration ناموفق بود: {$name}");
                }

                if (array_key_exists($name, $executed)) {
                    $storedChecksum = $executed[$name];
                    if ($storedChecksum === null) {
                        $stmt = $pdo->prepare('UPDATE schema_migrations SET checksum = :checksum WHERE migration = :migration AND checksum IS NULL');
                        $stmt->execute([':checksum' => $checksum, ':migration' => $name]);
                        continue;
                    }
                    if (!hash_equals($storedChecksum, $checksum)) {
                        throw new RuntimeException("فایل Migration اجراشده تغییر کرده است: {$name}. برای تغییر ساختار، Migration جدید بسازید.");
                    }
                    continue;
                }

                if ($verbose) {
                    echo "در حال اجرا: {$name}\n";
                }

                $migration = require $file;
                if (!is_callable($migration)) {
                    throw new RuntimeException("فرمت Migration نامعتبر است: {$name}");
                }
                $migration($pdo);

                $stmt = $pdo->prepare('INSERT INTO schema_migrations (migration, batch, checksum) VALUES (:migration, :batch, :checksum)');
                $stmt->execute([':migration' => $name, ':batch' => $batch, ':checksum' => $checksum]);
                $pendingCount++;

                if ($verbose) {
                    echo "انجام شد: {$name}\n";
                }
            }

            if ($verbose) {
                echo $pendingCount > 0
                    ? "\n{$pendingCount} Migration با موفقیت اجرا شد.\n"
                    : "هیچ Migration جدیدی برای اجرا وجود ندارد.\n";
            }

            return $pendingCount;
        } finally {
            if ($lockAcquired) {
                $release = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
                $release->execute([':lock_name' => $lockName]);
            }
        }
    }
}
