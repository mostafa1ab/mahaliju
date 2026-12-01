<?php
$categories = $data['categories'] ?? [];

// آیکون‌ها از میان مقادیر مجاز انتخاب می‌شوند تا مقدار دیتابیس مستقیماً به HTML تزریق نشود.
$categoryIcons = [
    'car' => '🚗',
    'house' => '🏠',
    'wrench' => '🔧',
    'restaurant' => '🍽️',
    'shop' => '🛍️',
    'beauty' => '💇',
    'health' => '🏥',
    'education' => '📚',
];
?>

<section class="category-section container"
         aria-labelledby="category-title">

    <div class="category-header">
        <div class="category-heading">
            <span class="category-label">
                دسته‌بندی مشاغل
            </span>

            <h2 id="category-title">
                کسب‌وکارها رو بر اساس دسته‌بندی پیدا کن
            </h2>

            <p>
                از میان دسته‌بندی‌های مختلف، خدمات و کسب‌وکار
                مورد نظرت رو انتخاب کن.
            </p>
        </div>

        <a href="<?= Link ?>categories" class="all-categories-link">
            مشاهده همه دسته‌بندی‌ها
            <span>←</span>
        </a>
    </div>

    <div class="category-grid">
        <?php if (!empty($categories)): ?>
            <?php foreach ($categories as $category): ?>
                <?php
                $categoryName = (string) ($category['name'] ?? '');
                $categorySlug = (string) ($category['slug'] ?? '');
                $categoryDescription = (string) ($category['description'] ?? '');
                $categoryIconKey = (string) ($category['icon'] ?? '');
                $categoryIcon = $categoryIcons[$categoryIconKey] ?? '📁';
                ?>

                <a href="<?= Link ?>category/<?= rawurlencode($categorySlug) ?>"
                   class="category-card"
                   aria-label="مشاهده کسب‌وکارهای دسته <?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="category-icon" aria-hidden="true">
                        <?= $categoryIcon ?>
                    </div>

                    <div class="category-info">
                        <h3><?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($categoryDescription, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <span class="category-arrow" aria-hidden="true">←</span>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="category-empty-state">
                در حال حاضر دسته‌بندی فعالی برای نمایش وجود ندارد.
            </p>
        <?php endif; ?>
    </div>

</section>
