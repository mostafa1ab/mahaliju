<?php
/**
 * تنظیمات اتصال دیتابیس محلی‌جو.
 * در محیط توسعه، مقادیر پیش‌فرض برای سازگاری با محیط محلی حفظ می‌شوند.
 * در محیط عملیاتی، استفاده از root یا رمز عبور خالی ممنوع است.
 */

$environment = strtolower(trim((string) (getenv('MAHALIJU_ENV') ?: 'development')));
$usernameEnv = getenv('MAHALIJU_DB_USER');
$passwordEnv = getenv('MAHALIJU_DB_PASSWORD');

$username = $usernameEnv !== false ? trim($usernameEnv) : 'root';
$password = $passwordEnv !== false ? $passwordEnv : '';

if ($environment === 'production') {
    if ($username === '' || strtolower($username) === 'root') {
        throw new RuntimeException('در محیط عملیاتی باید کاربر اختصاصی دیتابیس تعریف شود؛ استفاده از root مجاز نیست.');
    }

    if ($password === '') {
        throw new RuntimeException('در محیط عملیاتی، رمز عبور دیتابیس نمی‌تواند خالی باشد.');
    }
}

// زمان‌های PHP و دیتابیس در UTC ذخیره می‌شوند؛ تبدیل به ساعت محلی فقط در نمایش انجام شود.
date_default_timezone_set('UTC');

return [
    'environment' => $environment,
    'timezone' => 'UTC',
    'host' => getenv('MAHALIJU_DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('MAHALIJU_DB_PORT') ?: 3306),
    'database' => getenv('MAHALIJU_DB_NAME') ?: 'mahali_ju',
    'username' => $username,
    'password' => $password,
];
