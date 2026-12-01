<?php
class model_business extends Model
{
    public function __construct()
    {
        parent::__construct();
    }


    /** دریافت گزینه‌های فعال فیلترهای جغرافیایی و دسته‌بندی. */
    public function getFilterOptions(string $type, ?int $parentId = null): array
    {
        if ($type === 'categories') {
            $sql = "SELECT id, parent_id, name FROM categories WHERE status = 1 ORDER BY sort_order ASC, name ASC";
            $stmt = self::$conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if (!in_array($type, ['province', 'city', 'neighborhood'], true)) return [];

        $sql = "SELECT id, name FROM locations WHERE status = 1";
        if ($type === 'neighborhood') {
            $sql .= " AND type NOT IN ('province', 'city')";
        } else {
            $sql .= " AND type = :type";
        }
        if ($parentId !== null) {
            $sql .= " AND parent_id = :parent_id";
        }
        $sql .= " ORDER BY sort_order ASC, name ASC";
        $stmt = self::$conn->prepare($sql);
        if ($type !== 'neighborhood') $stmt->bindValue(':type', $type, PDO::PARAM_STR);
        if ($parentId !== null) {
            $stmt->bindValue(':parent_id', $parentId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** شناسه دسته انتخاب‌شده به همراه تمام زیر‌دسته‌های فعال آن. */
    private function getCategoryTreeIds(int $categoryId): array
    {
        $stmt = self::$conn->query("SELECT id, parent_id FROM categories WHERE status = 1");
        $children = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $parent = $row['parent_id'] === null ? 0 : (int) $row['parent_id'];
            $children[$parent][] = (int) $row['id'];
        }

        $result = [];
        $queue = [$categoryId];
        while ($queue) {
            $current = array_shift($queue);
            if (in_array($current, $result, true)) continue;
            $result[] = $current;
            foreach ($children[$current] ?? [] as $childId) $queue[] = $childId;
        }
        return $result;
    }

    /**
     * دریافت محتوای مدیریتی بخش معرفی صفحه فهرست کسب‌وکارها.
     * این محتوا برای تمام حالت‌های صفحه، با یا بدون فیلتر دسته‌بندی، یکسان است.
     */
    public function getBusinessPageIntroContent(): ?array
    {
        $sql = "
            SELECT subtitle, title, description, icon
            FROM business_page_contents
            WHERE id = 1
              AND is_active = 1
            LIMIT 1
        ";

        $stmt = self::$conn->prepare($sql);
        $stmt->execute();
        $content = $stmt->fetch(PDO::FETCH_ASSOC);

        return $content ?: null;
    }

    /**
     * شمارش کسب‌وکارهای منتشرشده؛ در صورت ارسال شناسه دسته‌بندی،
     * فقط کسب‌وکارهای همان دسته محاسبه می‌شوند.
     */
    public function getPublishedBusinessCount(?int $categoryId = null): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM businesses AS b
            INNER JOIN categories AS c
                ON c.id = b.category_id
               AND c.status = 1
            WHERE b.status = 1
              AND b.verification_status = 1
              AND b.deleted_at IS NULL
              AND b.published_at IS NOT NULL
              AND b.published_at <= UTC_TIMESTAMP()
        ";

        if ($categoryId !== null) {
            $sql .= " AND b.category_id = :category_id";
        }

        $stmt = self::$conn->prepare($sql);

        if ($categoryId !== null) {
            $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * دریافت کسب‌وکارهای منتشرشده با صفحه‌بندی مبتنی بر offset.
     * یک رکورد اضافه دریافت می‌شود تا وجود صفحه بعد مشخص شود.
     */
    public function getPublishedBusinesses(
        ?int $categoryId,
        int $limit = 16,
        int $offset = 0,
        string $searchTerm = '',
        array $filters = [],
        string $sortType = 'newest',
        array $contextFilters = []
    ): array
    {
        $limit = max(1, min($limit, 16));
        $offset = max(0, min($offset, 1000000));

        // ساعات کاری بر اساس ساعت ایران محاسبه می‌شوند؛ شماره روز در دیتابیس از شنبه = ۰ است.
        $nowIran = AppTime::nowIran();
        $weekday = (int) $nowIran->format('w'); // یکشنبه = ۰ تا شنبه = ۶
        $todayDay = ($weekday + 1) % 7;
        $previousDay = ($todayDay + 6) % 7;
        $currentTime = $nowIran->format('H:i:s');
        $openTimeBindings = [];

        // شرط باز بودن را مطابق منطق resolveCurrentOpenStatus می‌سازیم.
        // هر مقایسه placeholder مستقل دارد تا با PDO و prepare native سازگار باشد.
        $buildOpenCondition = function (string $suffix) use ($currentTime, &$openTimeBindings): string {
            $conditions = [];

            foreach (['first', 'second'] as $period) {
                $todayStartParam = ':open_' . $suffix . '_today_' . $period . '_start';
                $todayEndParam = ':open_' . $suffix . '_today_' . $period . '_end';
                $todayOvernightStartParam = ':open_' . $suffix . '_today_' . $period . '_overnight_start';
                $previousEndParam = ':open_' . $suffix . '_previous_' . $period . '_end';

                $openTimeBindings[$todayStartParam] = $currentTime;
                $openTimeBindings[$todayEndParam] = $currentTime;
                $openTimeBindings[$todayOvernightStartParam] = $currentTime;
                $openTimeBindings[$previousEndParam] = $currentTime;

                $openColumn = $period . '_open';
                $closeColumn = $period . '_close';

                $conditions[] = "(
                    today_hours.is_closed = 0
                    AND today_hours.{$openColumn} IS NOT NULL
                    AND today_hours.{$closeColumn} IS NOT NULL
                    AND (
                        (today_hours.{$openColumn} <= today_hours.{$closeColumn}
                            AND {$todayStartParam} >= today_hours.{$openColumn}
                            AND {$todayEndParam} < today_hours.{$closeColumn})
                        OR
                        (today_hours.{$openColumn} > today_hours.{$closeColumn}
                            AND {$todayOvernightStartParam} >= today_hours.{$openColumn})
                    )
                )";

                $conditions[] = "(
                    previous_hours.is_closed = 0
                    AND previous_hours.{$openColumn} IS NOT NULL
                    AND previous_hours.{$closeColumn} IS NOT NULL
                    AND previous_hours.{$openColumn} > previous_hours.{$closeColumn}
                    AND {$previousEndParam} < previous_hours.{$closeColumn}
                )";
            }

            return '(' . implode(' OR ', $conditions) . ')';
        };

        $sql = "
            SELECT
                b.id,
                b.name,
                b.description,
                b.address,
                b.rating_average,
                b.rating_count,
                b.published_at,
                c.name AS category_name,
                l.name AS location_name,
                l.id AS location_id,
                city.id AS city_id,
                province.id AS province_id,
                province.name AS province_name,
                today_hours.is_closed AS today_is_closed,
                today_hours.first_open AS today_first_open,
                today_hours.first_close AS today_first_close,
                today_hours.second_open AS today_second_open,
                today_hours.second_close AS today_second_close,
                previous_hours.is_closed AS previous_is_closed,
                previous_hours.first_open AS previous_first_open,
                previous_hours.first_close AS previous_first_close,
                previous_hours.second_open AS previous_second_open,
                previous_hours.second_close AS previous_second_close,
                CASE
                    WHEN l.type = 'city' THEN l.name
                    ELSE city.name
                END AS city_name,
                COALESCE(
                    NULLIF(b.cover_image, ''),
                    NULLIF(b.logo, ''),
                    (
                        SELECT bi.image_path
                        FROM business_images AS bi
                        WHERE bi.business_id = b.id
                        ORDER BY bi.sort_order ASC, bi.id ASC
                        LIMIT 1
                    )
                ) AS image_path
            FROM businesses AS b
            INNER JOIN categories AS c
                ON c.id = b.category_id
               AND c.status = 1
            INNER JOIN locations AS l
                ON l.id = b.location_id
               AND l.status = 1
            LEFT JOIN locations AS city
                ON city.id = CASE WHEN l.type = 'city' THEN l.id ELSE l.parent_id END
               AND city.type = 'city'
               AND city.status = 1
            LEFT JOIN locations AS province
                ON province.id = city.parent_id
               AND province.type = 'province'
               AND province.status = 1
            LEFT JOIN business_working_hours AS today_hours
                ON today_hours.business_id = b.id
               AND today_hours.day_of_week = {$todayDay}
            LEFT JOIN business_working_hours AS previous_hours
                ON previous_hours.business_id = b.id
               AND previous_hours.day_of_week = {$previousDay}
            WHERE b.status = 1
              AND b.verification_status = 1
              AND b.deleted_at IS NULL
              AND b.published_at IS NOT NULL
              AND b.published_at <= UTC_TIMESTAMP()
        ";

        $selectedCategoryId = !empty($filters['category_filter_active'])
            ? ((int) ($filters['category_id'] ?? 0) > 0 ? (int) $filters['category_id'] : null)
            : $categoryId;
        if ($selectedCategoryId !== null) {
            $categoryIds = $this->getCategoryTreeIds($selectedCategoryId);
            if (!$categoryIds) {
                $sql .= " AND 1 = 0";
            } else {
                $sql .= " AND b.category_id IN (" . implode(',', array_map('intval', $categoryIds)) . ")";
            }
        }

        // محدودیت‌های ورودی از صفحات دیگر؛ مستقل از فیلترهای قابل مشاهده کاربر.
        if (!empty($contextFilters['category_id'])) {
            $contextCategoryIds = $this->getCategoryTreeIds((int) $contextFilters['category_id']);
            if (!$contextCategoryIds) {
                $sql .= " AND 1 = 0";
            } else {
                $sql .= " AND b.category_id IN (" . implode(',', array_map('intval', $contextCategoryIds)) . ")";
            }
        }
        foreach (['province_id', 'city_id', 'neighborhood_id'] as $contextKey) {
            if (!empty($contextFilters[$contextKey])) {
                $sql .= " AND " . (
                    $contextKey === 'province_id' ? "province.id" :
                    ($contextKey === 'city_id' ? "city.id" : "l.id")
                ) . " = :context_" . $contextKey;
            }
        }
        if (!empty($contextFilters['exclude_business_id'])) {
            $sql .= " AND b.id <> :exclude_business_id";
        }

        if (!empty($filters['province_id'])) $sql .= " AND province.id = :province_id";
        if (!empty($filters['city_id'])) $sql .= " AND city.id = :city_id";
        if (!empty($filters['neighborhood_id'])) $sql .= " AND l.id = :neighborhood_id";
        if (!empty($filters['rating'])) $sql .= " AND b.rating_average >= :rating";

        $openConditionForFilter = null;
        $openConditionForSort = null;
        if (!empty($filters['open_only'])) {
            $openConditionForFilter = $buildOpenCondition('filter');
            $openConditionForSort = $buildOpenCondition('sort');

            // وضعیت نامشخص: برای امروز برنامه‌ای ثبت نشده یا هیچ بازه معتبری ندارد.
            // این موارد بعد از کسب‌وکارهای باز می‌آیند؛ کسب‌وکار بسته حذف می‌شود.
            $todayHasWorkingRange = "(
                (today_hours.first_open IS NOT NULL AND today_hours.first_close IS NOT NULL)
                OR (today_hours.second_open IS NOT NULL AND today_hours.second_close IS NOT NULL)
            )";
            $unknownScheduleCondition = "(
                today_hours.business_id IS NULL
                OR (COALESCE(today_hours.is_closed, 0) <> 1 AND NOT {$todayHasWorkingRange})
            )";

            $sql .= " AND ({$openConditionForFilter} OR {$unknownScheduleCondition})";
        }

        if ($searchTerm !== '') {
            // جستجو در تمام نتایج دیتابیس انجام می‌شود، نه فقط کارت‌های بارگذاری‌شده.
            // کاراکترهای wildcard ورودی کاربر به‌صورت متن عادی در نظر گرفته می‌شوند.
            $sql .= " AND (
                b.name LIKE :search_name ESCAPE '!'
                OR b.description LIKE :search_description ESCAPE '!'
                OR b.address LIKE :search_address ESCAPE '!'
                OR c.name LIKE :search_category ESCAPE '!'
                OR l.name LIKE :search_location ESCAPE '!'
                OR city.name LIKE :search_city ESCAPE '!'
                OR province.name LIKE :search_province ESCAPE '!'
            )";
        }

