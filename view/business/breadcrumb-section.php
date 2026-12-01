<?php
$breadcrumbCategories = $data['breadcrumbCategories'] ?? [];

$escapeBreadcrumb = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section" data-site-url="<?= htmlspecialchars(Link, ENT_QUOTES, 'UTF-8') ?>">
    <div class="container">
        <nav aria-label="مسیر راهنما">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="<?= Link ?>">صفحه اصلی</a>
                </li>

                <li class="breadcrumb-item">
                    <a href="<?= Link ?>business">دسته‌بندی‌ها</a>
                </li>

                <?php if (!empty($breadcrumbCategories)): ?>
                    <?php
                    $lastCategoryIndex = count($breadcrumbCategories) - 1;
                    foreach ($breadcrumbCategories as $index => $category):
                        $categoryName = $escapeBreadcrumb($category['name'] ?? '');
                        $categoryId = (int) ($category['id'] ?? 0);
                    ?>
                        <?php if ($index === $lastCategoryIndex): ?>
                            <li class="breadcrumb-item active" aria-current="page">
                                <?= $categoryName ?>
                            </li>
                        <?php else: ?>
                            <li class="breadcrumb-item">
                                <a href="<?= Link ?>business?context_category_id=<?= $categoryId ?>">
                                    <?= $categoryName ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        همه کسب‌وکارها
                    </li>
                <?php endif; ?>
            </ol>
        </nav>
    </div>
</section>
