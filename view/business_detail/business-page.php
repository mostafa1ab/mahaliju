<section class="business-page">
    <div class="container">

        <?php
        $escapeBusinessHero = static function ($value): string {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };

        $businessName = trim((string) ($business['name'] ?? ''));
        $categoryName = trim((string) ($business['category_name'] ?? ''));
        $categorySlug = trim((string) ($business['category_slug'] ?? ''));
        $parentCategoryId = (int) ($business['parent_category_id'] ?? 0);
        $parentCategoryName = trim((string) ($business['parent_category_name'] ?? ''));
        $categoryId = (int) ($business['category_id'] ?? 0);
        $parentCategorySlug = trim((string) ($business['parent_category_slug'] ?? ''));
        $locationName = trim((string) ($business['location_name'] ?? ''));
        $parentLocationName = trim((string) ($business['parent_location_name'] ?? ''));
        $businessAddress = trim((string) ($business['address'] ?? ''));
        $businessPhone = trim((string) ($business['phone'] ?? ''));
        $businessMobile = trim((string) ($business['mobile'] ?? ''));
        $businessContactNumber = $businessPhone !== '' ? $businessPhone : $businessMobile;
        $businessLogo = trim((string) ($business['business_logo'] ?? ''));
        if ($businessLogo !== '') {
            if (preg_match('~^https?://~i', $businessLogo)) {
                $businessLogoUrl = $businessLogo;
            } elseif (strpos($businessLogo, '/') === 0) {
                $businessLogoUrl = $businessLogo;
            } else {
                $businessLogoUrl = URL . ltrim($businessLogo, '/');
            }
        } else {
            $businessLogoUrl = URL . 'logo/logo.png';
        }
        $businessLatitude = trim((string) ($business['latitude'] ?? ''));
        $businessLongitude = trim((string) ($business['longitude'] ?? ''));

        $locationParts = array_values(array_filter(
            [$parentLocationName, $locationName],
            static fn($part) => $part !== ''
        ));
        $businessLocation = implode('، ', array_unique($locationParts));

        $fullAddressParts = array_values(array_filter(
            [$businessLocation, $businessAddress],
            static fn($part) => $part !== ''
        ));
        $fullBusinessAddress = implode('، ', array_unique($fullAddressParts));

        if ($businessLatitude !== '' && $businessLongitude !== '' &&
            is_numeric($businessLatitude) && is_numeric($businessLongitude)) {
            $mapQuery = $businessLatitude . ',' . $businessLongitude;
        } else {
            $mapQuery = $fullBusinessAddress !== '' ? $fullBusinessAddress : $businessName;
        }
        $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapQuery);
        ?>

        <!-- مسیر راهنمای صفحه -->
        <nav class="business-breadcrumb" aria-label="مسیر صفحه">
            <ol>
                <li><a href="<?= Link ?>">صفحه اصلی</a></li>
                <li><a href="<?= Link ?>business">کسب‌وکارها</a></li>

                <?php if ($parentCategoryName !== ''): ?>
                    <li>
                        <?php if ($parentCategoryId > 0): ?>
                            <a href="<?= Link ?>business?context_category_id=<?= $parentCategoryId ?>"><?= $escapeBusinessHero($parentCategoryName) ?></a>
                        <?php else: ?>
                            <?= $escapeBusinessHero($parentCategoryName) ?>
                        <?php endif; ?>
                    </li>
                <?php endif; ?>

                <?php if ($categoryName !== ''): ?>
                    <li>
                        <?php if ($categoryId > 0): ?>
                            <a href="<?= Link ?>business?context_category_id=<?= $categoryId ?>"><?= $escapeBusinessHero($categoryName) ?></a>
                        <?php else: ?>
                            <?= $escapeBusinessHero($categoryName) ?>
                        <?php endif; ?>
                    </li>
                <?php endif; ?>

                <li aria-current="page"><?= $escapeBusinessHero($businessName !== '' ? $businessName : 'جزئیات کسب‌وکار') ?></li>
            </ol>
        </nav>

        <!-- معرفی کسب‌وکار -->
        <article class="business-hero">

            <div class="business-hero-main">

                <div class="business-logo">
                    <?php if ($businessLogo !== ''): ?>
                        <img
                            src="<?= $escapeBusinessHero($businessLogoUrl) ?>"
                            alt="<?= $escapeBusinessHero('لوگوی ' . $businessName) ?>"
                            width="120"
                            height="120"
                            fetchpriority="high"
                        >
                    <?php else: ?>
                        <img
                            src="<?= $escapeBusinessHero($businessLogoUrl) ?>"
                            alt="<?= $escapeBusinessHero('لوگوی پیش‌فرض محلی‌جو') ?>"
                            width="120"
                            height="120"
                        >
                    <?php endif; ?>
                </div>

                <div class="business-info">
                    <div class="business-title-row">
                        <h1><?= $escapeBusinessHero($businessName !== '' ? $businessName : 'کسب‌وکار') ?></h1>
                    </div>

                    <?php if ($categoryName !== ''): ?>
                        <?php if ($categorySlug !== ''): ?>
                            <a href="<?= Link ?>categories/<?= rawurlencode($categorySlug) ?>" class="business-category">
                                <?= $escapeBusinessHero($categoryName) ?>
                            </a>
                        <?php else: ?>
                            <span class="business-category"><?= $escapeBusinessHero($categoryName) ?></span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($businessLocation !== ''): ?>
                        <div class="business-location">
                            <span>
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/>
                                    <circle cx="12" cy="9" r="2.5"/>
                                </svg>
                                <?= $escapeBusinessHero($businessLocation) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <div class="business-hero-sidebar">

                <div class="business-actions">

                    <?php if ($businessContactNumber !== ''): ?>
                        <a href="tel:<?= $escapeBusinessHero(preg_replace('/[^0-9+]/', '', $businessContactNumber)) ?>"
                           class="business-action-btn call-btn">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2Z"/>
                            </svg>
                            تماس با کسب‌وکار
                        </a>
                    <?php endif; ?>

                    <?php if ($mapQuery !== ''): ?>
                        <a href="<?= $escapeBusinessHero($mapUrl) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="business-action-btn direction-btn">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m3 11 18-8-8 18-2-8-8-2Z"/>
                                <path d="m11 13 4-4"/>
                            </svg>
                            مسیریابی
                        </a>
                    <?php endif; ?>

                    <button type="button"
                            class="business-action-btn share-btn"
                            id="shareBusiness">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="18" cy="5" r="3"/>
                            <circle cx="6" cy="12" r="3"/>
                            <circle cx="18" cy="19" r="3"/>
                            <path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4"/>
                        </svg>
                        اشتراک‌گذاری
                    </button>

                    <button type="button"
                            class="business-action-btn report-btn"
                            id="reportBusiness"
                            aria-haspopup="dialog"
                            aria-controls="businessReportModal">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M4 21V5m0 0c5-4 10 4 16 0v11c-6 4-11-4-16 0"/>
                        </svg>
                        گزارش این کسب‌وکار
                    </button>

                </div>

                <?php if ($fullBusinessAddress !== ''): ?>
                    <div class="business-full-address">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/>
                            <circle cx="12" cy="9" r="2.5"/>
                        </svg>
                        <span><?= $escapeBusinessHero($fullBusinessAddress) ?></span>
                    </div>
                <?php endif; ?>

            </div>

        </article>

    </div>
</section>
