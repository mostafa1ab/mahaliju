<?php
class requests extends Controller
{
    public function index()
    {
        if (($_GET['requests_ajax'] ?? '') === '1') {
            $this->loadRequestsAjax();
            return;
        }

        $heroContent = $this->model->getRequestsPageHeroContent();
        $requestCount = $this->model->getOpenServiceRequestsCount();

        $this->view('requests/index', [
            'heroContent' => $heroContent,
            'requestCount' => $requestCount,
        ]);
    }

    /** دریافت هر بسته ۱۵تایی از درخواست‌های عمومی. */
    private function loadRequestsAjax(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');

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
        foreach (['category', 'subcategory', 'province', 'city'] as $key) {
            $value = $_GET[$key] ?? '';
            if ($value !== '') {
                if (!is_string($value) || mb_strlen($value, 'UTF-8') > 180) {
                    $this->sendJson(['success' => false, 'message' => 'مقدار یکی از فیلترها نامعتبر است.'], 400);
                }
                $filters[$key] = trim($value);
            }
        }

        $budget = $_GET['budget'] ?? '';
        if (!is_string($budget) || !in_array($budget, ['', 'has', 'none', 'unknown'], true)) {
            $this->sendJson(['success' => false, 'message' => 'فیلتر بودجه نامعتبر است.'], 400);
        }
        if ($budget !== '') $filters['budget'] = $budget;

        $sortType = $_GET['sort'] ?? 'newest';
        if (!is_string($sortType) || !in_array($sortType, ['newest', 'oldest', 'offers'], true)) {
            $this->sendJson(['success' => false, 'message' => 'نوع مرتب‌سازی نامعتبر است.'], 400);
        }

        try {
            $pageSize = 15;
            $rows = $this->model->getPublishedServiceRequests(
                $pageSize + 1,
                (int) $offsetValue,
                $searchTerm,
                $filters,
                $sortType
            );

            $hasMore = count($rows) > $pageSize;
            $this->sendJson([
                'success' => true,
                'requests' => array_slice($rows, 0, $pageSize),
                'has_more' => $hasMore,
            ]);
        } catch (Throwable $e) {
            error_log('Service Requests AJAX Error: ' . $e->getMessage());
            $this->sendJson(['success' => false, 'message' => 'دریافت فهرست درخواست‌ها با خطا مواجه شد.'], 500);
        }
    }

    private function sendJson(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
