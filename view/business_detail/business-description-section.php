<?php
$businessName = trim((string) ($business['name'] ?? ''));
$businessDescription = trim((string) ($business['description'] ?? ''));
$businessFeatures = is_array($businessFeatures ?? null) ? $businessFeatures : [];
$businessServices = is_array($businessServices ?? null) ? $businessServices : [];

$businessFeatures = array_values(array_filter(
    array_map(static fn($title): string => trim((string) $title), $businessFeatures),
    static fn(string $title): bool => $title !== ''
));
$businessServices = array_values(array_filter(
    array_map(static fn($title): string => trim((string) $title), $businessServices),
    static fn(string $title): bool => $title !== ''
));
?>
<section class="business-description-section"
         aria-labelledby="business-description-title">

    <div class="business-section-heading">
        <div class="section-title-content">
            <span class="section-title-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg"
                     width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round"
                     stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>
                    <path d="M8 7h8"/>
                    <path d="M8 11h8"/>
                </svg>
            </span>

            <div>
                <h2 id="business-description-title">معرفی و توضیحات کسب‌وکار</h2>
                <p>با این مجموعه بیشتر آشنا شوید</p>
            </div>
        </div>
    </div>

    <article class="business-description-card">
        <div class="business-description-content">
            <h3><?= $businessName !== '' ? 'درباره ' . htmlspecialchars($businessName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : 'درباره این کسب‌وکار' ?></h3>

            <div class="business-description-text-wrap">
                <?php if ($businessDescription !== ''): ?>
                    <p class="business-description-text is-collapsed"
                       id="businessDescriptionText"><?= nl2br(htmlspecialchars($businessDescription, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false) ?></p>

                    <button type="button"
                            class="business-description-toggle"
                            id="businessDescriptionToggle"
                            aria-controls="businessDescriptionText"
                            aria-expanded="false">
                        <span class="read-more-text">مشاهده بیشتر</span>
                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="17" height="17" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                <?php else: ?>
                    <p class="business-description-empty">توضیحاتی برای این کسب‌وکار ثبت نشده است.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($businessFeatures): ?>
            <div class="business-features">
                <h3>ویژگی‌ها و امکانات</h3>
                <ul class="business-feature-list">
                    <?php foreach ($businessFeatures as $feature): ?>
                        <li>
                            <span class="feature-check" aria-hidden="true">✓</span>
                            <?= htmlspecialchars($feature, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($businessServices): ?>
            <div class="business-services">
                <h3>خدمات و محصولات</h3>
                <ul class="business-service-list">
                    <?php foreach ($businessServices as $service): ?>
                        <li><?= htmlspecialchars($service, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </article>
</section>
