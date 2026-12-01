<?php
class App
{
    public $controller = 'index';
    public $method = 'index';
    public $params = [];

    public function __construct()
    {
        if (isset($_GET['url'])) {
            $url = $this->parsUrl($_GET['url']);

            // مسیر فهرست کسب‌وکارها و جزئیات هر کسب‌وکار.
            if (($url[0] ?? '') === 'business') {
                if (count($url) === 1) {
                    // /business : فهرست کسب‌وکارها
                    $this->controller = 'business';
                    $this->method = 'index';
                    $this->params = [];
                } elseif (
                    count($url) === 2 &&
                    preg_match('/^[1-9][0-9]{0,19}$/', (string) $url[1])
                ) {
                    // /business/{id} : جزئیات یک کسب‌وکار
                    $this->controller = 'business_detail';
                    $this->method = 'index';
                    $this->params = [$url[1]];
                } else {
                    $this->showNotFound();
                    return;
                }
            } else {
                $this->controller = $url[0] ?? 'index';
                unset($url[0]);

                if (isset($url[1])) {
                    $this->method = $url[1];
                    unset($url[1]);
                }

                $this->params = array_values($url);
            }
        }

        // جلوگیری از دسترسی به مسیرهای فایل و نام‌های غیرمجاز.
        if (
            !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $this->controller) ||
            !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $this->method)
        ) {
            $this->showNotFound();
            return;
        }

        $controllerUrl = 'controllers/' . $this->controller . '.php';
        $modelUrl = 'model/model_' . $this->controller . '.php';

        // کنترلر یا مدل ناشناخته، مسیر معتبر سایت محسوب نمی‌شود.
        if (!is_file($controllerUrl) || !is_file($modelUrl)) {
            $this->showNotFound();
            return;
        }

        require_once $controllerUrl;

        if (!class_exists($this->controller)) {
            $this->showNotFound();
            return;
        }

        $object = new $this->controller;

        // متد نامعتبر را پیش از راه‌اندازی مدل و اتصال دیتابیس تشخیص می‌دهیم.
        if (!is_callable([$object, $this->method])) {
            $this->showNotFound();
            return;
        }

        $object->model($this->controller);
        call_user_func_array([$object, $this->method], $this->params);
    }

    /**
     * تجزیه مسیر بدون حذف حروف فارسی؛ نام کنترلر و متد در مرحله dispatch
     * به الگوی مجاز محدود می‌شوند.
     */
    public function parsUrl($url)
    {
        $url = trim((string) $url, '/');

        if ($url === '') {
            return ['index'];
        }

        return explode('/', $url);
    }

    /** نمایش یکپارچه صفحه ۴۰۴ بدون بارگذاری مدل یا اتصال دیتابیس. */
    private function showNotFound(): void
    {
        http_response_code(404);
        require_once 'controllers/error_page.php';

        $errorController = new error_page();
        $errorController->notFound();
        exit;
    }
}
