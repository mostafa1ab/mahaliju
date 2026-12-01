<?php

require_once __DIR__ . '/time.php';

class Model
{
    public static $conn = '0';

    //private static $conn;
    public function __construct(?PDO $connection = null)
    {
        require_once __DIR__ . '/jdf/jdf.php';

        if ($connection instanceof PDO) {
            self::$conn = $connection;
            return;
        }

        $dbConfig = require __DIR__ . '/database.php';
        $serverName = $dbConfig['host'];
        $port = $dbConfig['port'];
        $username = $dbConfig['username'];
        $password = $dbConfig['password'];
        $dbName = $dbConfig['database'];
        $environment = $dbConfig['environment'] ?? 'production';

        if (!is_string($dbName) || !preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            throw new RuntimeException('نام دیتابیس نامعتبر است.');
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci'
        ];

        try {
            // در محیط توسعه، مدل اصلی در صورت نبود دیتابیس آن را ایجاد می‌کند.
            // در محیط production دیتابیس باید هنگام استقرار، از قبل ساخته شده باشد.
            if ($environment === 'development') {
                $serverConnection = new PDO(
                    "mysql:host={$serverName};port={$port};charset=utf8mb4",
                    $username,
                    $password,
                    $options
                );

                $serverConnection->exec(
                    "CREATE DATABASE IF NOT EXISTS `{$dbName}` " .
                    'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
                );

                $serverConnection = null;
            }

            // پس از اطمینان از وجود دیتابیس، اتصال اصلی برنامه برقرار می‌شود.
            self::$conn = new PDO(
                "mysql:host={$serverName};port={$port};dbname={$dbName};charset=utf8mb4",
                $username,
                $password,
                $options
            );

            self::$conn->exec("SET time_zone = '+00:00'");

            // در محیط توسعه، مدل اصلی دیتابیس و تمام ساختار آن را از طریق Migrationها آماده می‌کند.
            // Migrationها فقط یک‌بار اجرا می‌شوند؛ در درخواست‌های بعدی صرفاً وضعیت آن‌ها بررسی می‌شود.
            if ($environment === 'development') {
                require_once __DIR__ . '/migration_runner.php';
                MigrationRunner::runIfNeeded(self::$conn);
            }
        } catch (Throwable $e) {
            error_log('Database Initialization Error: ' . $e->getMessage());

            throw new RuntimeException(
                'خطا در راه‌اندازی پایگاه داده.',
                0,
                $e
            );
        }
    }


