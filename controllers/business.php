<?php
class business extends Controller
{
    public function __construct()
    {
        // مدل توسط App پس از ساخت کنترلر بارگذاری می‌شود.
    }

    public function index()
    {
        // درخواست AJAX برای بارگذاری تدریجی فهرست کسب‌وکارها
        if (($_GET['businesses_ajax'] ?? '') === '1') { $this->loadBusinessesAjax(); return; }
        if (isset($_GET['filter_options'])) { $this->loadFilterOptionsAjax(); return; }

        $introContent = null;
        $businessCount = 0;

        try {
            $introContent = $this->model->getBusinessPageIntroContent();
        } catch (Throwable $e) {
            error_log('Business Page Intro Content Error: ' . $e->getMessage());

            // در صورت بروز خطای دریافت، متن پیش‌فرض مانع خالی ماندن بخش می‌شود.
            $introContent = [
                'subtitle' => 'راهنمای کسب‌وکارهای محلی',
                'title' => 'کسب‌وکارهای محلی را در محلی‌جو پیدا کنید',
                'description' => 'در محلی‌جو می‌توانید کسب‌وکارها و خدمات مختلف محلی را پیدا کنید، اطلاعات و راه‌های ارتباطی آن‌ها را بررسی کنید و متناسب با نیاز خود انتخاب بهتری داشته باشید.',
                'icon' => 'bi bi-shop',
            ];
        }

        // در صورت انتخاب دسته‌بندی، تعداد فقط برای همان دسته محاسبه می‌شود.
        // نبودن category_id به معنی نمایش همه کسب‌وکارها است.
        $categoryId = null;
        if (
            isset($_GET['category_id']) &&
            is_scalar($_GET['category_id']) &&
            ctype_digit((string) $_GET['category_id']) &&
            (int) $_GET['category_id'] > 0
        ) {
            $categoryId = (int) $_GET['category_id'];
        }

        try {
            $businessCount = $this->model->getPublishedBusinessCount($categoryId);
        } catch (Throwable $e) {
            error_log('Business Page Published Count Error: ' . $e->getMessage());
        }

        $this->view('business/index', [
            'introContent' => $introContent,
            'businessCount' => $businessCount,
        ]);
    }

