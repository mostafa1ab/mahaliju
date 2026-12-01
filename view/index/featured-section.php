<?php
$featuredBusinesses = $data['featuredBusinesses'] ?? [];
$featuredSlides = array_chunk($featuredBusinesses, 3);
?>

<?php if (!empty($featuredBusinesses)): ?>
<section class="featured-section container" aria-labelledby="featured-title">

    <div class="featured-header">
        <div>
            <span class="featured-label">ویژه‌های محلی‌جو</span>
            <h2 id="featured-title">کسب‌وکارهای ویژه</h2>
            <p>با کسب‌وکارهایی که در محلی‌جو بیشتر دیده می‌شوند آشنا شو.</p>
        </div>

        <a href="<?= Link ?>featured" class="featured-more">
            مشاهده همه
            <span>←</span>
        </a>
    </div>

    <div id="featuredCarousel"
         class="carousel slide featured-carousel"
         data-bs-pause="hover">

        <div class="carousel-inner">
            <?php foreach ($featuredSlides as $slideIndex => $slideBusinesses): ?>
                <div class="carousel-item <?= $slideIndex === 0 ? 'active' : '' ?>">
                    <div class="featured-grid">
                        <?php foreach ($slideBusinesses as $business): ?>
                            <?php
                            $businessName = (string) ($business['name'] ?? '');
                            $businessId = (string) ($business['id'] ?? '');
                            $imagePath = trim((string) ($business['cover_image'] ?: $business['logo']));
                            $imageUrl = $imagePath !== ''
                                ? URL . ltrim($imagePath, '/')
                                : URL . 'assest/banners/baner1.png';
                            $locationParts = array_filter([
                                $business['parent_location_name'] ?? '',
                                $business['location_name'] ?? '',
                            ], static function ($value) {
                                return trim((string) $value) !== '';
                            });
                            $locationText = !empty($business['address'])
                                ? (string) $business['address']
                                : implode('، ', $locationParts);
                            ?>
                            <a href="<?= Link ?>business/<?= rawurlencode($businessId) ?>" class="featured-card">
                                <div class="featured-image">
                                    <img src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($businessName, ENT_QUOTES, 'UTF-8') ?>"
                                         loading="lazy">
                                    <span class="featured-badge">تبلیغ ویژه</span>
                                </div>

                                <div class="featured-info">
                                    <span class="featured-category">
                                        <?= htmlspecialchars((string) ($business['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <h3><?= htmlspecialchars($businessName, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p><?= htmlspecialchars((string) ($business['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    <div class="featured-location">
                                        <span>⌖</span>
                                        <span><?= htmlspecialchars($locationText, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($featuredSlides) > 1): ?>
            <button class="carousel-control-prev featured-control"
                    type="button"
                    data-bs-target="#featuredCarousel"
                    data-bs-slide="prev"
                    aria-label="اسلاید قبلی">
                <span class="carousel-control-prev-icon"></span>
            </button>

            <button class="carousel-control-next featured-control"
                    type="button"
                    data-bs-target="#featuredCarousel"
                    data-bs-slide="next"
                    aria-label="اسلاید بعدی">
                <span class="carousel-control-next-icon"></span>
            </button>
        <?php endif; ?>

    </div>
</section>
<?php endif; ?>
