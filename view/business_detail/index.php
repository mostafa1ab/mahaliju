<link rel="stylesheet" href="<?=URL?>css/business-detail.css">
<script src="<?=URL?>js/business-detail.js" defer></script>
<main>
    <?php
    include 'business-page.php';
    include 'business-report-modal.php';
    include 'business-contact-section.php';
    include 'business-description-section.php';
    include 'business-gallery-section.php';
    if (!empty($businessGalleryImages)) {
        include 'modal.php';
    }
    include 'business-reviews-section.php';
    include 'similar-businesses-section.php';
    ?>
</main>