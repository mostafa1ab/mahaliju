<?php
class Controller
{
    function __construct()
    {
    }

    function view($viewUrl, $data = [], $meta = [], $noIncludeHeader = 0, $noIncludeFooter = 0)
    {
        // تبدیل داده‌های ارسالی کنترلر به متغیرهای قابل استفاده در View
        if (is_array($data)) {
            extract($data, EXTR_SKIP);
        }

        if ($noIncludeHeader == 0) {
            require('header.php');
        }

        require('view/' . $viewUrl . '.php');

        if ($noIncludeFooter == 0) {
            require('footer.php');
        }
    }

    function model($modelUrl)
    {
        require_once('model/model_' . $modelUrl . '.php');

        $classname = 'model_' . $modelUrl;

        $this->model = new $classname;
    }
}