        // مرتب‌سازی در دیتابیس انجام می‌شود تا Infinite Scroll ترتیب یکپارچه داشته باشد.
        switch ($sortType) {
            case 'oldest':
                $orderBy = 'b.published_at ASC, b.id ASC';
                break;
            case 'rating':
                $orderBy = 'b.rating_average DESC, b.rating_count DESC, b.published_at DESC, b.id DESC';
                break;
            case 'newest':
            default:
                $orderBy = 'b.published_at DESC, b.id DESC';
                break;
        }

        // هنگام فعال بودن فیلتر، کسب‌وکارهای باز قبل از موارد بدون ساعات قابل محاسبه می‌آیند.
        // ترتیب انتخاب‌شده کاربر درون هر گروه حفظ می‌شود.
        if ($openConditionForSort !== null) {
            $sql .= " ORDER BY CASE WHEN {$openConditionForSort} THEN 0 ELSE 1 END, {$orderBy}";
        } else {
            $sql .= " ORDER BY {$orderBy}";
        }

        // LIMIT و OFFSET فقط از مقادیر عددی محدودشده ساخته می‌شوند.
        $sql .= " LIMIT {$limit} OFFSET {$offset}";

        $stmt = self::$conn->prepare($sql);
        foreach (['province_id', 'city_id', 'neighborhood_id'] as $filterKey) {
            if (!empty($filters[$filterKey])) $stmt->bindValue(':' . $filterKey, (int) $filters[$filterKey], PDO::PARAM_INT);
        }
        foreach (['province_id', 'city_id', 'neighborhood_id'] as $contextKey) {
            if (!empty($contextFilters[$contextKey])) {
                $stmt->bindValue(':context_' . $contextKey, (int) $contextFilters[$contextKey], PDO::PARAM_INT);
            }
        }
        if (!empty($contextFilters['exclude_business_id'])) {
            $stmt->bindValue(':exclude_business_id', (int) $contextFilters['exclude_business_id'], PDO::PARAM_INT);
        }
        if (!empty($filters['rating'])) $stmt->bindValue(':rating', (float) $filters['rating'], PDO::PARAM_STR);
        foreach ($openTimeBindings as $parameter => $value) {
            $stmt->bindValue($parameter, $value, PDO::PARAM_STR);
        }
        if ($searchTerm !== '') {
            $escapedSearch = strtr($searchTerm, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $searchValue = '%' . $escapedSearch . '%';
            foreach (['name', 'description', 'address', 'category', 'location', 'city', 'province'] as $field) {
                $stmt->bindValue(':search_' . $field, $searchValue, PDO::PARAM_STR);
            }
        }
        $stmt->execute();

        $businesses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($businesses as &$business) {
            $business['is_open_now'] = $this->resolveCurrentOpenStatus($business, $currentTime);

            // ستون‌های کمکی ساعات کاری فقط برای محاسبه وضعیت استفاده می‌شوند.
            unset(
                $business['today_is_closed'],
                $business['today_first_open'],
                $business['today_first_close'],
                $business['today_second_open'],
                $business['today_second_close'],
                $business['previous_is_closed'],
                $business['previous_first_open'],
                $business['previous_first_close'],
                $business['previous_second_open'],
                $business['previous_second_close']
            );
        }
        unset($business);

        return $businesses;
    }