    public static function tableMaker($tbl_name = '', $columns = [], $options = [])
    {
        try {

            // بررسی اتصال دیتابیس
            if (!(self::$conn instanceof PDO)) {
                throw new Exception('اتصال دیتابیس برقرار نیست.');
            }

            // اعتبارسنجی نام جدول و ستون
            $validName = function ($name) {
                return is_string($name) &&
                    preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name);
            };

            if (!$validName($tbl_name)) {
                throw new Exception('نام جدول نامعتبر است.');
            }

            if (empty($columns) || !is_array($columns)) {
                throw new Exception('ستون‌های جدول مشخص نشده‌اند.');
            }

            // انواع داده مجاز
            $allowedTypes = [
                'INT',
                'BIGINT',
                'SMALLINT',
                'TINYINT',
                'VARCHAR',
                'CHAR',
                'TEXT',
                'MEDIUMTEXT',
                'LONGTEXT',
                'DECIMAL',
                'DATE',
                'DATETIME',
                'TIMESTAMP',
                'TIME',
                'BOOLEAN'
            ];

            $fields = [];
            $autoIncrementColumns = [];

            foreach ($columns as $name => $config) {

                if (!$validName($name)) {
                    throw new Exception("نام ستون $name نامعتبر است.");
                }

                if (!is_array($config) || empty($config['type'])) {
                    throw new Exception("نوع ستون $name مشخص نشده است.");
                }

                $type = strtoupper($config['type']);

                if (!in_array($type, $allowedTypes, true)) {
                    throw new Exception("نوع داده $type مجاز نیست.");
                }

                $sqlField = "`$name` $type";

                // طول یا دقت داده
                if (in_array($type, ['VARCHAR', 'CHAR', 'INT', 'BIGINT', 'SMALLINT', 'TINYINT'])) {

                    if (isset($config['length'])) {

                        $length = filter_var(
                            $config['length'],
                            FILTER_VALIDATE_INT
                        );

                        if ($length === false || $length <= 0) {
                            throw new Exception("طول ستون $name نامعتبر است.");
                        }

                        $sqlField .= "($length)";

                    } elseif (in_array($type, ['VARCHAR', 'CHAR'])) {
                        throw new Exception("طول ستون $name الزامی است.");
                    }
                }

                if ($type === 'DECIMAL') {

                    $precision = $config['precision'] ?? 10;
                    $scale = $config['scale'] ?? 2;

                    if (
                        !is_int($precision) ||
                        !is_int($scale) ||
                        $precision < 1 ||
                        $precision > 65 ||
                        $scale < 0 ||
                        $scale > 30 ||
                        $scale > $precision
                    ) {
                        throw new Exception("دقت ستون $name نامعتبر است.");
                    }

                    $sqlField .= "($precision, $scale)";
                }

                // UNSIGNED
                if (!empty($config['unsigned'])) {

                    if (!in_array($type, [
                        'INT',
                        'BIGINT',
                        'SMALLINT',
                        'TINYINT',
                        'DECIMAL'
                    ], true)) {
                        throw new Exception("UNSIGNED برای ستون $name مجاز نیست.");
                    }

                    $sqlField .= ' UNSIGNED';
                }

                // NULL یا NOT NULL
                $nullable = $config['nullable'] ?? false;

                $sqlField .= $nullable ? ' NULL' : ' NOT NULL';

                // AUTO_INCREMENT
                if (!empty($config['auto_increment'])) {

                    if (!in_array($type, [
                        'INT',
                        'BIGINT',
                        'SMALLINT',
                        'TINYINT'
                    ], true)) {
                        throw new Exception("AUTO_INCREMENT برای ستون $name مجاز نیست.");
                    }

                    $sqlField .= ' AUTO_INCREMENT';

                    $autoIncrementColumns[] = $name;
                }

                // DEFAULT
                if (array_key_exists('default', $config)) {

                    $default = $config['default'];

                    if ($default === null) {

                        if (!$nullable) {
                            throw new Exception(
                                "ستون $name نمی‌تواند DEFAULT NULL داشته باشد."
                            );
                        }

                        $sqlField .= ' DEFAULT NULL';

                    } elseif (
                        is_string($default) &&
                        in_array(strtoupper($default), [
                            'CURRENT_TIMESTAMP'
                        ], true)
                    ) {

                        if (!in_array($type, ['DATETIME', 'TIMESTAMP'], true)) {
                            throw new Exception("DEFAULT برای ستون $name نامعتبر است.");
                        }

                        $sqlField .= ' DEFAULT CURRENT_TIMESTAMP';

                    } elseif (is_int($default) || is_float($default)) {

                        if (!in_array($type, [
                            'INT',
                            'BIGINT',
                            'SMALLINT',
                            'TINYINT',
                            'DECIMAL',
                            'BOOLEAN'
                        ], true)) {
                            throw new Exception("مقدار پیش‌فرض ستون $name نامعتبر است.");
                        }

                        $sqlField .= ' DEFAULT ' . $default;

                    } elseif (is_string($default)) {

                        if (!in_array($type, [
                            'VARCHAR',
                            'CHAR',
                            'TEXT',
                            'MEDIUMTEXT',
                            'LONGTEXT',
                            'DATE',
                            'TIME',
                            'DATETIME',
                            'TIMESTAMP'
                        ], true)) {
                            throw new Exception("مقدار پیش‌فرض ستون $name نامعتبر است.");
                        }

                        if (in_array($type, [
                            'TEXT',
                            'MEDIUMTEXT',
                            'LONGTEXT'
                        ], true)) {
                            throw new Exception("برای ستون‌های متنی بزرگ DEFAULT تعریف نکن.");
                        }

                        $sqlField .= ' DEFAULT ' . self::$conn->quote($default);

                    } else {
                        throw new Exception("مقدار پیش‌فرض ستون $name نامعتبر است.");
                    }
                }

                $fields[] = $sqlField;
            }

            // بررسی کلید اصلی
            $primary = $options['primary'] ?? [];

            if (!is_array($primary)) {
                throw new Exception('ساختار کلید اصلی نامعتبر است.');
            }

            foreach ($primary as $column) {
                if (!isset($columns[$column])) {
                    throw new Exception("ستون $column برای کلید اصلی وجود ندارد.");
                }
            }

            // AUTO_INCREMENT باید کلید باشد
            foreach ($autoIncrementColumns as $column) {

                if (!in_array($column, $primary, true)) {
                    throw new Exception(
                        "ستون $column باید در کلید اصلی قرار بگیرد."
                    );
                }
            }

            if (!empty($primary)) {
                $primaryColumns = array_map(
                    fn($column) => "`$column`",
                $primary
            );

            $fields[] = 'PRIMARY KEY (' .
                implode(', ', $primaryColumns) . ')';
        }

            // UNIQUE
            foreach (($options['unique'] ?? []) as $uniqueColumns) {

                if (!is_array($uniqueColumns) || empty($uniqueColumns)) {
                    throw new Exception('ساختار UNIQUE نامعتبر است.');
                }

                foreach ($uniqueColumns as $column) {
                    if (!isset($columns[$column])) {
                        throw new Exception("ستون $column برای UNIQUE وجود ندارد.");
                    }
                }

                $uniqueFields = array_map(
                    fn($column) => "`$column`",
                $uniqueColumns
            );

            $fields[] = 'UNIQUE (' .
                implode(', ', $uniqueFields) . ')';
        }

            // INDEX
            foreach (($options['indexes'] ?? []) as $indexColumns) {

                if (!is_array($indexColumns) || empty($indexColumns)) {
                    throw new Exception('ساختار INDEX نامعتبر است.');
                }

                foreach ($indexColumns as $column) {
                    if (!isset($columns[$column])) {
                        throw new Exception("ستون $column برای INDEX وجود ندارد.");
                    }
                }

                $indexFields = array_map(
                    fn($column) => "`$column`",
                $indexColumns
            );

            $fields[] = 'INDEX (' .
                implode(', ', $indexFields) . ')';
        }

            // کلیدهای خارجی
            foreach (($options['foreign_keys'] ?? []) as $fk) {

                $column = $fk['column'] ?? '';
                $refTable = $fk['references_table'] ?? '';
                $refColumn = $fk['references_column'] ?? '';

                if (
                    !isset($columns[$column]) ||
                    !$validName($refTable) ||
                    !$validName($refColumn)
                ) {
                    throw new Exception('تعریف کلید خارجی نامعتبر است.');
                }

                $onDelete = strtoupper($fk['on_delete'] ?? 'RESTRICT');
                $onUpdate = strtoupper($fk['on_update'] ?? 'RESTRICT');

                $allowedActions = [
                    'CASCADE',
                    'RESTRICT',
                    'SET NULL',
                    'NO ACTION'
                ];

                if (
                    !in_array($onDelete, $allowedActions, true) ||
                    !in_array($onUpdate, $allowedActions, true)
                ) {
                    throw new Exception('عملیات کلید خارجی نامعتبر است.');
                }

                if (
                    $onDelete === 'SET NULL' &&
                    empty($columns[$column]['nullable'])
                ) {
                    throw new Exception(
                        "ستون $column برای SET NULL باید nullable باشد."
                    );
                }

                $fields[] = "
                FOREIGN KEY (`$column`)
                REFERENCES `$refTable` (`$refColumn`)
                ON DELETE $onDelete
                ON UPDATE $onUpdate
            ";
            }

            // ساخت جدول
            $fieldString = implode(",\n", $fields);

            $sql = "
            CREATE TABLE IF NOT EXISTS `$tbl_name` (
                $fieldString
            )
            ENGINE=InnoDB
            CHARACTER SET utf8mb4
            COLLATE utf8mb4_unicode_ci
        ";

            self::$conn->exec($sql);

            return true;

        } catch (Throwable $e) {

            error_log('TableMaker Error: ' . $e->getMessage());

            return false;
        }
    }



    /**
     * ایجاد تمام جدول‌های موردنیاز صفحه اصلی به ترتیب وابستگی‌ها.
     * در صورت شکست هر جدول، اجرای مراحل بعدی متوقف می‌شود.
     */
    public function createTables()
    {
        $this->createUsersTable();
        $this->createRolesTable();
        $this->createCategoriesTable();
        $this->createLocationsTable();
        $this->createUserRolesTable();
        $this->createBusinessesTable();
        $this->createBusinessImagesTable();
        $this->createBusinessPromotionsTable();
        $this->createServiceRequestsTable();
        $this->createServiceRequestImagesTable();
        $this->createHomepageBannersTable();
    }

    /** اجرای امن tableMaker و توقف در صورت شکست ساخت جدول */
    private function makeTable($tableName, array $columns, array $options = [])
    {
        if (!self::tableMaker($tableName, $columns, $options)) {
            // جزئیات فنی خطا قبلاً در tableMaker ثبت می‌شود؛ این پیام عمومی است.
            throw new RuntimeException("ساخت جدول {$tableName} ناموفق بود.");
        }

        return true;
    }

    public function createUsersTable()
    {
        return $this->makeTable('users', [
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'phone' => ['type' => 'VARCHAR', 'length' => 15],
            'first_name' => ['type' => 'VARCHAR', 'length' => 100, 'nullable' => true],
            'last_name' => ['type' => 'VARCHAR', 'length' => 100, 'nullable' => true],
            'email' => ['type' => 'VARCHAR', 'length' => 190, 'nullable' => true],
            'password_hash' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
            'status' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'phone_verified_at' => ['type' => 'DATETIME', 'nullable' => true],
            'last_login_at' => ['type' => 'DATETIME', 'nullable' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
            'updated_at' => ['type' => 'TIMESTAMP', 'nullable' => true],
            'deleted_at' => ['type' => 'DATETIME', 'nullable' => true],
        ], [
            'primary' => ['id'],
            'unique' => [['phone'], ['email']],
            'indexes' => [['status'], ['created_at']],
        ]);
    }

    public function createRolesTable()
    {
        return $this->makeTable('roles', [
            'id' => ['type' => 'SMALLINT', 'unsigned' => true, 'auto_increment' => true],
            'name' => ['type' => 'VARCHAR', 'length' => 80],
            'slug' => ['type' => 'VARCHAR', 'length' => 80],
            'description' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
        ], [
            'primary' => ['id'],
            'unique' => [['slug']],
        ]);
    }

    public function createCategoriesTable()
    {
        return $this->makeTable('categories', [
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'parent_id' => ['type' => 'INT', 'unsigned' => true, 'nullable' => true],
            'name' => ['type' => 'VARCHAR', 'length' => 150],
            'slug' => ['type' => 'VARCHAR', 'length' => 180],
            'description' => ['type' => 'TEXT', 'nullable' => true],
            'icon' => ['type' => 'VARCHAR', 'length' => 100, 'nullable' => true],
            'image' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
            'status' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
            'updated_at' => ['type' => 'TIMESTAMP', 'nullable' => true],
        ], [
            'primary' => ['id'],
            'unique' => [['slug']],
            'indexes' => [['parent_id'], ['status', 'sort_order']],
            'foreign_keys' => [[
                'column' => 'parent_id', 'references_table' => 'categories',
                'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'
            ]],
        ]);
    }

    public function createLocationsTable()
    {
        return $this->makeTable('locations', [
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'parent_id' => ['type' => 'INT', 'unsigned' => true, 'nullable' => true],
            'name' => ['type' => 'VARCHAR', 'length' => 150],
            'slug' => ['type' => 'VARCHAR', 'length' => 180],
            'type' => ['type' => 'VARCHAR', 'length' => 20],
            'status' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
        ], [
            'primary' => ['id'],
            // نام شهرها ممکن است در استان‌های مختلف تکراری باشد.
            'unique' => [['parent_id', 'slug']],
            'indexes' => [['type', 'status'], ['status', 'sort_order']],
            'foreign_keys' => [[
                'column' => 'parent_id', 'references_table' => 'locations',
                'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'
            ]],
        ]);
    }

    public function createUserRolesTable()
    {
        return $this->makeTable('user_roles', [
            'user_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'role_id' => ['type' => 'SMALLINT', 'unsigned' => true],
            'assigned_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
            'assigned_by' => ['type' => 'BIGINT', 'unsigned' => true, 'nullable' => true],
        ], [
            'primary' => ['user_id', 'role_id'],
            'indexes' => [['role_id'], ['assigned_by']],
            'foreign_keys' => [
                ['column' => 'user_id', 'references_table' => 'users', 'references_column' => 'id', 'on_delete' => 'CASCADE', 'on_update' => 'CASCADE'],
                ['column' => 'role_id', 'references_table' => 'roles', 'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'],
                ['column' => 'assigned_by', 'references_table' => 'users', 'references_column' => 'id', 'on_delete' => 'SET NULL', 'on_update' => 'CASCADE'],
            ],
        ]);
    }

    public function createBusinessesTable()
    {
        return $this->makeTable('businesses', [
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'owner_user_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'category_id' => ['type' => 'INT', 'unsigned' => true],
            'location_id' => ['type' => 'INT', 'unsigned' => true],
            'name' => ['type' => 'VARCHAR', 'length' => 180],
            'slug' => ['type' => 'VARCHAR', 'length' => 200],
            'description' => ['type' => 'TEXT', 'nullable' => true],
            'phone' => ['type' => 'VARCHAR', 'length' => 20, 'nullable' => true],
            'mobile' => ['type' => 'VARCHAR', 'length' => 15, 'nullable' => true],
            'website' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
            'address' => ['type' => 'VARCHAR', 'length' => 500, 'nullable' => true],
            'postal_code' => ['type' => 'VARCHAR', 'length' => 20, 'nullable' => true],
            'latitude' => ['type' => 'DECIMAL', 'precision' => 10, 'scale' => 7, 'nullable' => true],
            'longitude' => ['type' => 'DECIMAL', 'precision' => 10, 'scale' => 7, 'nullable' => true],
            'logo' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
            'cover_image' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
            'status' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'verification_status' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'published_at' => ['type' => 'DATETIME', 'nullable' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
            'updated_at' => ['type' => 'TIMESTAMP', 'nullable' => true],
            'deleted_at' => ['type' => 'DATETIME', 'nullable' => true],
        ], [
            'primary' => ['id'],
            'unique' => [['slug']],
            'indexes' => [['status', 'published_at'], ['category_id', 'status'], ['location_id', 'status']],
            'foreign_keys' => [
                ['column' => 'category_id', 'references_table' => 'categories', 'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'],
                ['column' => 'location_id', 'references_table' => 'locations', 'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'],
            ],
        ]);
    }

    public function createBusinessImagesTable()
    {
        return $this->makeTable('business_images', [
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'business_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'image_path' => ['type' => 'VARCHAR', 'length' => 255],
            'alt_text' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
            'sort_order' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
        ], [
            'primary' => ['id'],
            'indexes' => [['business_id', 'sort_order']],
            'foreign_keys' => [[
                'column' => 'business_id', 'references_table' => 'businesses',
                'references_column' => 'id', 'on_delete' => 'CASCADE', 'on_update' => 'CASCADE'
            ]],
        ]);
    }

    public function createBusinessPromotionsTable()
    {
        return $this->makeTable('business_promotions', [
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'business_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'type' => ['type' => 'TINYINT', 'unsigned' => true],
            'status' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'starts_at' => ['type' => 'DATETIME'],
            'ends_at' => ['type' => 'DATETIME'],
            'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
        ], [
            'primary' => ['id'],
            'indexes' => [['business_id', 'status', 'starts_at', 'ends_at'], ['status', 'starts_at', 'ends_at']],
            'foreign_keys' => [[
                'column' => 'business_id', 'references_table' => 'businesses',
                'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'
            ]],
        ]);
    }

    public function createServiceRequestsTable()
    {
        return $this->makeTable('service_requests', [
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'category_id' => ['type' => 'INT', 'unsigned' => true],
            'location_id' => ['type' => 'INT', 'unsigned' => true],
            'title' => ['type' => 'VARCHAR', 'length' => 180],
            'description' => ['type' => 'TEXT'],
            'service_type' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'budget_min' => ['type' => 'DECIMAL', 'precision' => 15, 'scale' => 2, 'nullable' => true],
            'budget_max' => ['type' => 'DECIMAL', 'precision' => 15, 'scale' => 2, 'nullable' => true],
            'budget_type' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'status' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'expires_at' => ['type' => 'DATETIME', 'nullable' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
            'updated_at' => ['type' => 'TIMESTAMP', 'nullable' => true],
            'deleted_at' => ['type' => 'DATETIME', 'nullable' => true],
        ], [
            'primary' => ['id'],
            'indexes' => [['status', 'created_at'], ['category_id', 'status'], ['location_id', 'status'], ['user_id', 'created_at']],
            'foreign_keys' => [
                ['column' => 'user_id', 'references_table' => 'users', 'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'],
                ['column' => 'category_id', 'references_table' => 'categories', 'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'],
                ['column' => 'location_id', 'references_table' => 'locations', 'references_column' => 'id', 'on_delete' => 'RESTRICT', 'on_update' => 'CASCADE'],
            ],
        ]);
    }

    public function createServiceRequestImagesTable()
    {
        return $this->makeTable('service_request_images', [
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'request_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'image_path' => ['type' => 'VARCHAR', 'length' => 255],
            'sort_order' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
        ], [
            'primary' => ['id'],
            'indexes' => [['request_id', 'sort_order']],
            'foreign_keys' => [[
                'column' => 'request_id', 'references_table' => 'service_requests',
                'references_column' => 'id', 'on_delete' => 'CASCADE', 'on_update' => 'CASCADE'
            ]],
        ]);
    }

    public function createHomepageBannersTable()
    {
        return $this->makeTable('homepage_banners', [
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'title' => ['type' => 'VARCHAR', 'length' => 180],
            'description' => ['type' => 'VARCHAR', 'length' => 500, 'nullable' => true],
            'image_desktop' => ['type' => 'VARCHAR', 'length' => 255],
            'image_mobile' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
            'alt_text' => ['type' => 'VARCHAR', 'length' => 255, 'nullable' => true],
            'target_url' => ['type' => 'VARCHAR', 'length' => 500, 'nullable' => true],
            'status' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'starts_at' => ['type' => 'DATETIME', 'nullable' => true],
            'ends_at' => ['type' => 'DATETIME', 'nullable' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP'],
            'updated_at' => ['type' => 'TIMESTAMP', 'nullable' => true],
        ], [
            'primary' => ['id'],
            'indexes' => [['status', 'sort_order'], ['starts_at', 'ends_at']],
        ]);
    }

}