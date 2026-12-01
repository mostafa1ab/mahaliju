<?php
/**
 * ثبت ساختار اولیه موجود پروژه در سیستم Migration.
 * این Migration فقط جدول‌های قدیمیِ مفقود را ایجاد می‌کند و ساختار موجود را تغییر نمی‌دهد.
 * تغییرات ساختاری بعدی باید در Migration مستقل و نسخه‌دار انجام شوند.
 */

return static function (PDO $pdo): void {
    require_once dirname(__DIR__, 2) . '/core/model.php';

    // استفاده از همان اتصال مدیریت‌شده توسط Migration Runner.
    $model = new Model($pdo);
    $model->createTables();
};
