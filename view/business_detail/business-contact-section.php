<?php
$escapeContact = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$business = is_array($business ?? null) ? $business : [];
$businessWorkingHours = is_array($businessWorkingHours ?? null) ? $businessWorkingHours : [];

$contactPhones = [];
foreach (['phone', 'mobile'] as $phoneField) {
    $phoneValue = trim((string) ($business[$phoneField] ?? ''));
    if ($phoneValue !== '' && !in_array($phoneValue, $contactPhones, true)) {
        $contactPhones[] = $phoneValue;
    }
}

$workingDayNames = [
    0 => 'شنبه',
    1 => 'یکشنبه',
    2 => 'دوشنبه',
    3 => 'سه‌شنبه',
    4 => 'چهارشنبه',
    5 => 'پنجشنبه',
    6 => 'جمعه',
];

$workingHoursByDay = [];
foreach ($businessWorkingHours as $workingHour) {
    $dayNumber = (int) ($workingHour['day_of_week'] ?? -1);
    if (array_key_exists($dayNumber, $workingDayNames)) {
        $workingHoursByDay[$dayNumber] = $workingHour;
    }
}

$formatWorkingTime = static function ($time): string {
    $time = trim((string) $time);
    if ($time === '' || !preg_match('/^(\d{2}):(\d{2})(?::\d{2})?$/', $time, $matches)) {
        return '';
    }

    return $matches[1] . ':' . $matches[2];
};

$website = trim((string) ($business['website'] ?? ''));
$websiteUrl = '';
if ($website !== '') {
    $websiteCandidate = preg_match('~^https?://~i', $website) ? $website : 'https://' . $website;
    if (filter_var($websiteCandidate, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($websiteCandidate, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        $websiteUrl = $websiteCandidate;
    }
}
?>
<section class="business-contact-section">

    <div class="business-section-heading">
        <div class="section-title-content">
            <span class="section-title-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.8a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.84.58 2.8.7A2 2 0 0 1 22 16.92z"/>
                </svg>
            </span>
            <div>
                <h2>اطلاعات تماس و ساعات کاری</h2>
                <p>راه‌های ارتباطی و زمان فعالیت <?= $escapeContact($business['name'] ?? 'این کسب‌وکار') ?></p>
            </div>
        </div>
    </div>

    <div class="business-contact-card">
        <div class="business-contact-grid">

            <div class="contact-item contact-phones">
                <h3><span class="contact-icon">☎</span> شماره‌های تماس</h3>
                <div class="contact-links">
                    <?php if ($contactPhones): ?>
                        <?php foreach ($contactPhones as $phone): ?>
                            <?php $telValue = preg_replace('/[^0-9+]/', '', $phone); ?>
                            <?php if ($telValue !== ''): ?>
                                <a href="tel:<?= $escapeContact($telValue) ?>" class="contact-link">
                                    <span dir="ltr"> <?= $escapeContact($phone) ?> </span>
                                    <span class="contact-link-label">تماس</span>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="contact-empty">شماره تماسی ثبت نشده است.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="contact-item contact-hours">
                <h3><span class="contact-icon">◷</span> ساعات کاری</h3>
                <div class="working-hours">
                    <?php if ($workingHoursByDay): ?>
                        <?php foreach ($workingDayNames as $dayNumber => $dayName): ?>
                            <?php $dayHours = $workingHoursByDay[$dayNumber] ?? null; ?>
                            <div class="working-day">
                                <span><?= $escapeContact($dayName) ?></span>
                                <?php if (!$dayHours): ?>
                                    <span class="closed-day">ثبت نشده</span>
                                <?php elseif ((int) ($dayHours['is_closed'] ?? 0) === 1): ?>
                                    <span class="closed-day">تعطیل</span>
                                <?php else: ?>
                                    <?php
                                    $timeRanges = [];
                                    $firstOpen = $formatWorkingTime($dayHours['first_open'] ?? '');
                                    $firstClose = $formatWorkingTime($dayHours['first_close'] ?? '');
                                    $secondOpen = $formatWorkingTime($dayHours['second_open'] ?? '');
                                    $secondClose = $formatWorkingTime($dayHours['second_close'] ?? '');
                                    if ($firstOpen !== '' && $firstClose !== '') {
                                        $timeRanges[] = $firstOpen . ' تا ' . $firstClose;
                                    }
                                    if ($secondOpen !== '' && $secondClose !== '') {
                                        $timeRanges[] = $secondOpen . ' تا ' . $secondClose;
                                    }
                                    ?>
                                    <span><?= $timeRanges ? $escapeContact(implode(' / ', $timeRanges)) : 'ثبت نشده' ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="contact-empty">ساعات کاری ثبت نشده است.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="contact-item contact-social">
                <h3><span class="contact-icon">◎</span> وب‌سایت کسب‌وکار</h3>
                <div class="social-links">
                    <?php if ($websiteUrl !== ''): ?>
                        <a href="<?= $escapeContact($websiteUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-link">
                            <span class="social-symbol">WEB</span>
                            <span>مشاهده وب‌سایت</span>
                        </a>
                    <?php else: ?>
                        <p class="contact-empty">وب‌سایتی ثبت نشده است.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>
