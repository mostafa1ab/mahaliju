<?php
class error_page extends Controller
{
    /** نمایش صفحه اختصاصی ۴۰۴ برای تمام مسیرهای نامعتبر سایت. */
    public function notFound(): void
    {
        http_response_code(404);
        header('X-Robots-Tag: noindex, nofollow', true);

        $this->view('error/404', [], [
            'title' => 'صفحه پیدا نشد | محلی‌جو',
            'robots' => 'noindex, nofollow',
            'css' => 'error.css',
        ]);
    }
}
