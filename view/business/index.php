
<link rel="stylesheet" href="<?= URL ?>css/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?=URL?>css/business-list.css">
<script src="<?=URL?>js/business-list.js" defer></script>
<main>
    <?php
    include 'breadcrumb-section.php';
    include 'category-intro-section.php';
    include 'business-list-section.php';
    ?>
</main>
<?php
include 'offcanvas.php';