<?php
/**
 * مدیریت یکپارچه تاریخ و ساعت محلی‌جو
 *
 * قرارداد پروژه:
 * - زمان‌های ذخیره‌شده در دیتابیس بر اساس UTC هستند.
 * - ورودی تاریخ و ساعت کاربران و مدیران بر اساس ساعت ایران است.
 * - تاریخ و ساعت قابل مشاهده برای کاربران بر اساس Asia/Tehran است.
 */

final class AppTime
{
    public const STORAGE_TIMEZONE = 'UTC';
    public const USER_TIMEZONE = 'Asia/Tehran';

    private static function utcZone(): DateTimeZone
    {
        return new DateTimeZone(self::STORAGE_TIMEZONE);
    }

    private static function userZone(): DateTimeZone
    {
        return new DateTimeZone(self::USER_TIMEZONE);
    }

    /** زمان فعلی با منطقه زمانی UTC، مناسب ذخیره‌سازی در دیتابیس. */
    public static function nowUtc(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::utcZone());
    }

    /** زمان فعلی با منطقه زمانی ایران، مناسب نمایش یا مقداردهی فرم‌ها. */
    public static function nowIran(): DateTimeImmutable
    {
        return self::nowUtc()->setTimezone(self::userZone());
    }

    /**
     * تبدیل تاریخ و ساعت واردشده بر اساس ساعت ایران به رشته UTC برای دیتابیس.
     * ورودی‌هایی مانند Y-m-d H:i:s و مقدار datetime-local یعنی Y-m-dTH:i پذیرفته می‌شوند.
     */
    public static function iranToUtc(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            $date = new DateTimeImmutable(trim($value), self::userZone());
            $errors = DateTimeImmutable::getLastErrors();

            if (
                is_array($errors) &&
                ($errors['warning_count'] > 0 || $errors['error_count'] > 0)
            ) {
                throw new InvalidArgumentException('تاریخ یا ساعت واردشده معتبر نیست.');
            }

            return $date->setTimezone(self::utcZone())->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            throw new InvalidArgumentException(
                'تاریخ یا ساعت واردشده معتبر نیست.',
                0,
                $e
            );
        }
    }

    /** تبدیل تاریخ ذخیره‌شده بر اساس UTC به شیء تاریخ با ساعت ایران. */
    public static function utcToIran(?string $value): ?DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            $date = new DateTimeImmutable(trim($value), self::utcZone());
            $errors = DateTimeImmutable::getLastErrors();

            if (
                is_array($errors) &&
                ($errors['warning_count'] > 0 || $errors['error_count'] > 0)
            ) {
                throw new InvalidArgumentException('تاریخ ذخیره‌شده معتبر نیست.');
            }

            return $date->setTimezone(self::userZone());
        } catch (Throwable $e) {
            throw new InvalidArgumentException(
                'تاریخ ذخیره‌شده معتبر نیست.',
                0,
                $e
            );
        }
    }

    /** قالب‌بندی تاریخ UTC برای نمایش با تقویم میلادی و ساعت ایران. */
    public static function formatIran(?string $value, string $format = 'Y/m/d H:i'): ?string
    {
        $date = self::utcToIran($value);

        return $date ? $date->format($format) : null;
    }

    /** قالب‌بندی تاریخ UTC برای نمایش با تقویم شمسی و ساعت ایران. */
    public static function formatJalali(
        ?string $value,
        string $format = 'Y/m/d H:i',
        string $digits = 'fa'
    ): ?string {
        $date = self::utcToIran($value);

        if ($date === null) {
            return null;
        }

        require_once __DIR__ . '/jdf/jdf.php';

        // کتابخانه JDF منطقه زمانی پیش‌فرض PHP را تغییر می‌دهد؛ آن را به حالت قبلی برمی‌گردانیم.
        $previousTimezone = date_default_timezone_get();

        try {
            return jdate(
                $format,
                $date->getTimestamp(),
                '',
                self::USER_TIMEZONE,
                $digits
            );
        } finally {
            date_default_timezone_set($previousTimezone);
        }
    }
}

// محاسبات داخلی PHP نیز مانند اتصال دیتابیس بر مبنای UTC انجام می‌شوند.
date_default_timezone_set(AppTime::STORAGE_TIMEZONE);
