<?php
class business_detail extends Controller
{
    public function __construct()
    {
    }

    /**
     * نمایش صفحه جزئیات یک کسب‌وکار بر اساس شناسه.
     * آدرس: /business/{id}
     */
    public function index($businessId = '')
    {
        // شناسه جدول businesses از نوع BIGINT UNSIGNED است.
        // ورودی به‌صورت رشته نگهداری می‌شود تا محدودیت عدد صحیح PHP باعث خطا نشود.
        if (!is_string($businessId) && !is_int($businessId)) {
            $this->showNotFound();
        }

        $businessId = (string) $businessId;
        if (!preg_match('/^[1-9][0-9]{0,19}$/', $businessId)) {
            $this->showNotFound();
        }

        try {
            $business = $this->model->getPublishedBusinessById($businessId);

            if (!$business) {
                $this->showNotFound();
            }

            // API بارگذاری تدریجی کسب‌وکارهای مشابه.
            if (($_GET['similar_ajax'] ?? '') === '1') {
                $offsetValue = $_GET['similar_offset'] ?? '0';
                if (!is_string($offsetValue) || !preg_match('/^(0|[1-9][0-9]{0,6})$/', $offsetValue)) {
                    $this->sendJson(['success' => false, 'message' => 'درخواست نامعتبر است.'], 400);
                }

                $offset = (int) $offsetValue;
                $rows = $this->model->getSimilarBusinesses(
                    (int) $business['category_id'],
                    (int) ($business['city_location_id'] ?? 0),
                    (int) $business['location_id'],
                    16,
                    $offset
                );
                $hasMore = count($rows) > 15;

                $this->sendJson([
                    'success' => true,
                    'businesses' => array_slice($rows, 0, 15),
                    'has_more' => $hasMore,
                ]);
            }

            $reviewSort = $_GET['review_sort'] ?? 'newest';
            if (!in_array($reviewSort, ['newest', 'highest', 'lowest'], true)) {
                $reviewSort = 'newest';
            }

            // درخواست AJAX فقط داده‌های صفحه بعد نظرات را برمی‌گرداند.
            if (($_GET['reviews_ajax'] ?? '') === '1') {
                $offsetValue = $_GET['review_offset'] ?? '0';
                if (!is_string($offsetValue) || !preg_match('/^(0|[1-9][0-9]{0,6})$/', $offsetValue)) {
                    $this->sendJson(['success' => false, 'message' => 'درخواست نامعتبر است.'], 400);
                }

                $offset = (int) $offsetValue;
                if ($offset < 0) {
                    $this->sendJson(['success' => false, 'message' => 'درخواست نامعتبر است.'], 400);
                }

                $pageSize = 10;
                $rows = $this->model->getBusinessReviews($businessId, $reviewSort, $pageSize + 1, $offset);
                $hasMore = count($rows) > $pageSize;
                $businessReviews = array_slice($rows, 0, $pageSize);
                $businessReviews = $this->prepareBusinessReviews($businessReviews);

                $this->sendJson([
                    'success' => true,
                    'reviews' => $businessReviews,
                    'has_more' => $hasMore,
                ]);
            }

            $businessImages = $this->model->getBusinessImages($businessId);
            $businessWorkingHours = $this->model->getBusinessWorkingHours($businessId);
            $businessFeatures = $this->model->getBusinessFeatures($businessId);
            $businessServices = $this->model->getBusinessServices($businessId);

            // ۱۵ کارت اولیه + یک رکورد اضافه برای تشخیص وجود ادامه فهرست.
            $similarBusinessRows = $this->model->getSimilarBusinesses(
                (int) $business['category_id'],
                (int) ($business['city_location_id'] ?? 0),
                (int) $business['location_id'],
                16,
                0
            );
            $similarBusinessesHasMore = count($similarBusinessRows) > 15;
            $similarBusinesses = array_slice($similarBusinessRows, 0, 15);

            $businessReviewSummary = $this->model->getBusinessReviewSummary($businessId);
            $businessReviews = $this->model->getBusinessReviews($businessId, $reviewSort, 3, 0);
            $businessReviews = $this->prepareBusinessReviews($businessReviews);
            $businessReviewsHasMore = $businessReviewSummary['total_count'] > count($businessReviews);

            $this->view('business_detail/index', [
                'business' => $business,
                'businessImages' => $businessImages,
                'businessWorkingHours' => $businessWorkingHours,
                'businessFeatures' => $businessFeatures,
                'businessServices' => $businessServices,
                'similarBusinesses' => $similarBusinesses,
                'similarBusinessesHasMore' => $similarBusinessesHasMore,
                'businessReviewSummary' => $businessReviewSummary,
                'businessReviews' => $businessReviews,
                'businessReviewsHasMore' => $businessReviewsHasMore,
                'reviewSort' => $reviewSort,
            ]);
        } catch (Throwable $exception) {
            error_log('Business detail page error: ' . $exception->getMessage());
            if (($_GET['reviews_ajax'] ?? '') === '1') {
                $this->sendJson(['success' => false, 'message' => 'دریافت نظرات با خطا مواجه شد. لطفاً دوباره تلاش کنید.'], 500);
            }
            if (($_GET['similar_ajax'] ?? '') === '1') {
                $this->sendJson(['success' => false, 'message' => 'دریافت کسب‌وکارهای مشابه با خطا مواجه شد. لطفاً دوباره تلاش کنید.'], 500);
            }
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>خطا</title><body><p>در حال حاضر امکان نمایش این صفحه وجود ندارد. لطفاً دوباره تلاش کنید.</p></body></html>';
            exit;
        }
    }

