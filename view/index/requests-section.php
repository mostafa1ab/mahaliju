<?php
$latestServiceRequests = $latestServiceRequests ?? [];
$requestSlides = array_chunk($latestServiceRequests, 3);

$escapeRequestValue = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>

<section class="requests-section container" aria-labelledby="requests-title">

    <div class="requests-header">
        <div>
            <span class="requests-label">درخواست‌های جدید</span>
            <h2 id="requests-title">آخرین درخواست‌های خدمات</h2>
            <p>درخواست‌های ثبت‌شده را ببین و از متخصصان پیشنهاد قیمت بگیر.</p>
        </div>

        <a href="<?= Link ?><?= !empty($latestServiceRequests) ? 'service-requests' : 'service-request/create' ?>" class="requests-more">
            <?= !empty($latestServiceRequests) ? 'مشاهده همه درخواست‌ها' : 'ثبت درخواست' ?>
            <span>←</span>
        </a>
    </div>

    <?php if (!empty($latestServiceRequests)): ?>
    <div id="requestsCarousel" class="carousel slide requests-carousel">
        <div class="carousel-inner">
            <?php foreach ($requestSlides as $slideIndex => $slideRequests): ?>
                <div class="carousel-item <?= $slideIndex === 0 ? 'active' : '' ?>">
                    <div class="requests-grid">
                        <?php foreach ($slideRequests as $request): ?>
                            <?php
                            $requestTitle = (string) ($request['title'] ?? 'درخواست خدمات');
                            $imagePath = trim((string) ($request['image_path'] ?? ''));
                            $imageUrl = $imagePath !== ''
                                ? URL . ltrim($imagePath, '/')
                                : URL . 'assest/banners/baner1.png';
                            $createdAt = !empty($request['created_at']) && class_exists('AppTime')
                                ? AppTime::formatJalali($request['created_at'], 'Y/m/d')
                                : '';
                            ?>
                            <a href="<?= Link ?>service-request/<?= (int) $request['id'] ?>"
                               class="request-card">

                                <div class="request-image">
                                    <img src="<?= $escapeRequestValue($imageUrl) ?>"
                                         alt="<?= $escapeRequestValue($requestTitle) ?>"
                                         loading="lazy">
                                    <span class="request-status">در انتظار پیشنهاد</span>
                                </div>

                                <div class="request-info">
                                    <?php if (!empty($request['category_name'])): ?>
                                        <span class="request-category">
                                            <?= $escapeRequestValue($request['category_name']) ?>
                                        </span>
                                    <?php endif; ?>

                                    <h3><?= $escapeRequestValue($requestTitle) ?></h3>

                                    <p><?= $escapeRequestValue($request['description'] ?? '') ?></p>

                                    <?php if (!empty($request['location_name'])): ?>
                                        <div class="request-location">
                                            <span>⌖</span>
                                            <span><?= $escapeRequestValue($request['location_name']) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="request-footer">
                                        <span class="request-offers">
                                            <?= number_format((int) $request['offers_count']) ?> پیشنهاد قیمت
                                        </span>

                                        <span class="request-link">مشاهده درخواست ←</span>
                                    </div>

                                    <?php if ($createdAt !== ''): ?>
                                        <span class="request-created-at">
                                            ثبت‌شده در <?= $escapeRequestValue($createdAt) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($requestSlides) > 1): ?>
            <button class="carousel-control-prev requests-control"
                    type="button"
                    data-bs-target="#requestsCarousel"
                    data-bs-slide="prev"
                    aria-label="درخواست‌های قبلی">
                <span class="carousel-control-prev-icon"></span>
            </button>

            <button class="carousel-control-next requests-control"
                    type="button"
                    data-bs-target="#requestsCarousel"
                    data-bs-slide="next"
                    aria-label="درخواست‌های بعدی">
                <span class="carousel-control-next-icon"></span>
            </button>
        <?php endif; ?>
    </div>
    <?php else: ?>
        <div class="requests-empty-state" role="status">
            <span class="requests-empty-icon" aria-hidden="true">⌕</span>
            <h3>هنوز درخواست خدماتی ثبت نشده است</h3>
            <p>به‌محض ثبت و تأیید درخواست‌های جدید، آن‌ها را در این بخش مشاهده خواهید کرد.</p>
        </div>
    <?php endif; ?>
</section>
