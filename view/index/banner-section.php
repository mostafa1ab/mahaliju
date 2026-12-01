<?php


$banners = $data['banners'] ?? [];

if (empty($banners)) {
    return;
}

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$imageUrl = static function ($path): string {
    $path = trim((string) $path);

    if ($path === '') {
        return '';
    }

    // مسیرهای ذخیره‌شده در دیتابیس نسبت به پوشه public هستند.
    $path = preg_replace('#^/?public/#', '', $path);

    return URL . ltrim($path, '/');
};

$validTargetUrl = static function ($url): string {
    $url = trim((string) $url);

    if ($url === '') {
        return '';
    }

    // فقط آدرس نسبی یا لینک HTTP/HTTPS مجاز است.
    if ((isset($url[0]) && $url[0] === '/') || preg_match('#^https?://#i', $url)) {
        return $url;
    }

    return '';
};
?>
<section class="banner-section container" aria-label="تبلیغات ویژه">
    <div id="bannerCarousel"
         class="carousel slide"
         data-bs-ride="carousel"
         data-bs-interval="5000"
         data-bs-pause="hover">

        <?php if (count($banners) > 1): ?>
            <div class="carousel-indicators">
                <?php foreach ($banners as $index => $banner): ?>
                    <button type="button"
                            data-bs-target="#bannerCarousel"
                            data-bs-slide-to="<?= $index ?>"
                            class="<?= $index === 0 ? 'active' : '' ?>"
                            <?= $index === 0 ? 'aria-current="true"' : '' ?>
                            aria-label="تبلیغ <?= $index + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="carousel-inner">
            <?php foreach ($banners as $index => $banner): ?>
                <?php
                $desktopImage = $imageUrl($banner['image_desktop'] ?? '');
                $mobileImage = $imageUrl($banner['image_mobile'] ?? '');
                $targetUrl = $validTargetUrl($banner['target_url'] ?? '');
                $altText = trim((string) ($banner['alt_text'] ?? ''));

                if ($altText === '') {
                    $altText = (string) ($banner['title'] ?? 'بنر تبلیغاتی محلی‌جو');
                }
                ?>
                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                    <div class="banner-content">
                        <div class="banner-text">
                            <?php if (!empty($banner['title'])): ?>
                                <h2><?= $escape($banner['title']) ?></h2>
                            <?php endif; ?>

                            <?php if (!empty($banner['description'])): ?>
                                <p><?= $escape($banner['description']) ?></p>
                            <?php endif; ?>

                            <?php if ($targetUrl !== ''): ?>
                                <a href="<?= $escape($targetUrl) ?>" class="banner-btn">
                                    مشاهده بیشتر
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($desktopImage !== ''): ?>
                            <picture>
                                <?php if ($mobileImage !== ''): ?>
                                    <source media="(max-width: 767.98px)"
                                            srcset="<?= $escape($mobileImage) ?>">
                                <?php endif; ?>
                                <img src="<?= $escape($desktopImage) ?>"
                                     alt="<?= $escape($altText) ?>"
                                     loading="<?= $index === 0 ? 'eager' : 'lazy' ?>">
                            </picture>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($banners) > 1): ?>
            <button class="carousel-control-prev"
                    type="button"
                    data-bs-target="#bannerCarousel"
                    data-bs-slide="prev"
                    aria-label="تبلیغ قبلی">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
            </button>

            <button class="carousel-control-next"
                    type="button"
                    data-bs-target="#bannerCarousel"
                    data-bs-slide="next"
                    aria-label="تبلیغ بعدی">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m9 18 6-6-6-6"/>
                </svg>
            </button>
        <?php endif; ?>
    </div>
</section>