    /** آماده‌سازی نام نمایشی، حرف آواتار و زمان نسبی نظرات. */
    private function prepareBusinessReviews(array $reviews): array
    {
        $nowUtc = AppTime::nowUtc()->getTimestamp();

        foreach ($reviews as &$review) {
            $authorName = trim((string) ($review['author_name'] ?? ''));
            if ($authorName === '') {
                $authorName = 'کاربر محلی‌جو';
            }

            $review['author_name'] = $authorName;
            $review['rating'] = (int) ($review['rating'] ?? 0);
            preg_match('/^\\X/u', $authorName, $initialMatch);
            $review['author_initial'] = $initialMatch[0] ?? 'ک';
            $review['created_at_label'] = $this->formatRelativeReviewDate(
                (string) ($review['created_at'] ?? ''),
                $nowUtc
            );
            unset($review['created_at']);
        }
        unset($review);

        return $reviews;
    }

    /** ارسال پاسخ JSON برای درخواست‌های AJAX. */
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

    /** نمایش زمان نسبی نظر با توجه به UTC ذخیره‌شده در دیتابیس. */
    private function formatRelativeReviewDate(string $createdAt, int $nowUtc): string
    {
        try {
            $createdTimestamp = (new DateTimeImmutable(
                $createdAt,
                new DateTimeZone(AppTime::STORAGE_TIMEZONE)
            ))->getTimestamp();
        } catch (Throwable $exception) {
            return 'تاریخ نامشخص';
        }

        $seconds = max(0, $nowUtc - $createdTimestamp);
        if ($seconds < 60) {
            return 'لحظاتی پیش';
        }

        if ($seconds < 3600) {
            $value = (int) floor($seconds / 60);
            $label = 'دقیقه';
        } elseif ($seconds < 86400) {
            $value = (int) floor($seconds / 3600);
            $label = 'ساعت';
        } elseif ($seconds < 604800) {
            $value = (int) floor($seconds / 86400);
            $label = 'روز';
        } elseif ($seconds < 2592000) {
            $value = (int) floor($seconds / 604800);
            $label = 'هفته';
        } elseif ($seconds < 31536000) {
            $value = (int) floor($seconds / 2592000);
            $label = 'ماه';
        } else {
            $value = (int) floor($seconds / 31536000);
            $label = 'سال';
        }

        $persianDigits = strtr((string) $value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);

        return $persianDigits . ' ' . $label . ' پیش';
    }

    private function showNotFound(): void
    {
        require_once __DIR__ . '/error_page.php';

        $errorController = new error_page();
        $errorController->notFound();
        exit;
    }
}
