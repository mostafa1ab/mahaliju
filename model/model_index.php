<?php
class model_index extends Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * دریافت بنرهای فعال صفحه اصلی در بازه انتشار معتبر.
     */
    public function getActiveBanners(): array
    {
        $sql = "
            SELECT id, title, description, image_desktop, image_mobile, alt_text, target_url
            FROM homepage_banners
            WHERE status = 1
              AND (starts_at IS NULL OR starts_at <= CURRENT_TIMESTAMP)
              AND (ends_at IS NULL OR ends_at >= CURRENT_TIMESTAMP)
            ORDER BY sort_order ASC, id DESC
            LIMIT 10
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت عنوان و متن معرفی صفحه اصلی.
     */
    public function getHomepageIntroContent(): array
    {
        $sql = "
            SELECT title, description
            FROM homepage_intro
            WHERE id = 1
            LIMIT 1
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->execute();
        $content = $stmt->fetch(PDO::FETCH_ASSOC);

        return $content ?: [
            'title' => 'محلی‌جو؛ راهنمای پیدا کردن کسب‌وکارها و خدمات محلی',
            'description' => 'محلی‌جو بستری برای معرفی و پیدا کردن کسب‌وکارهای محلی است. از رستوران و کافه گرفته تا فروشگاه‌ها، مراکز خدماتی و متخصصان مختلف؛ اطلاعات کسب‌وکارهای مورد نظرت را پیدا کن، خدمات آن‌ها را بررسی کن و راه‌های ارتباطی‌شان را ببین.',
        ];
    }

    /**
     * دریافت دسته‌بندی‌های اصلی و فعال برای صفحه اصلی.
     */
    public function getActiveParentCategories(): array
    {
        $sql = "
            SELECT id, name, slug, description, icon
            FROM categories
            WHERE status = 1
              AND parent_id IS NULL
            ORDER BY sort_order ASC, id ASC
            LIMIT 6
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت آخرین درخواست‌های باز خدمات برای صفحه اصلی.
     */
    public function getLatestOpenServiceRequests(int $limit = 12): array
    {
        $limit = max(1, min($limit, 24));

        $sql = "
            SELECT
                sr.id,
                sr.title,
                sr.description,
                sr.created_at,
                c.name AS category_name,
                CASE
                    WHEN parent_location.name IS NOT NULL
                        THEN CONCAT(parent_location.name, '، ', l.name)
                    ELSE l.name
                END AS location_name,
                (
                    SELECT sri.image_path
                    FROM service_request_images AS sri
                    WHERE sri.request_id = sr.id
                    ORDER BY sri.sort_order ASC, sri.id ASC
                    LIMIT 1
                ) AS image_path,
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
            INNER JOIN locations AS l
                ON l.id = sr.location_id
               AND l.status = 1
            LEFT JOIN locations AS parent_location
                ON parent_location.id = l.parent_id
               AND parent_location.status = 1
            WHERE sr.workflow_status = 'open'
              AND sr.deleted_at IS NULL
              AND (sr.expires_at IS NULL OR sr.expires_at > UTC_TIMESTAMP())
            ORDER BY sr.created_at DESC, sr.id DESC
            LIMIT {$limit}
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت کسب‌وکارهای دارای تبلیغ پین فعال برای صفحه اصلی.
     */
    public function getActiveFeaturedBusinesses(): array
    {
        $sql = "
            SELECT
                b.id,
                b.name,
                b.slug,
                b.description,
                b.address,
                b.cover_image,
                b.logo,
                c.name AS category_name,
                l.name AS location_name,
                parent_location.name AS parent_location_name
            FROM businesses AS b
            INNER JOIN categories AS c
                ON c.id = b.category_id
               AND c.status = 1
            LEFT JOIN locations AS l
                ON l.id = b.location_id
            LEFT JOIN locations AS parent_location
                ON parent_location.id = l.parent_id
            WHERE b.status = 1
              AND b.verification_status = 1
              AND b.deleted_at IS NULL
              AND b.published_at IS NOT NULL
              AND b.published_at <= UTC_TIMESTAMP()
              AND EXISTS (
                  SELECT 1
                  FROM business_promotions AS bp
                  WHERE bp.business_id = b.id
                    AND bp.type = 1
                    AND bp.status = 1
                    AND bp.starts_at <= UTC_TIMESTAMP()
                    AND bp.ends_at >= UTC_TIMESTAMP()
              )
            ORDER BY b.published_at DESC, b.id DESC
            LIMIT 12
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * دریافت آخرین کسب‌وکارهای تأییدشده و منتشرشده.
     * برای تشخیص وجود صفحه بعد، کنترلر یک رکورد بیشتر از اندازه دسته دریافت می‌کند.
     */
    public function getLatestBusinesses(int $limit = 16, int $offset = 0): array
    {
        $limit = max(1, min($limit, 16));
        $offset = max(0, min($offset, 1000000));

        $sql = "
            SELECT
                b.id,
                b.name,
                b.slug,
                b.description,
                b.address,
                b.cover_image,
                b.logo,
                c.name AS category_name,
                l.name AS location_name,
                parent_location.name AS parent_location_name,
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
            LEFT JOIN locations AS l
                ON l.id = b.location_id
               AND l.status = 1
            LEFT JOIN locations AS parent_location
                ON parent_location.id = l.parent_id
               AND parent_location.status = 1
            WHERE b.status = 1
              AND b.verification_status = 1
              AND b.deleted_at IS NULL
              AND b.published_at IS NOT NULL
              AND b.published_at <= UTC_TIMESTAMP()
            ORDER BY b.created_at DESC, b.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ";

        $stmt = Model::$conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
