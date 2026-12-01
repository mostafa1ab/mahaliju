<?php
$reviewEscape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$reviewPersianDigits = static function ($value): string {
    return strtr((string) $value, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
};

$reviewSummary = $businessReviewSummary ?? [];
$reviewTotal = (int) ($reviewSummary['total_count'] ?? 0);
$reviewAverage = (float) ($reviewSummary['average_rating'] ?? 0);
$reviewAverageDisplay = $reviewTotal > 0
    ? $reviewPersianDigits(str_replace('.', '٫', number_format($reviewAverage, 1, '.', '')))
    : '۰٫۰';
$reviewRows = [
    5 => (int) ($reviewSummary['rating_5'] ?? 0),
    4 => (int) ($reviewSummary['rating_4'] ?? 0),
    3 => (int) ($reviewSummary['rating_3'] ?? 0),
    2 => (int) ($reviewSummary['rating_2'] ?? 0),
    1 => (int) ($reviewSummary['rating_1'] ?? 0),
];
$reviewSort = $reviewSort ?? 'newest';
if (!in_array($reviewSort, ['newest', 'highest', 'lowest'], true)) {
    $reviewSort = 'newest';
}
$fullStars = (int) floor($reviewAverage);
$hasHalfStar = ($reviewAverage - $fullStars) >= 0.5;
?>

<!-- Business Reviews -->
<section class="business-reviews-section" aria-labelledby="business-reviews-title">

    <!-- Section Heading -->
    <div class="business-section-heading">
        <div class="section-title-content">
            <div class="section-title-icon">
                <svg xmlns="http://www.w3.org/2000/svg"
                     width="23" height="23"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"></path>
                    <path d="m12 7 1.2 2.5 2.8.4-2 2 .5 2.8-2.5-1.3-2.5 1.3.5-2.8-2-2 2.8-.4z"></path>
                </svg>
            </div>

            <div>
                <h2 id="business-reviews-title">نظرات و امتیاز کاربران</h2>
                <p>تجربه و دیدگاه مشتریان درباره این کسب‌وکار</p>
            </div>
        </div>
    </div>

    <div class="business-reviews-card">

        <!-- Rating Summary -->
        <div class="reviews-summary">
            <div class="reviews-score">
                <strong><?= $reviewAverageDisplay ?></strong>

                <div class="reviews-stars" aria-label="امتیاز <?= $reviewEscape($reviewAverageDisplay) ?> از ۵">
                    <?php for ($star = 1; $star <= 5; $star++): ?>
                        <?php
                        $starClass = '';
                        if ($star <= $fullStars) {
                            $starClass = 'full-star';
                        } elseif ($star === $fullStars + 1 && $hasHalfStar) {
                            $starClass = 'half-star';
                        } else {
                            $starClass = 'empty-star';
                        }
                        ?>
                        <span class="<?= $starClass ?>">★</span>
                    <?php endfor; ?>
                </div>

                <span class="reviews-count">
                    <?php if ($reviewTotal > 0): ?>
                        از <?= $reviewPersianDigits($reviewTotal) ?> نظر تأییدشده
                    <?php else: ?>
                        هنوز نظری ثبت نشده است
                    <?php endif; ?>
                </span>
            </div>

            <div class="reviews-breakdown" aria-label="توزیع امتیازها">
                <?php foreach ($reviewRows as $rating => $count): ?>
                    <?php $percentage = $reviewTotal > 0 ? ($count / $reviewTotal) * 100 : 0; ?>
                    <div class="rating-row">
                        <span><?= $reviewPersianDigits($rating) ?></span>
                        <div class="rating-progress">
                            <span style="width: <?= number_format($percentage, 2, '.', '') ?>%"></span>
                        </div>
                        <small><?= $reviewPersianDigits($count) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="reviews-summary-action">
                <button type="button" class="write-review-btn" id="openReviewForm">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="18" height="18"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path>
                    </svg>
                    ثبت نظر جدید
                </button>
            </div>
        </div>

        <!-- Review Form: اتصال به سرور در مرحله بعد انجام می‌شود. -->
        <form class="review-form" id="reviewForm" hidden>
            <h3>نظر شما درباره این کسب‌وکار چیست؟</h3>

            <label class="review-form-label">امتیاز شما</label>
            <div class="review-rating-input" id="reviewRatingInput">
                <button type="button" data-rating="1" aria-label="۱ ستاره">★</button>
                <button type="button" data-rating="2" aria-label="۲ ستاره">★</button>
                <button type="button" data-rating="3" aria-label="۳ ستاره">★</button>
                <button type="button" data-rating="4" aria-label="۴ ستاره">★</button>
                <button type="button" data-rating="5" aria-label="۵ ستاره">★</button>
            </div>

            <input type="hidden" id="selectedRating" value="0">

            <label class="review-form-label" for="reviewText">متن نظر</label>
            <textarea id="reviewText"
                      rows="4"
                      placeholder="تجربه خود را درباره این کسب‌وکار بنویسید..."
                      required></textarea>

            <div class="review-form-actions">
                <button type="button" class="review-cancel-btn" id="closeReviewForm">انصراف</button>
                <button type="submit" class="review-submit-btn">ثبت نظر</button>
            </div>

            <p class="review-form-message" id="reviewFormMessage" aria-live="polite"></p>
        </form>

        <!-- Reviews Header -->
        <div class="reviews-list-header">
            <h3>نظرات کاربران</h3>

            <select id="reviewSort" aria-label="مرتب‌سازی نظرات">
                <option value="newest" <?= $reviewSort === 'newest' ? 'selected' : '' ?>>جدیدترین</option>
                <option value="highest" <?= $reviewSort === 'highest' ? 'selected' : '' ?>>بیشترین امتیاز</option>
                <option value="lowest" <?= $reviewSort === 'lowest' ? 'selected' : '' ?>>کمترین امتیاز</option>
            </select>
        </div>

        <!-- Reviews List -->
        <div class="reviews-list" id="reviewsList" aria-live="polite" aria-busy="false">
            <?php if (!empty($businessReviews)): ?>
                <?php foreach ($businessReviews as $index => $review): ?>
                    <?php
                    $rating = max(1, min(5, (int) ($review['rating'] ?? 0)));
                    $avatarClasses = ['', 'avatar-blue', 'avatar-purple'];
                    $avatarClass = $avatarClasses[$index % count($avatarClasses)];
                    $comment = trim((string) ($review['comment'] ?? ''));
                    ?>
                    <article class="review-item"
                             data-rating="<?= $rating ?>"
                             <?= $index >= 3 ? 'hidden' : '' ?>>
                        <div class="review-user">
                            <div class="review-avatar <?= $avatarClass ?>">
                                <?= $reviewEscape($review['author_initial'] ?? 'ک') ?>
                            </div>

                            <div class="review-user-info">
                                <h4><?= $reviewEscape($review['author_name'] ?? 'کاربر محلی‌جو') ?></h4>
                                <span><?= $reviewEscape($review['created_at_label'] ?? 'تاریخ نامشخص') ?></span>
                            </div>

                            <div class="review-item-stars" aria-label="<?= $reviewPersianDigits($rating) ?> از ۵ ستاره">
                                <?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?>
                            </div>
                        </div>

                        <?php if ($comment !== ''): ?>
                            <p class="review-text"><?= nl2br($reviewEscape($comment)) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="reviews-empty-state">
                    هنوز نظری برای این کسب‌وکار ثبت و تأیید نشده است.
                </div>
            <?php endif; ?>
        </div>

        <div class="reviews-loading" id="reviewsLoading" role="status" aria-live="polite" hidden>
            <span class="reviews-loading-spinner" aria-hidden="true"></span>
            <span>در حال بارگذاری نظرات...</span>
        </div>

        <p class="reviews-load-message" id="reviewsLoadMessage" role="alert" aria-live="assertive" hidden></p>

        <button type="button"
                class="show-more-reviews"
                id="showMoreReviews"
                data-loaded-count="<?= count($businessReviews ?? []) ?>"
                <?= empty($businessReviewsHasMore) ? 'hidden' : '' ?>>
            مشاهده نظرات بیشتر
            <span>←</span>
        </button>

    </div>
</section>
