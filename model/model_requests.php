<?php
class model_requests extends Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /** دریافت عنوان و توضیحات بخش Hero صفحه درخواست‌های خدمات. */
    public function getRequestsPageHeroContent(): array
    {
        $sql = "SELECT title, description FROM requests_page_hero WHERE id = 1 LIMIT 1";
        $stmt = Model::$conn->prepare($sql);
        $stmt->execute();
        $content = $stmt->fetch(PDO::FETCH_ASSOC);

        return $content ?: [
            'title' => 'درخواست‌های خدمات را پیدا کن',
            'description' => 'افراد نیازهایشان را ثبت می‌کنند؛ تو هم درخواست‌های مرتبط با تخصصت را پیدا کن و پیشنهاد قیمتت را بفرست.',
        ];
    }

    /** تعداد درخواست‌های فعال و قابل نمایش در فهرست عمومی. */
    public function getOpenServiceRequestsCount(): int
    {
        $sql = "
            SELECT COUNT(*)
            FROM service_requests AS sr
            WHERE sr.workflow_status = 'open'
              AND sr.deleted_at IS NULL
              AND (sr.expires_at IS NULL OR sr.expires_at > UTC_TIMESTAMP())
        ";

        return (int) Model::$conn->query($sql)->fetchColumn();
    }

    /**
     * دریافت درخواست‌های عمومی با صفحه‌بندی Offset برای بارگذاری تدریجی.
     * یک رکورد اضافه دریافت می‌شود تا وجود صفحه بعد مشخص شود.
     */
    public function getPublishedServiceRequests(
        int $limit = 16,
        int $offset = 0,
        string $searchTerm = '',
        array $filters = [],
        string $sortType = 'newest'
    ): array {
        $limit = max(1, min($limit, 16));
        $offset = max(0, min($offset, 1000000));

        $sql = "
            SELECT
                sr.id,
                sr.title,
                sr.description,
                sr.budget_min,
                sr.budget_max,
                sr.created_at,
                c.name AS category_name,
                c.slug AS subcategory_slug,
                c.icon AS category_icon,
                parent_category.name AS parent_category_name,
                parent_category.slug AS category_slug,
                l.name AS area_name,
                CASE WHEN l.type = 'city' THEN l.name ELSE city.name END AS city_name,
                province.name AS province_name,
                (
                    SELECT COUNT(*)
                    FROM service_offers AS so
                    WHERE so.service_request_id = sr.id
                      AND so.deleted_at IS NULL
                ) AS offers_count
            FROM service_requests AS sr
            INNER JOIN categories AS c
                ON c.id = sr.category_id
               AND c.status = 1
            LEFT JOIN categories AS parent_category
                ON parent_category.id = c.parent_id
               AND parent_category.status = 1
            INNER JOIN locations AS l
                ON l.id = sr.location_id
               AND l.status = 1
            LEFT JOIN locations AS city
                ON city.id = CASE WHEN l.type = 'city' THEN l.id ELSE l.parent_id END
               AND city.type = 'city'
               AND city.status = 1
            LEFT JOIN locations AS province
                ON province.id = city.parent_id
               AND province.type = 'province'
               AND province.status = 1
            WHERE sr.workflow_status = 'open'
              AND sr.deleted_at IS NULL
              AND (sr.expires_at IS NULL OR sr.expires_at > UTC_TIMESTAMP())
        ";

        $bindings = [];

        if ($searchTerm !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $searchTerm);
            $sql .= " AND (
                sr.title LIKE :search_title ESCAPE '!'
                OR sr.description LIKE :search_description ESCAPE '!'
                OR c.name LIKE :search_category ESCAPE '!'
                OR parent_category.name LIKE :search_parent_category ESCAPE '!'
                OR l.name LIKE :search_location ESCAPE '!'
                OR city.name LIKE :search_city ESCAPE '!'
                OR province.name LIKE :search_province ESCAPE '!'
            )";
            $searchLike = '%' . $escapedSearch . '%';
            foreach (['title', 'description', 'category', 'parent_category', 'location', 'city', 'province'] as $key) {
                $bindings[':search_' . $key] = $searchLike;
            }
        }

        // فیلتر دسته اصلی و زیردسته بر اساس slug واقعی جدول categories.
        if (!empty($filters['category'])) {
            $sql .= " AND (parent_category.slug = :category_slug OR (c.parent_id IS NULL AND c.slug = :category_slug_direct))";
            $bindings[':category_slug'] = $filters['category'];
            $bindings[':category_slug_direct'] = $filters['category'];
        }
        if (!empty($filters['subcategory'])) {
            $sql .= " AND c.slug = :subcategory_slug";
            $bindings[':subcategory_slug'] = $filters['subcategory'];
        }
        if (!empty($filters['province'])) {
            $sql .= " AND province.name = :province_name";
            $bindings[':province_name'] = $filters['province'];
        }
        if (!empty($filters['city'])) {
            $sql .= " AND city.name = :city_name";
            $bindings[':city_name'] = $filters['city'];
        }
        if (($filters['budget'] ?? '') === 'has') {
            $sql .= " AND (sr.budget_min IS NOT NULL OR sr.budget_max IS NOT NULL)";
        } elseif (($filters['budget'] ?? '') === 'none' || ($filters['budget'] ?? '') === 'unknown') {
            $sql .= " AND sr.budget_min IS NULL AND sr.budget_max IS NULL";
        }

        switch ($sortType) {
            case 'oldest':
                $orderBy = 'sr.created_at ASC, sr.id ASC';
                break;
            case 'offers':
                $orderBy = 'offers_count ASC, sr.created_at DESC, sr.id DESC';
                break;
            case 'newest':
            default:
                $orderBy = 'sr.created_at DESC, sr.id DESC';
                break;
        }

        $sql .= " ORDER BY {$orderBy} LIMIT :limit OFFSET :offset";
        $stmt = Model::$conn->prepare($sql);
        foreach ($bindings as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
