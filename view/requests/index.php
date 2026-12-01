

<link rel="stylesheet" href="<?= URL ?>css/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?=URL?>css/service-request-list.css">
<script src="<?=URL?>js/service-request-list.js" defer></script>

<main class="service-requests-page">
   <?php
   include 'request-breadcrumb-section.php';
   include 'requests-hero-section.php';
   include 'requests-list-section.php';
   include 'requests-bottom-cta.php';

   ?>
</main>
<?php
include 'offcanvas.php';