    /**
     * وضعیت باز یا بسته بودن کسب‌وکار را با ساعت ایران محاسبه می‌کند.
     * مقدار null یعنی برای امروز ساعات کاری قابل اتکایی ثبت نشده است.
     */
    private function resolveCurrentOpenStatus(array $business, string $currentTime): ?bool
    {
        $getRanges = static function (array $row, string $prefix): array {
            $ranges = [];
            foreach (['first', 'second'] as $period) {
                $open = trim((string) ($row[$prefix . '_' . $period . '_open'] ?? ''));
                $close = trim((string) ($row[$prefix . '_' . $period . '_close'] ?? ''));

                if (
                    preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $open) &&
                    preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $close)
                ) {
                    $ranges[] = [strlen($open) === 5 ? $open . ':00' : $open, strlen($close) === 5 ? $close . ':00' : $close];
                }
            }
            return $ranges;
        };

        // بازه شبانه روز قبل ممکن است تا ساعات ابتدایی امروز ادامه داشته باشد.
        if ((int) ($business['previous_is_closed'] ?? 1) !== 1) {
            foreach ($getRanges($business, 'previous') as $range) {
                if ($range[0] > $range[1] && $currentTime < $range[1]) {
                    return true;
                }
            }
        }

        if (!array_key_exists('today_is_closed', $business) || $business['today_is_closed'] === null) {
            return null;
        }

        if ((int) $business['today_is_closed'] === 1) {
            return false;
        }

        $todayRanges = $getRanges($business, 'today');
        if (!$todayRanges) {
            return null;
        }

        foreach ($todayRanges as $range) {
            // پایان بازه شامل نمی‌شود؛ در لحظه پایان ساعت کاری، کسب‌وکار بسته است.
            if ($range[0] <= $range[1]) {
                if ($currentTime >= $range[0] && $currentTime < $range[1]) {
                    return true;
                }
            } elseif ($currentTime >= $range[0]) {
                // بازه‌ای که از نیمه‌شب عبور می‌کند.
                return true;
            }
        }

        return false;
    }

}
