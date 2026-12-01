<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($meta['title'] ?? 'محلی‌جو | معرفی کسب‌وکارهای محلی', ENT_QUOTES, 'UTF-8') ?></title>
    <?php if (!empty($meta['robots'])): ?>
        <meta name="robots" content="<?= htmlspecialchars($meta['robots'], ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= URL ?>css/bootstrap.css">
    <link rel="stylesheet" href="<?= URL ?>css/header.css">
    <link rel="stylesheet" href="<?= URL ?>css/footer.css">
    <link rel="stylesheet" href="<?= URL ?>css/index.css">
    <?php if (!empty($meta['css']) && preg_match('/^[a-zA-Z0-9_-]+\.css$/', $meta['css'])): ?>
        <link rel="stylesheet" href="<?= URL ?>css/<?= htmlspecialchars($meta['css'], ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <script src="<?= URL ?>js/bootstrap.bundle.js" defer></script>
    <script src="<?= URL ?>js/index.js" defer></script>
</head>
<body>
    
<header class="site-header">
    <div class="container">

        <div class="header-content">

            <!-- Logo -->
            <a href="/" class="navbar-brand d-flex align-items-center gap-2">
                <img src="<?= URL ?>logo/logo.png" alt="لوگوی محلی‌جو">
            </a>

            <!-- Search -->
            <div class="search-box">
                <i class="bi bi-search"></i>
                <input
                    type="search"
                    placeholder="جستجوی کسب‌وکار یا خدمات..."
                >
            </div>

            <!-- Desktop Navigation -->
            <nav class="desktop-nav">
                <a href="#">صفحه اصلی</a>
                <a href="#">دسته‌بندی‌ها</a>
                <a href="#">کسب‌وکارها</a>
                <a href="#">درباره ما</a>
            </nav>

            <!-- Desktop Actions -->
            <div class="desktop-actions">
                <a href="#" class="btn btn-outline-primary">ورود</a>
                <a href="#" class="btn btn-primary">ثبت کسب‌وکار</a>
            </div>

        </div>

    </div>
</header>


<nav class="mobile-bottom-nav">

    <a href="/" class="bottom-item ">
        <svg viewBox="0 0 24 24">
            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/>
        </svg>
        <span>خانه</span>
    </a>

    <a href="#" class="bottom-item">
        <svg viewBox="0 0 24 24">
            <rect x="3" y="3" width="8" height="8" rx="2"/>
            <rect x="13" y="3" width="8" height="8" rx="2"/>
            <rect x="3" y="13" width="8" height="8" rx="2"/>
            <rect x="13" y="13" width="8" height="8" rx="2"/>
        </svg>
        <span>دسته‌ها</span>
    </a>

    <a href="#" class="bottom-item add-business">
        <svg viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 8v8M8 12h8"/>
        </svg>
        <span>افزودن</span>
    </a>

    <a href="#" class="bottom-item">
        <svg viewBox="0 0 24 24">
            <rect x="3" y="7" width="18" height="14" rx="2"/>
            <path d="M8 7V4h8v3M3 12h18M10 12v2h4v-2"/>
        </svg>
        <span>کسب‌وکارها</span>
    </a>

    <a href="#" class="bottom-item">
        <svg viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="4"/>
            <path d="M4 21a8 8 0 0 1 16 0"/>
        </svg>
        <span>پروفایل</span>
    </a>

</nav>