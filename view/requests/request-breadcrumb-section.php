<?php
$requestsBaseUrl = rtrim((string) Link, '/') . '/requests';
?>
<section class="request-breadcrumb-section" data-requests-url="<?= htmlspecialchars($requestsBaseUrl, ENT_QUOTES, 'UTF-8') ?>" data-home-url="<?= htmlspecialchars(Link, ENT_QUOTES, 'UTF-8') ?>">
    <div class="container">
        <nav aria-label="مسیر راهنما">
            <ol class="breadcrumb" id="requestBreadcrumb">
                <li class="breadcrumb-item"><a href="<?= htmlspecialchars(Link, ENT_QUOTES, 'UTF-8') ?>">صفحه اصلی</a></li>
                <li class="breadcrumb-item active" aria-current="page">همه درخواست‌ها</li>
            </ol>
        </nav>
    </div>
</section>
