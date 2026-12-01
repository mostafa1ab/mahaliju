<?php
$similarBusinesses = $similarBusinesses ?? [];
$similarBusinessesHasMore = !empty($similarBusinessesHasMore);
$similarEscape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$similarCityName = trim((string) ($business['city_location_name'] ?? ''));
$similarCityName = $similarCityName !== '' ? $similarCityName : 'این شهر';
$similarCategoryId = (int) ($business['category_id'] ?? 0);
$similarCityId = (int) ($business['city_location_id'] ?? 0);
$similarBusinessId = (string) ($business['id'] ?? '');
$similarLocationId = (int) ($business['location_id'] ?? 0);
$similarAllUrl = URL2 . 'businesses?category_id=' . rawurlencode((string) $similarCategoryId)
    . '&city_id=' . rawurlencode((string) $similarCityId)
    . '&location_id=' . rawurlencode((string) $similarLocationId)
    . '&similar_to=' . rawurlencode($similarBusinessId);
?>
<section class="similar-businesses-section" id="similar-businesses-section" aria-labelledby="similar-businesses-title">
    <div class="business-section-heading">
        <div class="business-section-heading-icon" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>
                <path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/>
                <path d="M16 13v.01"/><path d="M16 16v.01"/><path d="M16 19v.01"/>
            </svg>
        </div>
        <div class="business-section-heading-content" style="padding: 0 10px;">
            <h2 id="similar-businesses-title">کسب‌وکارهای مشابه</h2>
            <p>کسب‌وکارهای هم‌دسته در <?= $similarEscape($similarCityName) ?>، با اولویت محدوده نزدیک‌تر</p>
        </div>
    </div>

    <div
        class="similar-businesses-grid"
        id="similar-businesses-grid"
        data-api-url="<?= $similarEscape(URL2 . 'business/' . rawurlencode((string) ($business['id'] ?? ''))) ?>"
        data-business-base-url="<?= $similarEscape(URL2 . 'business/') ?>"
        data-base-url="<?= $similarEscape(URL) ?>"
        data-initial-count="<?= count($similarBusinesses) ?>"
        data-has-more="<?= $similarBusinessesHasMore ? '1' : '0' ?>"
    >
        <?php foreach ($similarBusinesses as $similarBusiness): ?>
            <?php
            $similarName = (string) ($similarBusiness['name'] ?? '');
            $similarId = (string) ($similarBusiness['id'] ?? '');
            $similarImagePath = trim((string) ($similarBusiness['image_path'] ?? ''));
            if ($similarImagePath === '') {
                $similarImageUrl = URL . 'assest/banners/baner1.png';
            } elseif (preg_match('/^(https?:)?\/\//i', $similarImagePath) || strpos($similarImagePath, '/') === 0) {
                $similarImageUrl = $similarImagePath;
            } else {
                $similarImageUrl = URL . ltrim($similarImagePath, '/');
            }
            $similarLocationParts = array_filter([
                $similarBusiness['parent_location_name'] ?? '',
                $similarBusiness['location_name'] ?? '',
            ], static function ($value): bool { return trim((string) $value) !== ''; });
            $similarLocationText = trim((string) ($similarBusiness['address'] ?? '')) !== ''
                ? (string) $similarBusiness['address']
                : implode('، ', array_unique($similarLocationParts));
            $similarBusinessUrl = URL2 . 'business/' . rawurlencode($similarId);
            $similarRatingCount = (int) ($similarBusiness['rating_count'] ?? 0);
            $similarRating = (float) ($similarBusiness['rating_average'] ?? 0);
            $similarRatingText = $similarRatingCount > 0
                ? strtr(number_format($similarRating, 1), ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹','.'=>'٫'])
                : 'بدون امتیاز';
            ?>
            <article class="similar-business-card">
                <a href="<?= $similarEscape($similarBusinessUrl) ?>" class="similar-business-image">
                    <img src="<?= $similarEscape($similarImageUrl) ?>" alt="<?= $similarEscape($similarName) ?>" loading="lazy">
                    <span class="similar-business-category"><?= $similarEscape($similarBusiness['category_name'] ?? 'کسب‌وکار محلی') ?></span>
                </a>
                <div class="similar-business-content">
                    <h3><a href="<?= $similarEscape($similarBusinessUrl) ?>"><?= $similarEscape($similarName) ?></a></h3>
                    <div class="similar-business-location">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>
                        </svg>
                        <span><?= $similarEscape($similarLocationText !== '' ? $similarLocationText : 'محدوده ثبت نشده') ?></span>
                    </div>
                    <p class="similar-business-description"><?= $similarEscape($similarBusiness['description'] ?? '') ?></p>
                    <div class="similar-business-footer">
                        <div class="similar-business-rating">
                            <?php if ($similarRatingCount > 0): ?><span class="rating-star">★</span><?php endif; ?>
                            <span><?= $similarEscape($similarRatingText) ?></span>
                        </div>
                        <a href="<?= $similarEscape($similarBusinessUrl) ?>" class="similar-business-link">
                            مشاهده جزئیات
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                        </a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div id="similar-businesses-empty" class="similar-businesses-empty" <?= count($similarBusinesses) > 0 ? 'hidden' : '' ?>>
        هنوز کسب‌وکار مشابهی در این دسته‌بندی و شهر ثبت نشده است.
    </div>
    <div id="similar-businesses-loading" class="similar-businesses-status" hidden>
        <span class="similar-businesses-spinner" aria-hidden="true"></span>
        <span>در حال بارگذاری کسب‌وکارهای مشابه...</span>
    </div>
    <div id="similar-businesses-error" class="similar-businesses-status similar-businesses-error" role="alert" hidden>
        <span>بارگذاری کسب‌وکارهای مشابه با مشکل مواجه شد.</span>
        <button type="button" id="similar-businesses-retry">تلاش مجدد</button>
    </div>
    <div id="similar-businesses-scroll-trigger" class="similar-businesses-scroll-trigger" <?= !$similarBusinessesHasMore ? 'hidden' : '' ?> aria-hidden="true"></div>
    <div id="similar-businesses-bottom" class="similar-businesses-bottom" <?= $similarBusinessesHasMore ? 'hidden' : '' ?>>
        <a href="<?= $similarEscape($similarAllUrl) ?>" class="similar-businesses-more">
            مشاهده همه کسب‌وکارهای مشابه <span>←</span>
        </a>
    </div>
</section>
