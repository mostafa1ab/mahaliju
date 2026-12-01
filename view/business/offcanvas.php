

<!-- Filters Offcanvas -->
<div class="offcanvas offcanvas-end business-filters"
     tabindex="-1"
     id="businessFilters"
     aria-labelledby="businessFiltersTitle">

    <div class="offcanvas-header">

        <h5 class="offcanvas-title" id="businessFiltersTitle">
            فیلتر کسب‌وکارها
        </h5>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="offcanvas"
                aria-label="بستن"
                style=" margin-left: 0;">
        </button>

    </div>


    <div class="offcanvas-body">

        <!-- فیلتر جغرافیایی سراسری -->
        <div class="filter-group location-filter-group">

            <h6>موقعیت جغرافیایی</h6>

            <div class="location-filter-field">
                <label for="filterProvince" class="form-label">استان</label>
                <select id="filterProvince" class="form-select">
                    <option value="">در حال دریافت استان‌ها...</option>
                </select>
            </div>

            <div class="location-filter-field">
                <label for="filterCity" class="form-label">شهر</label>
                <select id="filterCity" class="form-select" disabled>
                    <option value="">ابتدا استان را انتخاب کنید</option>
                </select>
            </div>

            <div class="location-filter-field">
                <label for="filterNeighborhood" class="form-label">محله یا محدوده</label>
                <select id="filterNeighborhood" class="form-select" disabled>
                    <option value="">ابتدا شهر را انتخاب کنید</option>
                </select>
            </div>

            <p class="location-filter-status" id="locationFilterStatus" role="status" aria-live="polite">
                اطلاعات موقعیت جغرافیایی در حال دریافت است.
            </p>
            <button type="button" class="btn btn-sm btn-outline-secondary location-retry-btn d-none" id="retryLocationLoad">
                تلاش مجدد برای دریافت استان‌ها
            </button>

        </div>

        <hr>

        <div class="filter-group filter-category-group">
            <h6>دسته‌بندی کسب‌وکار</h6>

            <div class="category-picker-selected" id="categoryPickerSelected">
                <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i>
                <span id="categoryPickerSelectedLabel">همه دسته‌بندی‌ها</span>
                <button type="button" id="clearCategorySelection" class="category-picker-clear d-none" aria-label="حذف دسته‌بندی انتخاب‌شده">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <div class="category-picker" id="categoryPicker" aria-label="انتخاب دسته‌بندی">
                <div class="category-picker-header">
                    <button type="button" id="categoryPickerBack" class="category-picker-back" disabled>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        <span>بازگشت</span>
                    </button>
                    <span class="category-picker-heading" id="categoryPickerHeading">همه دسته‌بندی‌ها</span>
                </div>
                <nav class="category-picker-breadcrumb" id="categoryPickerBreadcrumb" aria-label="مسیر دسته‌بندی"></nav>
                <div class="category-picker-list" id="categoryPickerList" role="list">
                    <div class="category-picker-loading">در حال دریافت دسته‌بندی‌ها...</div>
                </div>
            </div>

            <select id="filterCategory" class="category-picker-native-select" aria-hidden="true" tabindex="-1">
                <option value="">همه دسته‌بندی‌ها</option>
            </select>
            <p class="filter-category-status" id="categoryFilterStatus" role="status" aria-live="polite">در حال دریافت دسته‌بندی‌ها...</p>
        </div>

        <hr>

        <!-- Rating Filter -->
        <div class="filter-group">

            <h6>امتیاز کاربران</h6>

            <div class="rating-filter-options">
                <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                    <label class="rating-filter-option" for="rating<?= $rating ?>">
                        <input class="form-check-input" type="radio" name="rating" value="<?= $rating ?>" id="rating<?= $rating ?>">
                        <span><?= $rating ?> به بالا</span>
                        <span class="rating-filter-stars" aria-label="حداقل <?= $rating ?> ستاره"><?php for ($star = 1; $star <= $rating; $star++): ?><i class="bi bi-star-fill"></i><?php endfor; ?></span>
                    </label>
                <?php endfor; ?>
            </div>
        </div>


        <hr>


        <!-- Open Status Filter -->
        <div class="filter-group">

            <h6>وضعیت فعالیت</h6>

            <div class="form-check">
                <input class="form-check-input"
                       type="checkbox"
                       value="open"
                       id="openNow">

                <label class="form-check-label" for="openNow">
                    فقط کسب‌وکارهای باز
                </label>
            </div>

        </div>


        <div class="filter-actions">

            <button type="button" class="btn btn-primary" id="applyFilters">
                اعمال فیلترها
            </button>

            <button type="button"
                    class="btn btn-outline-secondary"
                    id="resetFilters">
                پاک کردن فیلترها
            </button>

        </div>

    </div>

</div>