    /** دریافت هر بخش از فهرست کسب‌وکارها برای Infinite Scroll. */
    private function loadBusinessesAjax(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');

        $categoryId = null;
        if (isset($_GET['category_id']) && $_GET['category_id'] !== '') {
            $value = $_GET['category_id'];
            if (!is_string($value) || !ctype_digit($value) || (int) $value < 1) {
                $this->sendJson(['success' => false, 'message' => 'شناسه دسته‌بندی نامعتبر است.'], 400);
            }
            $categoryId = (int) $value;
        }

        $offsetValue = $_GET['offset'] ?? '0';
        if (!is_string($offsetValue) || !preg_match('/^(0|[1-9][0-9]{0,6})$/', $offsetValue)) {
            $this->sendJson(['success' => false, 'message' => 'موقعیت درخواست نامعتبر است.'], 400);
        }

        $searchTerm = $_GET['search'] ?? '';
        if (!is_string($searchTerm)) {
            $this->sendJson(['success' => false, 'message' => 'عبارت جستجو نامعتبر است.'], 400);
        }
        $searchTerm = trim($searchTerm);
        preg_match_all('/./us', $searchTerm, $searchCharacters);
        if (count($searchCharacters[0]) > 100) {
            $this->sendJson(['success' => false, 'message' => 'عبارت جستجو نباید بیشتر از ۱۰۰ کاراکتر باشد.'], 400);
        }

        $filters = [];
        foreach (['province_id', 'city_id', 'neighborhood_id', 'category_id'] as $key) {
            $value = $_GET[$key] ?? '';
            if ($value !== '') {
                if (!is_string($value) || !ctype_digit($value) || (int) $value < 1) {
                    $this->sendJson(['success' => false, 'message' => 'مقدار یکی از فیلترها نامعتبر است.'], 400);
                }
                $filters[$key] = (int) $value;
            }
        }
        if (($_GET['category_filter_active'] ?? '') === '1') {
            $filters['category_filter_active'] = true;
            if (!empty($filters['category_id'])) $filters['category_id'] = (int) $filters['category_id'];
        }

        // محدودیت‌های مخفی که از صفحات دیگر به فهرست کسب‌وکارها ارسال می‌شوند.
        $contextFilters = [];
        foreach ([
            'context_category_id' => 'category_id',
            'context_province_id' => 'province_id',
            'context_city_id' => 'city_id',
            'context_neighborhood_id' => 'neighborhood_id',
            'exclude_business_id' => 'exclude_business_id',
        ] as $queryKey => $filterKey) {
            $value = $_GET[$queryKey] ?? '';
            if ($value !== '') {
                if (!is_string($value) || !ctype_digit($value) || (int) $value < 1) {
                    $this->sendJson(['success' => false, 'message' => 'یکی از محدودیت‌های ورودی نامعتبر است.'], 400);
                }
                $contextFilters[$filterKey] = (int) $value;
            }
        }

        $openOnly = $_GET['open_only'] ?? '';
        if ($openOnly !== '' && $openOnly !== '1') {
            $this->sendJson(['success' => false, 'message' => 'مقدار فیلتر وضعیت فعالیت نامعتبر است.'], 400);
        }
        if ($openOnly === '1') $filters['open_only'] = true;

        $sortType = $_GET['sort'] ?? 'newest';
        if (!is_string($sortType) || !in_array($sortType, ['newest', 'oldest', 'rating'], true)) {
            $this->sendJson(['success' => false, 'message' => 'نوع مرتب‌سازی نامعتبر است.'], 400);
        }

        $rating = $_GET['rating'] ?? '';
        if ($rating !== '') {
            if (!is_string($rating) || !in_array($rating, ['1', '2', '3', '4', '5'], true)) {
                $this->sendJson(['success' => false, 'message' => 'امتیاز انتخاب‌شده نامعتبر است.'], 400);
            }
            $filters['rating'] = (int) $rating;
        }

        try {
            $pageSize = 15;
            $rows = $this->model->getPublishedBusinesses(
                $categoryId,
                $pageSize + 1,
                (int) $offsetValue,
                $searchTerm,
                $filters,
                $sortType,
                $contextFilters
            );
            $hasMore = count($rows) > $pageSize;

            $this->sendJson([
                'success' => true,
                'businesses' => array_slice($rows, 0, $pageSize),
                'has_more' => $hasMore,
            ]);
        } catch (Throwable $e) {
            error_log('Business List AJAX Error: ' . $e->getMessage());
            $this->sendJson(['success' => false, 'message' => 'دریافت فهرست کسب‌وکارها با خطا مواجه شد.'], 500);
        }
    }

    /** دریافت گزینه‌های واقعی فیلترها از دیتابیس. */
    private function loadFilterOptionsAjax(): void
    {
        $type = $_GET['filter_options'] ?? '';
        $parentId = null;
        if (isset($_GET['parent_id']) && $_GET['parent_id'] !== '') {
            $value = $_GET['parent_id'];
            if (!is_string($value) || !ctype_digit($value) || (int) $value < 1) {
                $this->sendJson(['success' => false, 'message' => 'شناسه والد نامعتبر است.'], 400);
            }
            $parentId = (int) $value;
        }
        try {
            $data = $this->model->getFilterOptions((string) $type, $parentId);
            $this->sendJson(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            error_log('Business Filter Options Error: ' . $e->getMessage());
            $this->sendJson(['success' => false, 'message' => 'دریافت گزینه‌های فیلتر با خطا مواجه شد.'], 500);
        }
    }

    /** پاسخ JSON یکپارچه برای درخواست‌های AJAX. */
    private function sendJson(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }

}
