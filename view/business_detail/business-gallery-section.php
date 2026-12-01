<?php
$businessGalleryImages = is_array($businessImages ?? null) ? $businessImages : [];
$businessGalleryImages = array_values(array_filter(
    $businessGalleryImages,
    static fn($image): bool => is_array($image)
        && trim((string) ($image['image_path'] ?? '')) !== ''
));

$businessGalleryName = trim((string) ($business['name'] ?? ''));

if ($businessGalleryImages):
    $galleryJson = json_encode(
        array_map(static function (array $image) use ($businessGalleryName): array {
            $altText = trim((string) ($image['alt_text'] ?? ''));

            return [
                'src' => trim((string) $image['image_path']),
                'alt' => $altText !== '' ? $altText : (
                    $businessGalleryName !== ''
                        ? 'تصویر ' . $businessGalleryName
                        : 'تصویر کسب‌وکار'
                ),
            ];
        }, $businessGalleryImages),
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
    );
?>
<section class="business-gallery-section" aria-labelledby="business-gallery-title">
    <div class="business-section-heading">
        <div class="section-title-content">
            <div class="section-title-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg"
                     width="23" height="23" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <path d="m21 15-5-5L5 21"></path>
                </svg>
            </div>
            <div>
                <h2 id="business-gallery-title">تصاویر <?= htmlspecialchars($businessGalleryName !== '' ? $businessGalleryName : 'این کسب‌وکار', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                <p>نگاهی به تصاویر و فضای این مجموعه</p>
            </div>
        </div>
    </div>

    <div class="business-gallery" id="businessGallery"></div>
    <script type="application/json" id="businessGalleryData"><?= $galleryJson ?></script>
</section>
<?php endif; ?>
