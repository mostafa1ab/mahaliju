<?php
class index extends Controller
{
    public function __construct()
    {
    }

    public function index()
    {
        $banners = $this->model->getActiveBanners();
        $categories = $this->model->getActiveParentCategories();
        $featuredBusinesses = $this->model->getActiveFeaturedBusinesses();
        $introContent = $this->model->getHomepageIntroContent();
        $latestServiceRequests = $this->model->getLatestOpenServiceRequests(12);

        // ۱۵ کارت در بارگذاری اولیه + یک رکورد اضافه برای تشخیص وجود ادامه.
        $latestBusinessRows = $this->model->getLatestBusinesses(16, 0);
        $latestBusinessesHasMore = count($latestBusinessRows) > 15;
        $latestBusinesses = array_slice($latestBusinessRows, 0, 15);

        $this->view('index/index', [
            'banners' => $banners,
            'categories' => $categories,
            'featuredBusinesses' => $featuredBusinesses,
            'introContent' => $introContent,
            'latestServiceRequests' => $latestServiceRequests,
            'latestBusinesses' => $latestBusinesses,
            'latestBusinessesHasMore' => $latestBusinessesHasMore,
        ]);
    }

    /**
     * API بارگذاری تدریجی کسب‌وکارهای صفحه اصلی.
     * آدرس: /index/latestBusinesses?offset=15
     */
    public function latestBusinesses()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $offsetValue = $_GET['offset'] ?? '0';
        if (!is_string($offsetValue) || !preg_match('/^\d{1,7}$/', $offsetValue)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'درخواست نامعتبر است.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $offset = min((int) $offsetValue, 1000000);

        try {
            // ۱۶ رکورد می‌گیریم تا مشخص شود پس از ۱۵ مورد، داده دیگری وجود دارد یا نه.
            $rows = $this->model->getLatestBusinesses(16, $offset);
            $hasMore = count($rows) > 15;
            $businesses = array_slice($rows, 0, 15);

            echo json_encode([
                'success' => true,
                'businesses' => $businesses,
                'has_more' => $hasMore,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $exception) {
            error_log('Latest businesses API error: ' . $exception->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'دریافت کسب‌وکارها با خطا مواجه شد. دوباره تلاش کنید.',
            ], JSON_UNESCAPED_UNICODE);
        }

        exit;
    }
}
