<?php
$introContent = $data['introContent'] ?? [];
$introTitle = (string) ($introContent['title'] ?? 'محلی‌جو؛ راهنمای پیدا کردن کسب‌وکارها و خدمات محلی');
$introDescription = (string) ($introContent['description'] ?? 'محلی‌جو بستری برای معرفی و پیدا کردن کسب‌وکارهای محلی است.');
?>

<section class="intro-section container" aria-labelledby="intro-title">

    <div class="intro-wrapper">

        <!-- Introduction Content -->
        <div class="intro-content">

            <span class="intro-label">
                راهنمای کسب‌وکارهای محلی
            </span>

            <h1 id="intro-title">
                <?= htmlspecialchars($introTitle, ENT_QUOTES, 'UTF-8') ?>
            </h1>

            <p class="intro-description">
                <?= nl2br(htmlspecialchars($introDescription, ENT_QUOTES, 'UTF-8')) ?>
            </p>

            <div class="intro-actions">

                <a href="<?= Link ?>businesses" class="intro-primary-btn">
                    مشاهده کسب‌وکارها
                </a>

                <a href="<?= Link ?>categories" class="intro-secondary-btn">
                    مشاهده دسته‌بندی‌ها
                </a>

            </div>

        </div>


        <!-- Visual Illustration -->
        <div class="intro-visual" aria-hidden="true">

            <div class="visual-circle circle-one"></div>
            <div class="visual-circle circle-two"></div>

            <div class="visual-card">

                <div class="visual-card-header">
                    <span class="visual-pin">⌖</span>
                    <span>دسته‌بندی کسب‌وکارها</span>
                </div>

                <div class="visual-categories">

                    <div class="visual-category">
                        <span>🍽️</span>
                        <small>رستوران</small>
                    </div>

                    <div class="visual-category">
                        <span>🛍️</span>
                        <small>فروشگاه</small>
                    </div>

                    <div class="visual-category">
                        <span>🔧</span>
                        <small>خدمات فنی</small>
                    </div>

                    <div class="visual-category">
                        <span>💇</span>
                        <small>زیبایی</small>
                    </div>

                </div>

                <div class="visual-footer">
                    <span class="visual-dot"></span>
                    <span>معرفی مشاغل و خدمات مختلف</span>
                </div>

            </div>

        </div>

    </div>


    <!-- Features -->
    <div class="intro-features">

        <!-- Local Services -->
        <a href="<?= Link ?>categories" class="feature-item">

            <div class="feature-icon">⌖</div>

            <h2>آشنایی با خدمات محلی</h2>

            <p>
                با اطلاعات، نشانی و راه‌های ارتباطی
                کسب‌وکارهای مختلف آشنا شو.
            </p>

            <span class="feature-link">
            مشاهده خدمات
            <span>←</span>
        </span>

        </a>


        <!-- Business Introduction -->
        <a href="<?= Link ?>register-business" class="feature-item">

            <div class="feature-icon">♧</div>

            <h2>معرفی کسب‌وکارها</h2>

            <p>
                کسب‌وکار خودت را در محلی‌جو معرفی کن
                تا مشتریان بیشتری با خدماتت آشنا شوند.
            </p>

            <span class="feature-link">
            معرفی کسب‌وکار من
            <span>←</span>
        </span>

        </a>

    </div>

</section>