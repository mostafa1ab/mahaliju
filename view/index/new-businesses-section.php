<?php
$latestBusinesses = $data['latestBusinesses'] ?? [];
$latestBusinessesHasMore = !empty($data['latestBusinessesHasMore']);
$escapeHtml = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<section class="new-businesses-section" id="latest-businesses-section" aria-labelledby="latest-businesses-title">
    <div class="container">
        <div class="new-businesses-header">
            <div class="new-businesses-heading">
                <span class="new-businesses-label">جدیدترین اعضا</span>
                <h2 id="latest-businesses-title">آخرین کسب‌وکارهای ثبت‌شده</h2>
                <p>با کسب‌وکارهایی که به‌تازگی در محلی‌جو ثبت و تأیید شده‌اند آشنا شوید.</p>
            </div>

            <a href="<?= URL2 ?>businesses?sort=latest" class="new-businesses-more">
                مشاهده همه کسب‌وکارها
                <span>←</span>
            </a>
        </div>

        <div
            class="new-businesses-grid"
            id="new-businesses-grid"
            data-api-url="<?= URL2 ?>index/latestBusinesses"
            data-business-base-url="<?= URL2 ?>business/"
            data-base-url="<?= URL ?>"
            data-initial-count="<?= count($latestBusinesses) ?>"
            data-has-more="<?= $latestBusinessesHasMore ? '1' : '0' ?>"
        >
            <?php foreach ($latestBusinesses as $business): ?>
                <?php
                $businessName = (string) ($business['name'] ?? '');
                $businessId = (string) ($business['id'] ?? '');
                $imagePath = trim((string) ($business['image_path'] ?? ''));
                if ($imagePath === '') {
                    $imageUrl = URL . 'assest/banners/baner1.png';
                } elseif (preg_match('/^(https?:)?\/\//i', $imagePath) || str_starts_with($imagePath, '/')) {
                    $imageUrl = $imagePath;
                } else {
                    $imageUrl = URL . ltrim($imagePath, '/');
                }
                $locationParts = array_filter([
                    $business['parent_location_name'] ?? '',
                    $business['location_name'] ?? '',
                ], static fn($value) => trim((string) $value) !== '');
                $locationText = trim((string) ($business['address'] ?? '')) !== ''
                    ? (string) $business['address']
                    : implode('، ', array_unique($locationParts));
                $businessUrl = URL2 . 'business/' . rawurlencode($businessId);
                ?>
                <article class="new-business-card">
                    <a href="<?= $escapeHtml($businessUrl) ?>" class="new-business-image">
                        <img
                            src="<?= $escapeHtml($imageUrl) ?>"
                            alt="<?= $escapeHtml($businessName) ?>"
                            loading="lazy"
                        >
                    </a>

                    <div class="new-business-info">
                        <span class="new-business-category"><?= $escapeHtml($business['category_name'] ?? 'کسب‌وکار محلی') ?></span>

                        <h3>
                            <a href="<?= $escapeHtml($businessUrl) ?>"><?= $escapeHtml($businessName) ?></a>
                        </h3>

                        <p><?= $escapeHtml($business['description'] ?? '') ?></p>

                        <div class="new-business-location">
                            <span>📍</span>
                            <span><?= $escapeHtml($locationText !== '' ? $locationText : 'محدوده ثبت نشده') ?></span>
                        </div>

                        <div class="new-business-footer">
                            <a href="<?= $escapeHtml($businessUrl) ?>">
                                مشاهده کسب‌وکار
                                <span>←</span>
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div id="new-businesses-empty" class="requests-empty-state" <?= count($latestBusinesses) > 0 ? 'hidden' : '' ?>>
            <span class="requests-empty-icon">⌕</span>
            <h3>هنوز کسب‌وکار تأییدشده‌ای برای نمایش وجود ندارد</h3>
            <p>کسب‌وکارها پس از تأیید و انتشار توسط مدیر سایت در این بخش نمایش داده می‌شوند.</p>
        </div>

        <div id="new-businesses-loading" class="new-businesses-status" hidden>
            <span class="new-businesses-spinner" aria-hidden="true"></span>
            <span>در حال بارگذاری کسب‌وکارها...</span>
        </div>

        <div id="new-businesses-error" class="new-businesses-status new-businesses-error" role="alert" hidden>
            <span>بارگذاری کسب‌وکارها با مشکل مواجه شد.</span>
            <button type="button" id="new-businesses-retry">تلاش مجدد</button>
        </div>

        <div id="new-businesses-scroll-trigger" class="new-businesses-scroll-trigger" <?= !$latestBusinessesHasMore ? 'hidden' : '' ?> aria-hidden="true"></div>

        <div id="new-businesses-bottom" class="new-businesses-bottom" <?= $latestBusinessesHasMore ? 'hidden' : '' ?>>
            <a href="<?= URL2 ?>businesses?sort=latest" class="new-businesses-more">
                مشاهده همه کسب‌وکارها
                <span>←</span>
            </a>
        </div>
    </div>
</section>
