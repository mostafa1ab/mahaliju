<?php
$introContent = is_array($introContent ?? null) ? $introContent : null;

$introSubtitle = trim((string) ($introContent['subtitle'] ?? ''));
$introTitle = trim((string) ($introContent['title'] ?? ''));
$introDescription = trim((string) ($introContent['description'] ?? ''));
$introIcon = trim((string) ($introContent['icon'] ?? ''));

if ($introIcon === '' || !preg_match('/^[a-zA-Z0-9 _-]+$/', $introIcon)) {
    $introIcon = 'bi bi-shop';
}

$businessCountFormatted = number_format((int) ($businessCount ?? 0), 0, '.', '٬');
$persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
$englishDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
$businessCountFormatted = str_replace($englishDigits, $persianDigits, $businessCountFormatted);
?>
<?php if ($introContent !== null): ?>
<!-- Business Listing Introduction -->
<section class="category-intro-section" aria-labelledby="business-page-intro-title">

    <div class="container">

        <div class="category-intro">

            <div class="category-intro-content">

                <?php if ($introSubtitle !== ''): ?>
                    <span class="category-label">
                        <?= htmlspecialchars($introSubtitle, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>

                <?php if ($introTitle !== ''): ?>
                    <h1 id="business-page-intro-title">
                        <?= htmlspecialchars($introTitle, ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                <?php endif; ?>

                <?php if ($introDescription !== ''): ?>
                    <p>
                        <?= nl2br(htmlspecialchars($introDescription, ENT_QUOTES, 'UTF-8')) ?>
                    </p>
                <?php endif; ?>

                <div class="category-meta">
                    <span>
                        <i class="bi bi-shop" aria-hidden="true"></i>
                        <strong id="businessCount"><?= $businessCountFormatted ?></strong>
                        کسب‌وکار ثبت‌شده
                    </span>
                </div>

            </div>

            <div class="category-intro-icon" aria-hidden="true">
                <i class="<?= htmlspecialchars($introIcon, ENT_QUOTES, 'UTF-8') ?>"></i>
            </div>

        </div>

    </div>

</section>
<?php endif; ?>
