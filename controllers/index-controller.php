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
        $latestBusinesses = $this->model->getLatestPublishedBusinesses(3, 0);

        $this->view('index/index', [
            'banners' => $banners,
            'categories' => $categories,
            'featuredBusinesses' => $featuredBusinesses,
            'introContent' => $introContent,
            'latestServiceRequests' => $latestServiceRequests,
            'latestBusinesses' => $latestBusinesses,
        ]);
    }

    /**
     * API داخلی صفحه اصلی برای بارگذاری تدریجی کسب‌وکارها.
     * نمونه: /index/loadMoreBusinesses?offset=3
     */
    public function loadMoreBusinesses(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'روش درخواست نامعتبر است.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $offset = filter_input(INPUT_GET, 'offset', FILTER_VALIDATE_INT);
        if ($offset === false || $offset === null || $offset < 0) {
            $offset = 0;
        }

        try {
            $businesses = $this->model->getLatestPublishedBusinesses(3, $offset);

            echo json_encode([
                'success' => true,
                'businesses' => $businesses,
                'has_more' => count($businesses) === 3,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $e) {
            error_log('Homepage businesses loading error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'بارگذاری کسب‌وکارها با خطا مواجه شد.',
            ], JSON_UNESCAPED_UNICODE);
        }

        exit;
    }

}
