<?php
class model_business_detail extends Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * دریافت اطلاعات یک کسب‌وکار منتشرشده بر اساس شناسه.
     * فقط کسب‌وکارهای فعال، تأییدشده و منتشرشده در دسترس عمومی هستند.
     */
    public function getPublishedBusinessById(string $businessId): ?array
    {
        $sql = "
            SELECT
                b.*,
                c.name AS category_name,
                c.slug AS category_slug,
                parent_category.id AS parent_category_id,
                parent_category.name AS parent_category_name,
                parent_category.slug AS parent_category_slug,
                l.name AS location_name,
                parent_location.name AS parent_location_name,
                CASE WHEN l.type = 'city' THEN l.id ELSE parent_location.id END AS city_location_id,
                CASE WHEN l.type = 'city' THEN l.name ELSE parent_location.name END AS city_location_name,
                COALESCE(
                    NULLIF(b.logo, ''),
                    (
                        SELECT bi.image_path
                        FROM business_images AS bi
                        WHERE bi.business_id = b.id
                        ORDER BY bi.sort_order ASC, bi.id ASC
                        LIMIT 1
                    )
                ) AS business_logo
            FROM businesses AS b
            INNER JOIN categories AS c
                ON c.id = b.category_id
               AND c.status = 1
            LEFT JOIN categories AS parent_category
                ON parent_category.id = c.parent_id
               AND parent_category.status = 1
            LEFT JOIN locations AS l
                ON l.id = b.location_id
               AND l.status = 1
            LEFT JOIN locations AS parent_location
                ON parent_location.id = l.parent_id
               AND parent_location.status = 1
            WHERE b.id = :business_id
              AND b.status = 1
              AND b.verification_status = 1
              AND b.deleted_at IS NULL
              AND b.published_at IS NOT NULL
              AND b.published_at <= UTC_TIMESTAMP()
            LIMIT 1
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->bindValue(':business_id', $businessId, PDO::PARAM_STR);
        $stmt->execute();

        $business = $stmt->fetch(PDO::FETCH_ASSOC);
        return $business ?: null;
    }

    /**
     * دریافت کسب‌وکارهای هم‌دسته در همان شهر؛ موارد محدوده فعلی در اولویت‌اند.
     * کسب‌وکار صفحه جاری عمداً از نتایج حذف نمی‌شود.
     */
    public function getSimilarBusinesses(
        int $categoryId,
        int $cityLocationId,
        int $preferredLocationId,
        int $limit = 16,
        int $offset = 0
    ): array {
        if ($categoryId < 1 || $cityLocationId < 1) {
            return [];
        }

        $limit = max(1, min($limit, 16));
        $offset = max(0, min($offset, 1000000));

        $sql = "
            SELECT
                b.id,
                b.name,
                b.description,
                b.address,
                b.rating_average,
                b.rating_count,
                c.name AS category_name,
                l.name AS location_name,
                city.name AS parent_location_name,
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
            INNER JOIN locations AS city
                ON city.id = CASE WHEN l.type = 'city' THEN l.id ELSE l.parent_id END
               AND city.type = 'city'
               AND city.status = 1
            WHERE b.category_id = :category_id
              AND city.id = :city_id
              AND b.status = 1
              AND b.verification_status = 1
              AND b.deleted_at IS NULL
              AND b.published_at IS NOT NULL
              AND b.published_at <= UTC_TIMESTAMP()
            ORDER BY
                CASE WHEN b.location_id = :preferred_location_id THEN 0 ELSE 1 END ASC,
                b.published_at DESC,
                b.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':city_id', $cityLocationId, PDO::PARAM_INT);
        $stmt->bindValue(':preferred_location_id', $preferredLocationId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** دریافت تصاویر گالری کسب‌وکار. */
    public function getBusinessImages(string $businessId): array
    {
        $sql = "
            SELECT id, image_path, alt_text
            FROM business_images
            WHERE business_id = :business_id
            ORDER BY sort_order ASC, id ASC
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->bindValue(':business_id', $businessId, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** دریافت ویژگی‌ها و امکانات ثبت‌شده برای کسب‌وکار. */
    public function getBusinessFeatures(string $businessId): array
    {
        $sql = "
            SELECT title
            FROM business_features
            WHERE business_id = :business_id
            ORDER BY sort_order ASC, id ASC
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->bindValue(':business_id', $businessId, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** دریافت خدمات و محصولات ثبت‌شده برای کسب‌وکار. */
    public function getBusinessServices(string $businessId): array
    {
        $sql = "
            SELECT title
            FROM business_services
            WHERE business_id = :business_id
            ORDER BY sort_order ASC, id ASC
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->bindValue(':business_id', $businessId, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** دریافت ساعات کاری هفتگی کسب‌وکار. */
    public function getBusinessWorkingHours(string $businessId): array
    {
        $sql = "
            SELECT
                day_of_week,
                is_closed,
                first_open,
                first_close,
                second_open,
                second_close
            FROM business_working_hours
            WHERE business_id = :business_id
            ORDER BY day_of_week ASC
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->bindValue(':business_id', $businessId, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت آمار نظرات تأییدشده یک کسب‌وکار.
     * وضعیت ۱ در business_reviews به‌عنوان «تأییدشده» در نظر گرفته می‌شود.
     */
    public function getBusinessReviewSummary(string $businessId): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_count,
                COALESCE(AVG(rating), 0) AS average_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) AS rating_5,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) AS rating_4,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) AS rating_3,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) AS rating_2,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) AS rating_1
            FROM business_reviews
            WHERE business_id = :business_id
              AND status = 1
              AND rating BETWEEN 1 AND 5
              AND deleted_at IS NULL
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->bindValue(':business_id', $businessId, PDO::PARAM_STR);
        $stmt->execute();

        $summary = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_count' => (int) ($summary['total_count'] ?? 0),
            'average_rating' => (float) ($summary['average_rating'] ?? 0),
            'rating_5' => (int) ($summary['rating_5'] ?? 0),
            'rating_4' => (int) ($summary['rating_4'] ?? 0),
            'rating_3' => (int) ($summary['rating_3'] ?? 0),
            'rating_2' => (int) ($summary['rating_2'] ?? 0),
            'rating_1' => (int) ($summary['rating_1'] ?? 0),
        ];
    }

    /**
     * دریافت نظرات تأییدشده با مرتب‌سازی معتبر و پایدار در دیتابیس.
     * اطلاعات تماس کاربران عمداً از این کوئری دریافت نمی‌شود.
     */
    public function getBusinessReviews(
        string $businessId,
        string $sort = 'newest',
        int $limit = 3,
        int $offset = 0
    ): array
    {
        switch ($sort) {
            case 'highest':
                $orderBy = 'br.rating DESC, br.created_at DESC, br.id DESC';
                break;

            case 'lowest':
                $orderBy = 'br.rating ASC, br.created_at DESC, br.id DESC';
                break;

            default:
                $orderBy = 'br.created_at DESC, br.id DESC';
                break;
        }

        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $sql = "
            SELECT
                br.id,
                br.rating,
                br.comment,
                br.created_at,
                CASE
                    WHEN u.id IS NULL OR u.status <> 1 OR u.deleted_at IS NOT NULL THEN NULL
                    ELSE NULLIF(TRIM(CONCAT_WS(' ', NULLIF(u.first_name, ''), NULLIF(u.last_name, ''))), '')
                END AS author_name
            FROM business_reviews AS br
            LEFT JOIN users AS u
                ON u.id = br.user_id
            WHERE br.business_id = :business_id
              AND br.status = 1
              AND br.rating BETWEEN 1 AND 5
              AND br.deleted_at IS NULL
            ORDER BY {$orderBy}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->bindValue(':business_id', $businessId, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
